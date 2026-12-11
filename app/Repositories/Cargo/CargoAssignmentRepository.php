<?php

namespace App\Repositories\Cargo;

use App\Domain\Cargo\Enums\CargoAssignmentStatus;
use App\Domain\Cargo\Models\CargoAssignment;
use App\Repositories\Contracts\Cargo\CargoAssignmentRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CargoAssignmentRepository implements CargoAssignmentRepositoryInterface
{
    /**
     * Public so callers outside this repository (the Assignment controllers
     * re-loading a just-confirmed assignment) can eager-load exactly what
     * `CargoAssignmentResource` reads.
     *
     * `tripJob.*` goes deep enough for the embedded `CargoTripJobResource` —
     * every route field is a `whenLoaded()` that silently vanishes when its
     * relation is missing.
     */
    public const DEFAULT_WITH = [
        'carrier', 'driver', 'vehicle',
        'tripJob.carrier', 'tripJob.vehicle', 'tripJob.payCurrency', 'tripJob.transportType',
        'tripJob.fromLocation.country', 'tripJob.fromLocation.state', 'tripJob.fromLocation.city',
        'tripJob.toLocation.country', 'tripJob.toLocation.state', 'tripJob.toLocation.city',
    ];

    private const ACTIVE_STATUSES = [
        CargoAssignmentStatus::ASSIGNED->value,
        CargoAssignmentStatus::ACCEPTED->value,
        CargoAssignmentStatus::STARTED->value,
    ];

    public function create(array $data): CargoAssignment
    {
        return CargoAssignment::query()->create($data);
    }

    public function hasActiveAssignment(int $driverId, ?int $excludingAssignmentId = null): bool
    {
        return $this->activeAssignmentFor($driverId, $excludingAssignmentId) !== null;
    }

    /**
     * The one assignment currently holding this Driver, or null if they are
     * free. Returned rather than just a bool so callers can say WHICH trip
     * is in the way — "this driver is busy" with no way to find out on what
     * is a dead end for whoever hits it. A trip holds the Driver until the
     * assignment itself is closed (completed or cancelled).
     */
    public function activeAssignmentFor(int $driverId, ?int $excludingAssignmentId = null): ?CargoAssignment
    {
        return CargoAssignment::query()
            ->where('driver_id', $driverId)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->when($excludingAssignmentId, fn ($q, $id) => $q->where('id', '!=', $id))
            ->with('tripJob')
            ->latest('id')
            ->first();
    }

    public function replaceDriver(CargoAssignment $current, ?int $driverId, ?int $vehicleId, string $reason): CargoAssignment
    {
        return DB::transaction(function () use ($current, $driverId, $vehicleId, $reason) {
            $current->update([
                'status' => CargoAssignmentStatus::CANCELLED,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            return $this->create([
                'cargo_trip_job_id' => $current->cargo_trip_job_id,
                'carrier_id' => $current->carrier_id,
                'driver_id' => $driverId,
                'vehicle_id' => $vehicleId,
                'status' => CargoAssignmentStatus::ASSIGNED,
                'assigned_at' => now(),
            ]);
        });
    }

    public function find(int $assignmentId): ?CargoAssignment
    {
        return CargoAssignment::query()->with(self::DEFAULT_WITH)->find($assignmentId);
    }

    public function findForCarrier(Model $carrier, int $assignmentId): ?CargoAssignment
    {
        return CargoAssignment::query()
            ->with(self::DEFAULT_WITH)
            ->where('carrier_id', $carrier->getKey())
            ->find($assignmentId);
    }

    public function findForDriver(Model $driver, int $assignmentId): ?CargoAssignment
    {
        return CargoAssignment::query()
            ->with(self::DEFAULT_WITH)
            ->where('driver_id', $driver->getKey())
            ->find($assignmentId);
    }


    public function paginateForCarrier(Model $carrier, array $filters, int $perPage): LengthAwarePaginator
    {
        return CargoAssignment::query()
            ->where('carrier_id', $carrier->getKey())
            ->when(array_key_exists('active', $filters) && $filters['active'] !== null, function ($q) use ($filters) {
                filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN)
                    ? $q->whereIn('status', self::ACTIVE_STATUSES)
                    : $q->whereNotIn('status', self::ACTIVE_STATUSES);
            })
            ->with(self::DEFAULT_WITH)
            ->latest('id')
            ->paginate($perPage);
    }

    public function paginateForDriver(Model $driver, array $filters, int $perPage): LengthAwarePaginator
    {
        return CargoAssignment::query()
            ->where('driver_id', $driver->getKey())
            ->when(array_key_exists('active', $filters) && $filters['active'] !== null, function ($q) use ($filters) {
                filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN)
                    ? $q->whereIn('status', self::ACTIVE_STATUSES)
                    : $q->whereNotIn('status', self::ACTIVE_STATUSES);
            })
            ->with(self::DEFAULT_WITH)
            ->latest('id')
            ->paginate($perPage);
    }
}
