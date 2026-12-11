<?php

namespace App\Domain\Parking\Actions;

use App\Domain\Parking\Enums\ParkingService;
use App\Domain\Parking\Models\TruckParking;
use App\Support\Countries;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Truck parkings for the carrier panel and the driver app: totals per
 * country and service; a paged, searchable list (nearest first when a
 * position is given); map points clustered by screen distance; one parking
 * with its neighbours.
 */
class TruckParkingsAction
{
    public const SOURCE_LABEL = 'IRU TRANSPark';

    private const NEARBY_KM = 50;

    /** From this zoom on the map gets single parkings, no clusters. */
    private const PIN_ZOOM = 12;

    private const MAX_PINS = 500;

    public function summary(): array
    {
        $version = TruckParking::query()->max('updated_at');

        return Cache::remember('parkings:summary:v2:'.$version, now()->addHour(), function () {
            $synced = TruckParking::query()->max('last_synced_at');
            $levels = TruckParking::query()
                ->selectRaw('security_level, COUNT(*) as total')
                ->whereNotNull('security_level')
                ->groupBy('security_level')
                ->pluck('total', 'security_level');

            return [
                'total' => TruckParking::query()->count(),
                'with_details' => TruckParking::query()->whereNotNull('details_synced_at')->count(),
                'synced_at' => $synced ? Carbon::parse($synced)->toIso8601String() : null,
                'source' => self::SOURCE_LABEL,
                'countries' => TruckParking::query()
                    ->selectRaw('country_code, COUNT(*) as total')
                    ->whereNotNull('country_code')
                    ->groupBy('country_code')
                    ->orderByDesc('total')
                    ->get()
                    ->map(fn ($row) => [...$this->country($row->country_code), 'total' => (int) $row->total])
                    ->all(),
                'services' => collect(ParkingService::cases())
                    ->map(fn (ParkingService $service) => [
                        'key' => $service->value,
                        'count' => TruckParking::query()->whereJsonContains('services', $service->value)->count(),
                    ])
                    ->all(),
                // Every level 0-5 as a key, cast to an object: keys 0..5 in a row would
                // otherwise go out as a JSON list, and a missing level as an object.
                'security_levels' => (object) collect(range(0, 5))
                    ->mapWithKeys(fn (int $level) => [$level => (int) ($levels[$level] ?? 0)])
                    ->all(),
            ];
        });
    }

    /**
     * @param  array{search?: ?string, country?: ?string, services?: ?array, min_security?: ?int, min_comfort?: ?int, lat?: ?float, lng?: ?float, radius_km?: ?float, per_page?: ?int}  $filters
     */
    public function list(array $filters): LengthAwarePaginator
    {
        $lat = $filters['lat'] ?? null;
        $lng = $filters['lng'] ?? null;
        $query = $this->filtered($filters);

        if ($lat !== null && $lng !== null) {
            $this->withDistance($query, $lat, $lng);
            if ($radius = $filters['radius_km'] ?? null) {
                $this->withinBox($query, $lat, $lng, $radius);
                $query->having('distance_km', '<=', $radius);
            }
            $query->orderBy('distance_km');
        } else {
            // Rated parkings first — those are the ones an owner keeps up to date.
            $query->orderByRaw('security_level IS NULL')
                ->orderByDesc('security_level')
                ->orderBy('country_code')
                ->orderBy('name');
        }

        return $query->orderBy('id')->paginate(min(100, $filters['per_page'] ?? 25));
    }

    /**
     * Points for the visible part of the map, grouped on a grid of about 64
     * screen pixels at the current zoom; close in every parking comes back
     * on its own.
     */
    public function map(array $bbox, int $zoom, array $filters): array
    {
        $base = $this->filtered($filters)
            ->whereBetween('latitude', [$bbox['south'], $bbox['north']])
            ->whereBetween('longitude', [$bbox['west'], $bbox['east']]);
        $pinColumns = ['id', 'name', 'latitude', 'longitude', 'security_level', 'comfort_level'];

        if ($zoom >= self::PIN_ZOOM) {
            return $base->limit(self::MAX_PINS)->get($pinColumns)
                ->map(fn (TruckParking $parking) => $this->pin($parking))
                ->all();
        }

        $cell = 360 / (256 * 2 ** $zoom) * 64;
        $groups = (clone $base)
            ->selectRaw('FLOOR(latitude / ?) as gy, FLOOR(longitude / ?) as gx, COUNT(*) as cnt, AVG(latitude) as lat, AVG(longitude) as lng, MIN(id) as sample_id', [$cell, $cell])
            ->groupBy('gy', 'gx')
            ->get();

        $singles = TruckParking::query()
            ->whereIn('id', $groups->where('cnt', 1)->pluck('sample_id'))
            ->get($pinColumns)
            ->keyBy('id');

        return $groups->map(fn ($g) => (int) $g->cnt === 1 && ($parking = $singles->get($g->sample_id))
            ? $this->pin($parking)
            : ['type' => 'cluster', 'lat' => (float) $g->lat, 'lng' => (float) $g->lng, 'count' => (int) $g->cnt]
        )->values()->all();
    }

    public function show(TruckParking $parking): array
    {
        $nearby = TruckParking::query()->whereKeyNot($parking->id);
        $this->withinBox($nearby, $parking->latitude, $parking->longitude, self::NEARBY_KM);
        $this->withDistance($nearby, $parking->latitude, $parking->longitude);

        return [
            ...$this->row($parking),
            'nearby' => $nearby
                ->having('distance_km', '<=', self::NEARBY_KM)
                ->orderBy('distance_km')
                ->limit(6)
                ->get()
                ->map(fn (TruckParking $p) => $this->row($p))
                ->all(),
        ];
    }

    public function row(TruckParking $parking): array
    {
        return [
            'id' => $parking->id,
            'name' => $parking->name,
            'company' => $parking->company,
            'country' => $parking->country_code ? $this->country($parking->country_code) : null,
            'latitude' => $parking->latitude,
            'longitude' => $parking->longitude,
            'address' => $parking->address,
            'nearest_town' => $parking->nearest_town,
            'zip' => $parking->zip,
            'road' => $parking->road,
            'security_level' => $parking->security_level,
            'comfort_level' => $parking->comfort_level,
            'assessment' => $parking->assessment?->value,
            'services' => array_values($parking->services ?? []),
            'slots' => $parking->slots,
            'tariff' => [
                'hour' => $parking->tariff_hour,
                'day' => $parking->tariff_day,
                'currency' => $parking->currency,
            ],
            'contacts' => [
                'phone' => $parking->phone,
                'email' => $parking->email,
                'website' => $parking->website,
            ],
            'distance_km' => isset($parking->distance_km) ? round((float) $parking->distance_km, 1) : null,
            'source' => self::SOURCE_LABEL,
            'synced_at' => $parking->last_synced_at?->toIso8601String(),
        ];
    }

    private function pin(TruckParking $parking): array
    {
        return [
            'type' => 'parking',
            'id' => $parking->id,
            'lat' => $parking->latitude,
            'lng' => $parking->longitude,
            'name' => $parking->name,
            'security_level' => $parking->security_level,
            'comfort_level' => $parking->comfort_level,
        ];
    }

    private function filtered(array $filters): Builder
    {
        return TruckParking::query()
            ->when($filters['country'] ?? null, fn ($q, $country) => $q->where('country_code', $country))
            ->when($filters['services'] ?? null, function ($q, $services) {
                foreach ($services as $service) {
                    $q->whereJsonContains('services', $service);
                }
            })
            ->when($filters['min_security'] ?? null, fn ($q, $level) => $q->where('security_level', '>=', $level))
            ->when($filters['min_comfort'] ?? null, fn ($q, $level) => $q->where('comfort_level', '>=', $level))
            ->when(trim((string) ($filters['search'] ?? '')), function ($q, $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w
                    ->where('name', 'like', $like)
                    ->orWhere('company', 'like', $like)
                    ->orWhere('address', 'like', $like)
                    ->orWhere('nearest_town', 'like', $like)
                    ->orWhere('road', 'like', $like));
            });
    }

    private function withDistance(Builder $query, float $lat, float $lng): void
    {
        $query->select('truck_parkings.*')->selectRaw(
            '6371 * 2 * ASIN(SQRT(POWER(SIN(RADIANS(latitude - ?) / 2), 2) + COS(RADIANS(?)) * COS(RADIANS(latitude)) * POWER(SIN(RADIANS(longitude - ?) / 2), 2))) as distance_km',
            [$lat, $lat, $lng]
        );
    }

    /** Cheap box around the point so the index on lat/lng does the first cut. */
    private function withinBox(Builder $query, float $lat, float $lng, float $km): void
    {
        $dLat = $km / 111;
        $dLng = $km / max(1, 111 * cos(deg2rad($lat)));
        $query->whereBetween('latitude', [$lat - $dLat, $lat + $dLat])->whereBetween('longitude', [$lng - $dLng, $lng + $dLng]);
    }

    private function country(string $code): array
    {
        return ['code' => $code, 'name' => Countries::name($code), 'flag' => Countries::flagUrl($code)];
    }
}
