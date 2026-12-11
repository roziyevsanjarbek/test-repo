<?php

namespace App\Domain\Cargo\Actions\TripJob;

use App\Domain\Cargo\Enums\CargoTripApplicationStatus;
use App\Domain\Cargo\Exceptions\CargoStateException;
use App\Domain\Cargo\Models\CargoTripApplication;
use App\Domain\Cargo\Support\CargoNotifier;

class WithdrawCargoTripApplicationAction
{
    public function __construct(
        private readonly CargoNotifier $notifier,
    ) {}

    public function execute(CargoTripApplication $application): CargoTripApplication
    {
        if (! $application->isPending()) {
            throw new CargoStateException('Only a pending application can be withdrawn.');
        }

        $application->update([
            'status' => CargoTripApplicationStatus::WITHDRAWN,
            'responded_at' => now(),
        ]);

        $application = $application->fresh();

        $this->notifier->tripApplicationWithdrawn($application);

        return $application;
    }
}
