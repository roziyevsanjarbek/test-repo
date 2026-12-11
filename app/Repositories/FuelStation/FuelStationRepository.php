<?php

namespace App\Repositories\FuelStation;

use App\Models\FuelStation;
use App\Repositories\Contracts\FuelStation\FuelStationRepositoryInterface;
use Illuminate\Support\Collection;

readonly class FuelStationRepository implements FuelStationRepositoryInterface
{
    public function __construct(
        private FuelStation $model,
    ) {}

    public function upsertMany(array $stations): int
    {
        $written = 0;

        foreach ($stations as $station) {
            $fuelStation = $this->model->newQuery()->updateOrCreate(
                [
                    'source'    => $station['source'],
                    'source_id' => $station['source_id'],
                ],
                [
                    'name'           => $station['name'] ?? null,
                    'brand'          => $station['brand'] ?? null,
                    'country_code'   => $station['country_code'] ?? null,
                    'latitude'       => $station['latitude'],
                    'longitude'      => $station['longitude'],
                    'address'        => $station['address'] ?? null,
                    'last_synced_at' => now(),
                ]
            );

            $fuelStation->fuelTypes()->delete();

            if (!empty($station['fuel_types'])) {
                $fuelStation->fuelTypes()->createMany(
                    collect($station['fuel_types'])
                        ->unique()
                        ->map(fn ($type) => ['fuel_type' => $type])
                        ->all()
                );
            }

            $written++;
        }

        return $written;
    }

    public function search(?string $country = null, ?string $fuelType = null): Collection
    {
        return $this->model->newQuery()
            ->when($country, fn ($query, $value) => $query->where('country_code', $value))
            ->when($fuelType, fn ($query, $value) => $query->whereHas(
                'fuelTypes',
                fn ($fuelTypeQuery) => $fuelTypeQuery->where('fuel_type', $value)
            ))
            ->with('fuelTypes')
            ->get();
    }

    /** From this zoom on every station comes as a pin (the same as the parking map). */
    private const PIN_ZOOM = 12;

    private const MAX_MAP_POINTS = 500;

    /**
     * The keys the app filters by, and the raw OSM spellings each one covers
     * (fuel_station_fuel_types holds what OSM wrote).
     */
    public const MAP_FUEL_TYPES = [
        'octane_80' => ['octane_80'],
        'octane_91' => ['octane_91'],
        'octane_92' => ['octane_92'],
        'octane_95' => ['octane_95'],
        'octane_98' => ['octane_98'],
        'diesel' => ['diesel'],
        'gas' => ['gas', 'lpg'],
        'methane' => ['methane', 'metan', 'cng'],
        'propane' => ['propane', 'propan'],
        'electric' => ['electric', 'electricity'],
    ];

    public function map(array $bbox, int $zoom, ?string $country = null, array $fuelTypes = []): array
    {
        $raw = collect($fuelTypes)->flatMap(fn (string $key) => self::MAP_FUEL_TYPES[$key] ?? [$key])->unique()->values()->all();

        $base = $this->model->newQuery()
            ->whereBetween('latitude', [$bbox['south'], $bbox['north']])
            ->whereBetween('longitude', [$bbox['west'], $bbox['east']])
            ->when($country, fn ($query, $value) => $query->where('country_code', $value))
            ->when($raw !== [], fn ($query) => $query->whereHas(
                'fuelTypes',
                fn ($fuelTypeQuery) => $fuelTypeQuery->whereIn('fuel_type', $raw)
            ));
        $pinColumns = ['id', 'name', 'brand', 'latitude', 'longitude'];

        if ($zoom >= self::PIN_ZOOM) {
            return $base->limit(self::MAX_MAP_POINTS)->get($pinColumns)
                ->map(fn (FuelStation $station) => $this->pin($station))
                ->all();
        }

        // Grid of a quarter map tile (360 / 2^zoom / 4 degrees); a cluster sits
        // on the average of its stations, not on the cell centre.
        $cell = 360 / 2 ** $zoom / 4;
        // Never more than ~500 elements: widen the cell until the grid fits.
        do {
            $groups = (clone $base)
                ->selectRaw('FLOOR(latitude / ?) as gy, FLOOR(longitude / ?) as gx, COUNT(*) as cnt, AVG(latitude) as lat, AVG(longitude) as lng, MIN(id) as sample_id', [$cell, $cell])
                ->groupBy('gy', 'gx')
                ->get();
            $cell *= 2;
        } while ($groups->count() > self::MAX_MAP_POINTS);

        $singles = $this->model->newQuery()
            ->whereIn('id', $groups->where('cnt', 1)->pluck('sample_id'))
            ->get($pinColumns)
            ->keyBy('id');

        return $groups->map(fn ($group) => (int) $group->cnt === 1 && ($station = $singles->get($group->sample_id))
            ? $this->pin($station)
            : ['type' => 'cluster', 'lat' => (float) $group->lat, 'lng' => (float) $group->lng, 'count' => (int) $group->cnt]
        )->values()->all();
    }

    public function find(int $id): ?FuelStation
    {
        return $this->model->newQuery()->with('fuelTypes')->find($id);
    }

    private function pin(FuelStation $station): array
    {
        return [
            'type' => 'fuel_station',
            'id' => $station->id,
            'lat' => (float) $station->latitude,
            'lng' => (float) $station->longitude,
            'name' => $station->name,
            'brand' => $station->brand,
        ];
    }
}
