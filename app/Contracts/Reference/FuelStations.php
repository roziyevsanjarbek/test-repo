<?php

namespace App\Contracts\Reference;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Fuel stations (D10), for the carrier's "Fuel stations" page. Every value is
 * plain data, ready for JSON.
 */
interface FuelStations
{
    /** Totals per country, fuel group and brand. */
    public function summary(): array;

    /**
     * Paged rows: search, country, fuel, brand; with lat+lng nearest first.
     *
     * @return LengthAwarePaginator<int, array>
     */
    public function list(array $filters): LengthAwarePaginator;

    /** Clustered points inside a box: [south, north, west, east]. */
    public function map(array $bbox, int $zoom, array $filters): array;

    /**
     * One station with the stations around it.
     *
     * @throws ModelNotFoundException for an unknown station
     */
    public function show(int $stationId): array;
}
