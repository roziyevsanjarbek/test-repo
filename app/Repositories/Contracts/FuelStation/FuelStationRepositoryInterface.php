<?php

namespace App\Repositories\Contracts\FuelStation;

use App\Models\FuelStation;
use Illuminate\Support\Collection;

interface FuelStationRepositoryInterface
{
    /**
     * Create or update fuel stations (and their fuel types) from provider data.
     * Each station array must contain: source, source_id, latitude, longitude,
     * and optionally name, brand, country_code, address, fuel_types (string[]).
     *
     * @return int number of stations written
     */
    public function upsertMany(array $stations): int;

    /**
     * Find stations, optionally filtered by country code and/or fuel type.
     * Each station is returned with its fuelTypes relation loaded.
     */
    public function search(?string $country = null, ?string $fuelType = null): Collection;

    /**
     * Viewport (bbox) map query: only stations whose coordinate falls inside
     * $bbox ['south','north','west','east'], clustered server-side when
     * zoomed out so the response stays bounded regardless of how many of
     * the ~47k stations actually fall in view.
     *
     * Pins are {type: fuel_station, id, lat, lng, name, brand}; clusters
     * {type: cluster, lat, lng, count}. $fuelTypes: keys of
     * FuelStationRepository::MAP_FUEL_TYPES, a station with any of them stays.
     *
     * @param  list<string>  $fuelTypes
     * @return array<int, array{type: string, lat: float, lng: float}>
     */
    public function map(array $bbox, int $zoom, ?string $country = null, array $fuelTypes = []): array;

    /** One station with its fuel types, or null. */
    public function find(int $id): ?FuelStation;
}
