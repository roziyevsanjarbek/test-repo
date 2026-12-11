<?php

namespace App\Repositories\Contracts\Cargo;

use App\Domain\Cargo\Models\CargoAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface CargoAssignmentRepositoryInterface
{
    public function create(array $data): CargoAssignment;

    /**
     * Close `$current` (status=cancelled, `$reason`) and insert a brand new
     * row carrying `$driverId`/`$vehicleId` for the same trip job/carrier
     * — history is never overwritten. Shared by every path that fills in or
     * changes an assignment's Driver (Carrier assigning an Employee, a
     * one-trip job application being accepted, ...).
     */
    public function replaceDriver(CargoAssignment $current, ?int $driverId, ?int $vehicleId, string $reason): CargoAssignment;

    /**
     * The single source of truth for "is this Driver currently busy?" — a
     * Driver may have at most one active (assigned/accepted/started)
     * CargoAssignment at a time, whether a Carrier assigned its
     * own Employee or accepted the Driver's one-trip job application. Used
     * whenever a Driver is about to be committed to a trip.
     */
    public function hasActiveAssignment(int $driverId, ?int $excludingAssignmentId = null): bool;

    /**
     * The assignment currently holding this Driver, or null if free — same
     * rule as hasActiveAssignment(), but it hands back the blocker so the
     * caller can name it.
     */
    public function activeAssignmentFor(int $driverId, ?int $excludingAssignmentId = null): ?CargoAssignment;

    public function find(int $assignmentId): ?CargoAssignment;

    public function findForCarrier(Model $carrier, int $assignmentId): ?CargoAssignment;

    public function findForDriver(Model $driver, int $assignmentId): ?CargoAssignment;



    public function paginateForCarrier(Model $carrier, array $filters, int $perPage): LengthAwarePaginator;

    public function paginateForDriver(Model $driver, array $filters, int $perPage): LengthAwarePaginator;
}
