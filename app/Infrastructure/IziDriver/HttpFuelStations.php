<?php

namespace App\Infrastructure\IziDriver;

use App\Contracts\Reference\FuelStations;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;

/** FuelStations over IziDriver's internal API (D10): IziDriver syncs the stations. */
class HttpFuelStations implements FuelStations
{
    public function __construct(private readonly IziDriverClient $izidriver) {}

    public function summary(): array
    {
        return (array) $this->izidriver->get('reference/fuel-stations/summary');
    }

    public function list(array $filters): LengthAwarePaginator
    {
        $page = Paginator::resolveCurrentPage();
        $data = (array) $this->izidriver->get('reference/fuel-stations', [...$filters, 'page' => $page]);

        return new Paginator(
            array_values((array) ($data['items'] ?? [])),
            (int) ($data['total'] ?? 0),
            (int) ($data['per_page'] ?? ($filters['per_page'] ?? 25)),
            (int) ($data['current_page'] ?? $page),
            ['path' => Paginator::resolveCurrentPath()],
        );
    }

    public function map(array $bbox, int $zoom, array $filters): array
    {
        return (array) $this->izidriver->get('reference/fuel-stations/map', [...$filters, ...$bbox, 'zoom' => $zoom]);
    }

    public function show(int $stationId): array
    {
        $data = $this->izidriver->get("reference/fuel-stations/{$stationId}");

        if (! is_array($data)) {
            throw (new ModelNotFoundException)->setModel('FuelStation', [$stationId]);
        }

        return $data;
    }
}
