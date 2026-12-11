<?php

namespace App\Repositories\Cargo;

use App\Domain\Cargo\Enums\CargoTripApplicationStatus;
use App\Domain\Cargo\Models\CargoTripApplication;
use App\Domain\Carrier\Drivers\DriverResumes;
use App\Repositories\Contracts\Cargo\CargoTripApplicationRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CargoTripApplicationRepository implements CargoTripApplicationRepositoryInterface
{
    /**
     * Goes deep enough for the nested CargoTripJobResource ->
     * LocationResource: a bare `job.fromLocation` renders a route with no coordinates,
     * country, state or city at all, because every one of those fields is a
     * `whenLoaded()` that silently vanishes when its relation is missing.
     *
     * Public so the Driver's apply endpoint can re-load a just-created
     * application into the very same shape the listings return.
     */
    public const DEFAULT_WITH = [
        'driver.avatar', 'job.carrier', 'job.payCurrency', 'job.transportType',
        'job.fromLocation.country', 'job.fromLocation.state', 'job.fromLocation.city',
        'job.toLocation.country', 'job.toLocation.state', 'job.toLocation.city',
    ];

    public function create(array $data): CargoTripApplication
    {
        return CargoTripApplication::query()->create($data);
    }

    public function findForJob(int $tripJobId, int $applicationId): ?CargoTripApplication
    {
        return self::withResumes(CargoTripApplication::query()
            ->with(self::DEFAULT_WITH)
            ->where('cargo_trip_job_id', $tripJobId)
            ->find($applicationId));
    }

    public function findForDriver(Model $driver, int $applicationId): ?CargoTripApplication
    {
        return self::withResumes(CargoTripApplication::query()
            ->with(self::DEFAULT_WITH)
            ->where('driver_id', $driver->getKey())
            ->find($applicationId));
    }

    public function paginateForJob(int $tripJobId, array $filters, int $perPage): LengthAwarePaginator
    {
        return self::withResumes(CargoTripApplication::query()
            ->where('cargo_trip_job_id', $tripJobId)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->with(self::DEFAULT_WITH)
            ->latest('id')
            ->paginate($perPage));
    }

    public function paginateForDriver(Model $driver, array $filters, int $perPage): LengthAwarePaginator
    {
        return self::withResumes(CargoTripApplication::query()
            ->where('driver_id', $driver->getKey())
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->with(self::DEFAULT_WITH)
            ->latest('id')
            ->paginate($perPage));
    }

    /**
     * The resumes come from IziDriver (DriverDirectory D6), not a relation.
     *
     * @template T of CargoTripApplication|LengthAwarePaginator|null
     *
     * @param  T  $result
     * @return T
     */
    public static function withResumes(CargoTripApplication|LengthAwarePaginator|null $result): CargoTripApplication|LengthAwarePaginator|null
    {
        DriverResumes::on($result instanceof LengthAwarePaginator ? $result->getCollection() : $result);

        return $result;
    }

    public function pendingForJob(int $tripJobId, ?int $excludingApplicationId = null): Collection
    {
        return CargoTripApplication::query()
            ->where('cargo_trip_job_id', $tripJobId)
            ->where('status', CargoTripApplicationStatus::PENDING->value)
            ->when($excludingApplicationId, fn ($q, $id) => $q->where('id', '!=', $id))
            ->get();
    }

    public function hasPendingApplicationFromDriver(int $tripJobId, Model $driver): bool
    {
        return CargoTripApplication::query()
            ->where('cargo_trip_job_id', $tripJobId)
            ->where('driver_id', $driver->getKey())
            ->where('status', CargoTripApplicationStatus::PENDING->value)
            ->exists();
    }
}
