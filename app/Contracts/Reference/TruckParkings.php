<?php

namespace App\Contracts\Reference;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Truck parkings (IRU TRANSPark, D10), for the carrier's "Parkings" page.
 * IziDriver syncs them; every value is plain data, ready for JSON.
 */
interface TruckParkings
{
    /** Totals per country, service and security level. */
    public function summary(): array;

    /**
     * Paged rows: search, country, services, min_security, min_comfort; with lat+lng nearest first.
     *
     * @return LengthAwarePaginator<int, array>
     */
    public function list(array $filters): LengthAwarePaginator;

    /** Clustered points inside a box: [south, north, west, east]. */
    public function map(array $bbox, int $zoom, array $filters): array;

    /**
     * One parking with the parkings around it.
     *
     * @throws ModelNotFoundException for an unknown parking
     */
    public function show(int $parkingId): array;
}
