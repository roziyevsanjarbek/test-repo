<?php

namespace App\Services\Load;

use App\Repositories\Load\LoadRepository;
use App\Services\Shared\DistanceCalculator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LoadService
{
    private const MAP_PAGES = 3;

    private const MAP_PER_PAGE = 100;

    /** From this zoom on every load comes as a pin (the same as the parking map). */
    private const PIN_ZOOM = 12;

    private const MAX_MAP_POINTS = 500;

    public function __construct(
        private LoadRepository $loadRepository
    )
    {
    }

    public function getAllLoads(int $page)
    {
        $cargos = $this->loadRepository->getLoadsFromApi($page);


        $formatted = $cargos->map(function ($cargo) {

            // 🔥 LOCATION shipment_type ichida
            $location = $cargo['shipment_type']['location'] ?? null;

            $fromLat = $fromLng = null;

            if ($location && str_contains($location, ',')) {
                [$fromLat, $fromLng] = array_map('trim', explode(',', $location));
            }

            // 🔥 ADDRESSES array
            $fromAddress = null;
            $toAddress = null;

            if (!empty($cargo['addresses'])) {
                foreach ($cargo['addresses'] as $address) {
                    if ($address['is_from'] == 1) {
                        $fromAddress = $address['address'];
                    } else {
                        $toAddress = $address['address'];
                    }
                }
            }

            // 🔥 OPERATOR (operations array)
            $operatorName = $cargo['operations'][0]['user']['name'] ?? null;
            $operatorEmail = $cargo['operations'][0]['user']['email'] ?? null;
            $operatorPhoneNumber = $cargo['operations'][0]['user']['auth']['phone_number'] ?? null;

            return [
                'database' => 'zanjeer_api',

                'id' => $cargo['id'] ?? null,
                'title' => $cargo['cargo_name'] ?? null,

                'from_lat' => $fromLat,
                'from_lng' => $fromLng,

                'cargo_address' => $fromAddress,
                'to' => $toAddress,

                'transport_type_name' => $cargo['shipment_type']['transport_type_id'] = 2 ? 'Тентованный прицеп' : null,
                'count_of_cars' => $cargo['shipment_type']['count_of_cars'] ?? null,

                'status_name' => $cargo['query_status_id'] ?? null,

                'load_time_from' => $cargo['loading_at'] ?? null,
                'load_time_to' => null,

                'operator_phone_number' => $operatorPhoneNumber,
                'operator_fio' => $operatorName,
            ];
        });

        return $formatted->values()->toArray();
    }

    /**
     * EGS loads for the carrier panel's "EGS yuklari" tab: one CRM page, shaped for display.
     */
    public function paginateForCarrier(int $page, ?string $search = null): LengthAwarePaginator
    {
        $paginator = $this->loadRepository->paginateLoads($page, $search);

        return $paginator->setCollection(
            collect($paginator->items())->map(fn (array $cargo) => $this->formatForCarrier($cargo))
        );
    }

    /**
     * EGS loads for the carrier map: the newest loads that have a loading
     * point (see recentLoads()).
     *
     * @return array{loads: list<array>, scanned: int}
     */
    public function mapForCarrier(?string $search = null): array
    {
        $rows = $this->recentLoads($search)->map(fn (array $cargo) => $this->formatForCarrier($cargo));

        return [
            'loads' => $rows
                ->filter(fn (array $load) => self::validPoint($load['from_lat'], $load['from_lng']))
                ->values()
                ->all(),
            'scanned' => $rows->count(),
        ];
    }

    /**
     * GET /api/loads/map: the newest EGS loads inside the visible map area,
     * by loading point — clusters when zoomed out, single loads from zoom 12
     * (the same shape as the parking and marketplace maps).
     *
     * @param  array{south: float, north: float, west: float, east: float}  $bbox
     */
    public function mapForDriver(array $bbox, int $zoom): array
    {
        $points = $this->recentLoads()
            ->map(function (array $cargo) {
                [$lat, $lng] = self::loadingPoint($cargo);

                return ['id' => $cargo['id'] ?? null, 'lat' => $lat, 'lng' => $lng, 'title' => $cargo['cargo_name'] ?? null];
            })
            ->filter(fn (array $p) => $p['id'] !== null && self::validPoint($p['lat'], $p['lng'])
                && $p['lat'] >= $bbox['south'] && $p['lat'] <= $bbox['north']
                && $p['lng'] >= $bbox['west'] && $p['lng'] <= $bbox['east'])
            ->values();

        $pin = fn (array $p) => ['type' => 'load', 'id' => (int) $p['id'], 'lat' => $p['lat'], 'lng' => $p['lng'], 'title' => $p['title']];

        if ($zoom >= self::PIN_ZOOM) {
            return $points->take(self::MAX_MAP_POINTS)->map($pin)->all();
        }

        // A quarter map tile per cell (360 / 2^zoom / 4 degrees), widened
        // until no more than ~500 elements are left.
        $cell = 360 / 2 ** $zoom / 4;
        do {
            $groups = $points->groupBy(fn (array $p) => floor($p['lat'] / $cell).':'.floor($p['lng'] / $cell));
            $cell *= 2;
        } while ($groups->count() > self::MAX_MAP_POINTS);

        return $groups->map(fn ($group) => $group->count() === 1
            ? $pin($group->first())
            // On the average of its loads, so the cluster sits on real loads.
            : ['type' => 'cluster', 'lat' => round($group->avg('lat'), 6), 'lng' => round($group->avg('lng'), 6), 'count' => $group->count()]
        )->values()->all();
    }

    /**
     * GET /api/loads/{id}: one EGS load in the shape of a GET /api/loads item,
     * with numeric coordinates. Looked up among the loads the map shows.
     */
    public function findForDriver(int $id): ?array
    {
        $cargo = $this->recentLoads()->first(fn (array $cargo) => (int) ($cargo['id'] ?? 0) === $id);

        return $cargo ? $this->formatForDriver($cargo) : null;
    }

    /**
     * The newest MAP_PAGES × MAP_PER_PAGE loads straight from the CRM (it
     * holds tens of thousands, most of them long gone), cached briefly per
     * search so panning a map doesn't hit the CRM again.
     */
    private function recentLoads(?string $search = null): Collection
    {
        return collect(Cache::remember('egs-loads:recent:'.md5((string) $search), now()->addMinutes(5), function () use ($search) {
            $rows = [];
            for ($page = 1; $page <= self::MAP_PAGES; $page++) {
                $paginator = $this->loadRepository->paginateLoads($page, $search, self::MAP_PER_PAGE);
                array_push($rows, ...$paginator->items());
                if ($page >= $paginator->lastPage()) {
                    break;
                }
            }

            return $rows;
        }));
    }

    /** @return array{0: ?float, 1: ?float} the loading point from shipment_type.location ("lat,lng") */
    private static function loadingPoint(array $cargo): array
    {
        $location = data_get($cargo, 'shipment_type.location');
        if (! $location || ! str_contains($location, ',')) {
            return [null, null];
        }
        [$lat, $lng] = array_map('trim', explode(',', $location, 2));

        return is_numeric($lat) && is_numeric($lng) ? [(float) $lat, (float) $lng] : [null, null];
    }

    private static function validPoint(?float $lat, ?float $lng): bool
    {
        return $lat !== null && $lng !== null && abs($lat) <= 90 && abs($lng) <= 180 && ! ($lat == 0 && $lng == 0);
    }

    /** A GET /api/loads item, but with numbers for coordinates. */
    private function formatForDriver(array $cargo): array
    {
        [$fromLat, $fromLng] = self::loadingPoint($cargo);
        $from = $to = null;
        foreach ($cargo['addresses'] ?? [] as $address) {
            if (($address['is_from'] ?? 0) == 1) {
                $from = $address['address'] ?? null;
            } else {
                $to = $address['address'] ?? null;
            }
        }

        return [
            'database' => 'zanjeer_api',
            'id' => $cargo['id'] ?? null,
            'title' => $cargo['cargo_name'] ?? null,
            'from_lat' => $fromLat,
            'from_lng' => $fromLng,
            'cargo_address' => $from,
            'to' => $to,
            'transport_type_name' => data_get($cargo, 'shipment_type.transport_type_id') == 2 ? 'Тентованный прицеп' : null,
            'count_of_cars' => data_get($cargo, 'shipment_type.count_of_cars'),
            'status_name' => $cargo['query_status_id'] ?? null,
            'load_time_from' => $cargo['loading_at'] ?? null,
            'load_time_to' => null,
            'operator_phone_number' => data_get($cargo, 'operations.0.user.auth.phone_number'),
            'operator_fio' => data_get($cargo, 'operations.0.user.name'),
        ];
    }

    private function formatForCarrier(array $cargo): array
    {
        $location = data_get($cargo, 'shipment_type.location');
        $fromLat = $fromLng = null;

        if ($location && str_contains($location, ',')) {
            [$fromLat, $fromLng] = array_map(fn ($v) => (float) trim($v), explode(',', $location, 2));
        }

        $from = $to = null;

        foreach ($cargo['addresses'] ?? [] as $address) {
            if (($address['is_from'] ?? 0) == 1) {
                $from ??= $address['address'] ?? null;
            } else {
                $to ??= $address['address'] ?? null;
            }
        }

        return [
            'id' => $cargo['id'] ?? null,
            'title' => $cargo['cargo_name'] ?? null,
            'from_address' => $from,
            'to_address' => $to,
            'from_lat' => $fromLat,
            'from_lng' => $fromLng,
            'transport_type_name' => data_get($cargo, 'shipment_type.transport_type_id') == 2 ? 'Тентованный прицеп' : null,
            'count_of_cars' => data_get($cargo, 'shipment_type.count_of_cars'),
            'loading_at' => $cargo['loading_at'] ?? null,
            // Every stop, loading ones first — the drawer lists them all.
            'addresses' => collect($cargo['addresses'] ?? [])
                ->filter(fn ($a) => filled($a['address'] ?? null))
                ->map(fn ($a) => ['address' => $a['address'], 'is_from' => ($a['is_from'] ?? 0) == 1])
                ->sortByDesc('is_from')
                ->values()
                ->all(),
            'operator' => [
                'name' => data_get($cargo, 'operations.0.user.name'),
                'phone' => data_get($cargo, 'operations.0.user.auth.phone_number'),
                'email' => data_get($cargo, 'operations.0.user.email'),
            ],
        ];
    }

    public function getLatest10ActiveLoadsFrom()
    {
        $cargos = $this->loadRepository->getLatest10ActiveLoadsFrom();


        $formatted = $cargos->map(function ($cargo) {

            // 🔥 LOCATION shipment_type ichida
            $location = $cargo['shipment_type']['location'] ?? null;

            $fromLat = $fromLng = null;

            if ($location && str_contains($location, ',')) {
                [$fromLat, $fromLng] = array_map('trim', explode(',', $location));
            }

            // 🔥 ADDRESSES array
            $fromAddress = null;
            $toAddress = null;

            if (!empty($cargo['addresses'])) {
                foreach ($cargo['addresses'] as $address) {
                    if ($address['is_from'] == 1) {
                        $fromAddress = $address['address'];
                    } else {
                        $toAddress = $address['address'];
                    }
                }
            }

            // 🔥 OPERATOR (operations array)
            $operatorName = $cargo['operations'][0]['user']['name'] ?? null;
            $operatorEmail = $cargo['operations'][0]['user']['email'] ?? null;
            $operatorPhoneNumber = $cargo['operations'][0]['user']['auth']['phone_number'] ?? null;

            return [
                'database' => 'zanjeer_api',

                'id' => $cargo['id'] ?? null,
                'title' => $cargo['cargo_name'] ?? null,

                'from_lat' => $fromLat,
                'from_lng' => $fromLng,

                'cargo_address' => $fromAddress,
                'to' => $toAddress,

                'transport_type_name' => $cargo['shipment_type']['transport_type_id'] = 2 ? 'Тентованный прицеп' : null,
                'count_of_cars' => $cargo['shipment_type']['count_of_cars'] ?? null,

                'status_name' => $cargo['query_status_id'] ?? null,

                'load_time_from' => $cargo['loading_at'] ?? null,
                'load_time_to' => null,

                'operator_phone_number' => $operatorPhoneNumber,
                'operator_fio' => $operatorName,
            ];
        });

        return $formatted->values()->toArray();
    }


    public function nearestQueries(
        float $driverLat,
        float $driverLng,
        int   $page = 1
    )
    {
        $queries = $this->loadRepository->nearestQueries();

        $sortedQueries = $queries
            ->map(function ($cargo) use ($driverLat, $driverLng) {

                $location = data_get($cargo, 'shipment_type.location');

                $fromLat = null;
                $fromLng = null;
                $distance = null;

                if ($location && str_contains($location, ',')) {

                    [$fromLat, $fromLng] = array_map(
                        'trim',
                        explode(',', $location)
                    );

                    $distance = DistanceCalculator::calculate(
                        $driverLat,
                        $driverLng,
                        (float)$fromLat,
                        (float)$fromLng
                    );

                    $distance = round($distance, 2);
                }

                $fromAddress = null;
                $toAddress = null;

                if (!empty($cargo['addresses'])) {

                    foreach ($cargo['addresses'] as $address) {

                        if ($address['is_from'] == 1) {
                            $fromAddress = $address['address'];
                        } else {
                            $toAddress = $address['address'];
                        }
                    }
                }

                $operatorName =
                    $cargo['operations'][0]['user']['name'] ?? null;

                $operatorPhoneNumber =
                    $cargo['operations'][0]['user']['auth']['phone_number']
                    ?? null;

                return [

                    'database' => 'zanjeer_api',

                    'id' => $cargo['id'] ?? null,
                    'title' => $cargo['cargo_name'] ?? null,

                    'from_lat' => $fromLat,
                    'from_lng' => $fromLng,

                    'cargo_address' => $fromAddress,
                    'to' => $toAddress,

                    'transport_type_name' =>
                        ($cargo['shipment_type']['transport_type_id'] ?? null) == 2
                            ? 'Тентованный прицеп'
                            : null,

                    'count_of_cars' =>
                        $cargo['shipment_type']['count_of_cars'] ?? null,

                    'status_name' =>
                        $cargo['query_status_id'] ?? null,

                    'load_time_from' =>
                        $cargo['loading_at'] ?? null,

                    'load_time_to' => null,

                    'operator_phone_number' =>
                        $operatorPhoneNumber,

                    'operator_fio' =>
                        $operatorName,

                    'distance' => $distance,
                ];
            })
            ->filter(fn($query) => $query['distance'] !== null)
            ->sortBy('distance')
            ->values();

        // MANUAL PAGINATION
        $perPage = 10;

        $paginatedData = $sortedQueries
            ->slice(($page - 1) * $perPage, $perPage)
            ->values();

        return [
            'success' => true,
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $sortedQueries->count(),
            'last_page' => ceil($sortedQueries->count() / $perPage),
            'data' => $paginatedData,
        ];
    }


    public function distanceToCargo(array $data)
    {
        $lat = $data['latitude'];
        $lng = $data['longitude'];
        $cargoId = $data['cargo_id'];

        $cargo = $this->loadRepository->findQueriesByCorgoId($cargoId);

        if (!$cargo || !$cargo->location) {
            throw new \RuntimeException('cargo Not Found');
        }

        // 📍 Yuk joylashuvi (location maydonidan)
        [$fromLat, $fromLng] = explode(',', $cargo->location);

        $distance = DistanceCalculator::calculate(
            $lat,
            $lng,
            $fromLat,
            $fromLng
        );

        return [
            'cargo_id' => $cargo->id,
            'cargo_title' => $cargo->title,
            'distance_km' => round($distance, 2),
            'message' => "Haydovchi bilan yuk orasidagi masofa: " . round($distance, 2) . " km"
        ];
    }

}
