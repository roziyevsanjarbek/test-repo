<?php

namespace App\Infrastructure\Reference;

use App\Contracts\Reference\TruckParkings;
use App\Domain\Parking\Actions\TruckParkingsAction;
use App\Domain\Parking\Models\TruckParking;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** TruckParkings over the truck_parkings table of this database (the monolith). */
class LocalTruckParkings implements TruckParkings
{
    public function __construct(private readonly TruckParkingsAction $action) {}

    public function summary(): array
    {
        return $this->action->summary();
    }

    public function list(array $filters): LengthAwarePaginator
    {
        return $this->action->list($filters)->through(fn (TruckParking $parking) => $this->action->row($parking));
    }

    public function map(array $bbox, int $zoom, array $filters): array
    {
        return $this->action->map($bbox, $zoom, $filters);
    }

    public function show(int $parkingId): array
    {
        return $this->action->show(TruckParking::query()->findOrFail($parkingId));
    }
}
