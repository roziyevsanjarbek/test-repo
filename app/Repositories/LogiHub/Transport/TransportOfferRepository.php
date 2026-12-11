<?php

namespace App\Repositories\LogiHub\Transport;

use App\Models\City;
use App\Models\Country;
use App\Models\TransportOffer;
use App\Repositories\Contracts\LogiHub\Transport\TransportOfferRepositoryInterface;
use App\Support\Geo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class TransportOfferRepository implements TransportOfferRepositoryInterface
{

    public function create(array $data): TransportOffer
    {
        return TransportOffer::query()->create($data);
    }

    public function update(TransportOffer $offer, array $data): bool
    {
        return $offer->update($data);
    }

    public function delete(TransportOffer $offer): bool
    {
        return $offer->delete();
    }

    public function findForOwner(Model $owner, int $offerId): ?TransportOffer
    {
        return TransportOffer::query()
            ->where('postable_id', $owner->id)
            ->where('postable_type', $owner->getMorphClass())
            ->find($offerId);
    }

    public function paginateForOwner(Model $owner, array $filters, int $perPage): LengthAwarePaginator
    {
        return TransportOffer::query()->where('postable_type', $owner->getMorphClass())
            ->where('postable_id', $owner->id)
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->with(['fromCity', 'toCity', 'transportType', 'currency'])
            ->withCount([
                'requests',
                'requests as pending_requests_count' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->latest()
            ->paginate($perPage);
    }

    public function paginateActive(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->applyActiveFilters($filters)
            ->with(['fromCity', 'toCity', 'transportType', 'currency', 'postable'])
            ->latest()
            ->paginate($perPage);
    }

    public function paginateActiveNearby(array $filters, float $lat, float $lng, ?float $radiusKm, int $perPage): LengthAwarePaginator
    {
        $page = (int) (request()->integer('page') ?: 1);

        $candidates = $this->applyActiveFilters($filters)
            ->with(['fromCity', 'toCity', 'transportType', 'currency', 'postable'])
            ->limit(500)
            ->get()
            ->filter(fn (TransportOffer $offer) => $offer->fromCity !== null)
            ->map(function (TransportOffer $offer) use ($lat, $lng) {
                $offer->distance_km = Geo::distanceKm($lat, $lng, (float) $offer->fromCity->latitude, (float) $offer->fromCity->longitude);

                return $offer;
            })
            ->when($radiusKm !== null, fn (Collection $c) => $c->filter(fn (TransportOffer $offer) => $offer->distance_km <= $radiusKm))
            ->sortBy('distance_km')
            ->values();

        $items = $candidates->forPage($page, $perPage)->values();

        return new \Illuminate\Pagination\LengthAwarePaginator($items, $candidates->count(), $perPage, $page, [
            'path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath(),
        ]);
    }

    /**
     * "Gavjum yo'nalishlar" — active offers grouped by route. City/country names resolved in two bulk queries
     * afterwards, not a join, so the GROUP BY stays on indexed integer
     * columns only.
     */
    public function popularRoutes(int $limit): array
    {
        $rows = TransportOffer::query()
            ->active()
            ->selectRaw('from_city_id, to_city_id, from_country_id, to_country_id, count(*) as offer_count')
            ->groupBy('from_city_id', 'to_city_id', 'from_country_id', 'to_country_id')
            ->orderByDesc('offer_count')
            ->limit($limit)
            ->get();

        $cityIds = $rows->pluck('from_city_id')->merge($rows->pluck('to_city_id'))->unique()->filter();
        $cities = City::query()->whereIn('id', $cityIds)->get(['id', 'name'])->keyBy('id');

        $countryIds = $rows->pluck('from_country_id')->merge($rows->pluck('to_country_id'))->unique()->filter();
        $countries = Country::query()->whereIn('id', $countryIds)->get(['id', 'name'])->keyBy('id');

        return $rows->map(fn ($row) => [
            'from' => [
                'city' => ($city = $cities->get($row->from_city_id)) ? ['id' => $city->id, 'name' => $city->name] : null,
                'country' => ($country = $countries->get($row->from_country_id)) ? ['id' => $country->id, 'name' => $country->name] : null,
            ],
            'to' => [
                'city' => ($city = $cities->get($row->to_city_id)) ? ['id' => $city->id, 'name' => $city->name] : null,
                'country' => ($country = $countries->get($row->to_country_id)) ? ['id' => $country->id, 'name' => $country->name] : null,
            ],
            'offer_count' => (int) $row->offer_count,
        ])->values()->all();
    }

    /**
     * Other active offers on the exact same from-city/to-city route as
     * `$offer`, excluding `$offer` itself, most recent first.
     */
    public function similarByRoute(TransportOffer $offer, int $limit): array
    {
        return TransportOffer::query()
            ->active()
            ->where('id', '!=', $offer->id)
            ->where('from_city_id', $offer->from_city_id)
            ->where('to_city_id', $offer->to_city_id)
            ->with(['fromCity', 'toCity', 'transportType', 'currency', 'postable'])
            ->latest()
            ->limit($limit)
            ->get()
            ->all();
    }

    private const MAX_MAP_POINTS = 500;

    /**
     * Viewport (bbox) map — grid-cell grouping by zoom, singles resolve to
     * a real pin, grouped by the offer's **origin city**
     * coordinates (`cities.latitude/longitude`) rather than an exact
     * Location — a Transport Offer has no more precise point to begin
     * with, so there's no privacy floor to apply here (unlike Cargo).
     */
    public function mapActive(array $filters, array $bbox, ?int $zoom): array
    {
        $precision = $this->clusterPrecisionForZoom($zoom);

        if ($precision === null) {
            return $this->applyActiveFilters($filters)
                ->whereHas('fromCity', fn ($q) => $q
                    ->whereBetween('latitude', [$bbox['south'], $bbox['north']])
                    ->whereBetween('longitude', [$bbox['west'], $bbox['east']]))
                ->with(['fromCity', 'toCity'])
                ->limit(self::MAX_MAP_POINTS)
                ->get()
                ->map(fn (TransportOffer $offer) => $this->pinFromOffer(
                    $offer,
                    (float) $offer->fromCity->latitude,
                    (float) $offer->fromCity->longitude,
                ))
                ->values()
                ->all();
        }

        $groups = $this->applyActiveFilters($filters)
            ->join('cities', 'cities.id', '=', 'transport_offers.from_city_id')
            ->whereBetween('cities.latitude', [$bbox['south'], $bbox['north']])
            ->whereBetween('cities.longitude', [$bbox['west'], $bbox['east']])
            ->selectRaw(
                "ROUND(cities.latitude, {$precision}) as grid_lat, ".
                "ROUND(cities.longitude, {$precision}) as grid_lng, ".
                'COUNT(*) as cnt, '.
                'AVG(cities.latitude) as center_lat, '.
                'AVG(cities.longitude) as center_lng, '.
                'MIN(transport_offers.id) as sample_id'
            )
            ->groupBy('grid_lat', 'grid_lng')
            ->limit(self::MAX_MAP_POINTS)
            ->get();

        $singles = TransportOffer::query()
            ->whereIn('id', $groups->where('cnt', 1)->pluck('sample_id'))
            ->with(['fromCity', 'toCity'])
            ->get()
            ->keyBy('id');

        return $groups->map(function ($group) use ($singles) {
            if ((int) $group->cnt === 1 && ($offer = $singles->get($group->sample_id))) {
                return $this->pinFromOffer($offer, (float) $group->center_lat, (float) $group->center_lng);
            }

            return [
                'type' => 'cluster',
                'lat' => (float) $group->center_lat,
                'lng' => (float) $group->center_lng,
                'count' => (int) $group->cnt,
            ];
        })->values()->all();
    }

    /**
     * Same zoom→precision table as FuelStationRepository's — kept in sync
     * deliberately, not shared, since the two callers cluster different
     * tables.
     */
    private function clusterPrecisionForZoom(?int $zoom): ?int
    {
        if ($zoom === null) {
            return 1;
        }

        return match (true) {
            $zoom <= 5 => 0,
            $zoom <= 8 => 1,
            $zoom <= 11 => 2,
            $zoom <= 14 => 3,
            default => null,
        };
    }

    private function pinFromOffer(TransportOffer $offer, float $lat, float $lng): array
    {
        return [
            'type' => 'transport_offer',
            'id' => $offer->id,
            'lat' => $lat,
            'lng' => $lng,
            'route' => [
                'from' => $offer->relationLoaded('fromCity') && $offer->fromCity
                    ? ['id' => $offer->fromCity->id, 'name' => $offer->fromCity->name]
                    : null,
                'to' => $offer->relationLoaded('toCity') && $offer->toCity
                    ? ['id' => $offer->toCity->id, 'name' => $offer->toCity->name]
                    : null,
            ],
            'price' => $offer->price,
            'currency_id' => $offer->currency_id,
            'transport_type_id' => $offer->transport_type_id,
        ];
    }

    private function applyActiveFilters(array $filters)
    {
        return TransportOffer::query()
            ->where('status', 'active')
            ->when($filters['from_city_id'] ?? null, fn ($q, $v) => $q->where('from_city_id', $v))
            ->when($filters['to_city_id'] ?? null, fn ($q, $v) => $q->where('to_city_id', $v))
            ->when($filters['from_city_ids'] ?? null, fn ($q, $v) => $q->whereIn('from_city_id', (array) $v))
            ->when($filters['to_city_ids'] ?? null, fn ($q, $v) => $q->whereIn('to_city_id', (array) $v))
            ->when($filters['transport_type_id'] ?? null, fn ($q, $v) => $q->where('transport_type_id', $v))
            ->when($filters['available_date'] ?? null, fn ($q, $v) => $q->whereDate('available_date', $v))
            ->when($filters['has_partial_cargo'] ?? null, fn ($q, $v) => $q->where('has_partial_cargo', filter_var($v, FILTER_VALIDATE_BOOLEAN)))
            ->when($filters['min_price'] ?? null, fn ($q, $v) => $q->where('price', '>=', $v))
            ->when($filters['max_price'] ?? null, fn ($q, $v) => $q->where('price', '<=', $v));
    }
}
