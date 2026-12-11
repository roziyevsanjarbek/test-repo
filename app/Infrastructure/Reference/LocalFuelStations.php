<?php

namespace App\Infrastructure\Reference;

use App\Contracts\Reference\FuelStations;
use App\Domain\Carrier\Actions\FuelStationsAction;
use App\Models\FuelStation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** FuelStations over the fuel_stations table of this database (the monolith). */
class LocalFuelStations implements FuelStations
{
    public function __construct(private readonly FuelStationsAction $action) {}

    public function summary(): array
    {
        return $this->action->summary();
    }

    public function list(array $filters): LengthAwarePaginator
    {
        return $this->action->list($filters)->through(fn (FuelStation $station) => $this->action->row($station));
    }

    public function map(array $bbox, int $zoom, array $filters): array
    {
        return $this->action->map($bbox, $zoom, $filters);
    }

    public function show(int $stationId): array
    {
        return $this->action->show(FuelStation::query()->findOrFail($stationId));
    }
}
