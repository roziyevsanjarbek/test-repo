<?php

namespace App\Domain\Cargo\Actions\TripJob;

use App\Domain\Cargo\Enums\CargoTripApplicationStatus;
use App\Domain\Cargo\Exceptions\CargoStateException;
use App\Domain\Cargo\Models\CargoTripApplication;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Cargo\Support\CargoNotifier;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Repositories\Contracts\Cargo\CargoAssignmentRepositoryInterface;
use App\Repositories\Contracts\Cargo\CargoTripApplicationRepositoryInterface;

/**
 * A Driver applying for a one-trip job. Deliberately has no opinion on
 * whether the Driver is currently employed by any Carrier (including this
 * one) — that's the whole point of the feature: a one-off trip never
 * requires the Employee relationship. The only thing that *is* checked is
 * the same "1 Driver = 1 active Cargo/trip" invariant that applies
 * everywhere else — fail fast here; re-checked, authoritatively, at
 * acceptance time.
 */
class CreateCargoTripApplicationAction
{
    public function __construct(
        private readonly CargoTripApplicationRepositoryInterface $applications,
        private readonly CargoAssignmentRepositoryInterface $assignments,
        private readonly CargoNotifier $notifier,
    ) {
    }

    public function execute(CargoTripJob $tripJob, DriverProfile $driver, array $data): CargoTripApplication
    {
        if (! $tripJob->acceptsApplications()) {
            throw new CargoStateException('This trip job is no longer accepting applications.');
        }

        if ($this->applications->hasPendingApplicationFromDriver($tripJob->id, $driver)) {
            throw new CargoStateException('You already have a pending application for this trip job. Withdraw it before applying again.');
        }

        if ($this->assignments->hasActiveAssignment($driver->getKey())) {
            throw new CargoStateException('You already have an active cargo/trip in progress.');
        }

        $application = $this->applications->create([
            'cargo_trip_job_id' => $tripJob->id,
            'driver_id' => $driver->getKey(),
            'message' => $data['message'] ?? null,
            'status' => CargoTripApplicationStatus::PENDING,
        ]);

        $this->notifier->tripApplicationReceived($application);

        return $application;
    }
}
