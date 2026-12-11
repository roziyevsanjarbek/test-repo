<?php

namespace App\Contracts\FuelStation;

interface FuelStationProviderInterface
{
    /**
     * Fetch fuel stations for the given ISO 3166-1 alpha-2 country code.
     *
     * Each returned item is an array with keys: source, source_id, name,
     * brand, country_code, latitude, longitude, address, fuel_types (string[]).
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetch(string $countryCode): array;
}
