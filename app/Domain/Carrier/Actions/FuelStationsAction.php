<?php

namespace App\Domain\Carrier\Actions;

use App\Enums\FuelGroup;
use App\Models\FuelStation;
use App\Models\FuelStationFuelType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Fuel stations for the carrier's "Fuel stations" page: totals per country,
 * fuel group and brand; a paged, searchable table (nearest first when a
 * position is given); map points clustered by screen distance; one
 * station with its neighbours.
 *
 * Stations come from OpenStreetMap, so most have no name, brand or fuel
 * list — the totals say how many do, rather than pretending to know.
 */
class FuelStationsAction
{
    private const NEARBY_KM = 30;

    /** From this zoom on the map gets single stations, no clusters. */
    private const PIN_ZOOM = 14;

    private const MAX_PINS = 500;

    /** Placeholders mappers put in `brand` that are not brands. */
    private const NOT_BRANDS = ['АЗС', 'Independent', 'independent', 'no', 'no brand', 'АГЗС'];

    public function summary(): array
    {
        $version = FuelStation::query()->max('updated_at');

        return Cache::remember('carrier:fuel-stations:summary:'.$version, now()->addHour(), function () {
            $groupCase = $this->groupCase();

            $byCountry = DB::table('fuel_station_fuel_types as t')
                ->join('fuel_stations as s', 's.id', '=', 't.fuel_station_id')
                ->selectRaw("s.country_code, {$groupCase['sql']} as fuel_group, COUNT(DISTINCT s.id) as total", $groupCase['bindings'])
                ->groupBy('s.country_code', 'fuel_group')
                ->get()
                ->filter(fn ($row) => $row->fuel_group !== null)
                ->groupBy('country_code');

            $fuels = DB::table('fuel_station_fuel_types as t')
                ->selectRaw("{$groupCase['sql']} as fuel_group, COUNT(DISTINCT t.fuel_station_id) as total", $groupCase['bindings'])
                ->groupBy('fuel_group')
                ->pluck('total', 'fuel_group');

            $countries = FuelStation::query()
                ->selectRaw('country_code, COUNT(*) as total')
                ->whereNotNull('country_code')
                ->groupBy('country_code')
                ->orderByDesc('total')
                ->get()
                ->map(function ($row) use ($byCountry) {
                    $groups = $byCountry->get($row->country_code, collect())->pluck('total', 'fuel_group');

                    return [
                        ...$this->country($row->country_code),
                        'total' => (int) $row->total,
                        'fuels' => collect(FuelGroup::cases())->mapWithKeys(fn ($g) => [$g->value => (int) $groups->get($g->value, 0)])->all(),
                    ];
                });

            return [
                'total' => FuelStation::query()->count(),
                'named' => FuelStation::query()->where(fn ($q) => $q->whereNotNull('name')->orWhereNotNull('brand'))->count(),
                'with_fuels' => FuelStationFuelType::query()->distinct()->count('fuel_station_id'),
                'synced_at' => ($synced = FuelStation::query()->max('last_synced_at')) ? Carbon::parse($synced)->toIso8601String() : null,
                'fuels' => collect(FuelGroup::cases())->map(fn ($g) => ['key' => $g->value, 'count' => (int) $fuels->get($g->value, 0)])->all(),
                'countries' => $countries->all(),
                'brands' => FuelStation::query()
                    ->selectRaw('brand, COUNT(*) as total')
                    ->whereNotNull('brand')
                    ->whereNotIn('brand', self::NOT_BRANDS)
                    ->groupBy('brand')
                    ->orderByDesc('total')
                    ->limit(12)
                    ->get()
                    ->map(fn ($row) => ['brand' => $row->brand, 'count' => (int) $row->total])
                    ->all(),
            ];
        });
    }

    /**
     * @param  array{search?: ?string, country?: ?string, fuel?: ?string, brand?: ?string, lat?: ?float, lng?: ?float, radius_km?: ?float, per_page?: ?int}  $filters
     */
    public function list(array $filters): LengthAwarePaginator
    {
        $lat = $filters['lat'] ?? null;
        $lng = $filters['lng'] ?? null;
        $near = $lat !== null && $lng !== null;

        $query = $this->filtered($filters)->with('fuelTypes');

        if ($near) {
            $this->withDistance($query, $lat, $lng);
            if ($radius = $filters['radius_km'] ?? null) {
                $this->withinBox($query, $lat, $lng, $radius);
                $query->having('distance_km', '<=', $radius);
            }
            $query->orderBy('distance_km');
        } else {
            // Named stations first: a table of "no name" rows helps nobody.
            $query->orderByRaw('COALESCE(name, brand) IS NULL')->orderBy('country_code')->orderByRaw('COALESCE(name, brand)');
        }

        return $query->orderBy('id')->paginate(min(100, $filters['per_page'] ?? 25));
    }

    /**
     * Points for the visible part of the map. Stations are grouped on a grid
     * of about 64 screen pixels at the current zoom, so clusters never pile
     * on top of each other and the whole view is always counted; close in
     * (zoom 14+) every station comes back on its own.
     */
    public function map(array $bbox, int $zoom, array $filters): array
    {
        $base = $this->filtered($filters)
            ->whereBetween('latitude', [$bbox['south'], $bbox['north']])
            ->whereBetween('longitude', [$bbox['west'], $bbox['east']]);

        if ($zoom >= self::PIN_ZOOM) {
            return $base->limit(self::MAX_PINS)->get(['id', 'name', 'brand', 'latitude', 'longitude'])
                ->map(fn (FuelStation $s) => $this->pin($s))
                ->all();
        }

        $cell = 360 / (256 * 2 ** $zoom) * 64;
        $groups = (clone $base)
            ->selectRaw('FLOOR(latitude / ?) as gy, FLOOR(longitude / ?) as gx, COUNT(*) as cnt, AVG(latitude) as lat, AVG(longitude) as lng, MIN(id) as sample_id', [$cell, $cell])
            ->groupBy('gy', 'gx')
            ->get();

        $singles = FuelStation::query()
            ->whereIn('id', $groups->where('cnt', 1)->pluck('sample_id'))
            ->get(['id', 'name', 'brand', 'latitude', 'longitude'])
            ->keyBy('id');

        return $groups->map(fn ($g) => (int) $g->cnt === 1 && ($station = $singles->get($g->sample_id))
            ? $this->pin($station)
            : ['type' => 'cluster', 'lat' => (float) $g->lat, 'lng' => (float) $g->lng, 'count' => (int) $g->cnt]
        )->values()->all();
    }

    private function pin(FuelStation $station): array
    {
        return [
            'type' => 'station',
            'id' => $station->id,
            'lat' => $station->latitude,
            'lng' => $station->longitude,
            'name' => $station->name,
            'brand' => in_array($station->brand, self::NOT_BRANDS, true) ? null : $station->brand,
        ];
    }

    public function show(FuelStation $station): array
    {
        $nearby = FuelStation::query()
            ->whereKeyNot($station->id)
            ->with('fuelTypes');
        $this->withinBox($nearby, $station->latitude, $station->longitude, self::NEARBY_KM);
        $this->withDistance($nearby, $station->latitude, $station->longitude);

        return [
            ...$this->row($station->loadMissing('fuelTypes')),
            'nearby' => $nearby
                ->having('distance_km', '<=', self::NEARBY_KM)
                ->orderBy('distance_km')
                ->limit(6)
                ->get()
                ->map(fn (FuelStation $s) => $this->row($s))
                ->all(),
        ];
    }

    public function row(FuelStation $station): array
    {
        $types = $station->fuelTypes->pluck('fuel_type')->values();

        return [
            'id' => $station->id,
            'name' => $station->name,
            'brand' => in_array($station->brand, self::NOT_BRANDS, true) ? null : $station->brand,
            'country' => $station->country_code ? $this->country($station->country_code) : null,
            'latitude' => $station->latitude,
            'longitude' => $station->longitude,
            'address' => $station->address,
            'fuels' => FuelGroup::groupsOf($types),
            'fuel_types' => $types->all(),
            'distance_km' => isset($station->distance_km) ? round((float) $station->distance_km, 1) : null,
            'synced_at' => $station->last_synced_at?->toIso8601String(),
        ];
    }

    private function filtered(array $filters): Builder
    {
        return FuelStation::query()
            ->when($filters['country'] ?? null, fn ($q, $country) => $q->where('country_code', $country))
            ->when($filters['brand'] ?? null, fn ($q, $brand) => $q->where('brand', $brand))
            ->when($filters['fuel'] ?? null, fn ($q, $fuel) => $q->whereHas(
                'fuelTypes',
                fn ($t) => $t->whereIn('fuel_type', $this->rawTypes(FuelGroup::from($fuel)))
            ))
            ->when(trim((string) ($filters['search'] ?? '')), function ($q, $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('brand', 'like', $like)->orWhere('address', 'like', $like));
            });
    }

    /** Raw OSM values stored for a group; a sentinel when there are none, so the filter still excludes everything. */
    private function rawTypes(FuelGroup $group): array
    {
        $types = array_values(array_filter($this->allRawTypes(), fn ($type) => FuelGroup::fromType($type) === $group));

        return $types ?: ['__none__'];
    }

    private function allRawTypes(): array
    {
        return Cache::remember('carrier:fuel-stations:raw-types:'.FuelStationFuelType::query()->max('id'), now()->addHour(), fn () => FuelStationFuelType::query()->distinct()->pluck('fuel_type')->all());
    }

    /** SQL CASE folding raw types into groups, built from the values actually stored. */
    private function groupCase(): array
    {
        $byGroup = [];
        foreach ($this->allRawTypes() as $type) {
            if ($group = FuelGroup::fromType($type)) {
                $byGroup[$group->value][] = $type;
            }
        }
        if (! $byGroup) {
            return ['sql' => 'NULL', 'bindings' => []];
        }

        $sql = 'CASE';
        $bindings = [];
        foreach ($byGroup as $group => $types) {
            $sql .= ' WHEN t.fuel_type IN ('.implode(',', array_fill(0, count($types), '?')).') THEN ?';
            array_push($bindings, ...[...$types, $group]);
        }

        return ['sql' => $sql.' END', 'bindings' => $bindings];
    }

    private function withDistance(Builder $query, float $lat, float $lng): void
    {
        $query->select('fuel_stations.*')->selectRaw(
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
        $station = new FuelStation(['country_code' => $code]);

        return ['code' => $code, 'name' => $station->country_name, 'flag' => $station->country_flag];
    }
}
