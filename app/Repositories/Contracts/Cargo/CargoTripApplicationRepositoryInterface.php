<?php

namespace App\Repositories\Contracts\Cargo;

use App\Domain\Cargo\Models\CargoTripApplication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CargoTripApplicationRepositoryInterface
{
    public function create(array $data): CargoTripApplication;

    public function findForJob(int $tripJobId, int $applicationId): ?CargoTripApplication;

    public function findForDriver(Model $driver, int $applicationId): ?CargoTripApplication;

    public function paginateForJob(int $tripJobId, array $filters, int $perPage): LengthAwarePaginator;

    public function paginateForDriver(Model $driver, array $filters, int $perPage): LengthAwarePaginator;

    public function pendingForJob(int $tripJobId, ?int $excludingApplicationId = null): Collection;

    public function hasPendingApplicationFromDriver(int $tripJobId, Model $driver): bool;
}
