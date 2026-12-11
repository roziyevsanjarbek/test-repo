<?php

namespace App\Domain\Cargo\Actions\TripJob;

use App\Domain\Cargo\Enums\CargoTripApplicationStatus;
use App\Domain\Cargo\Exceptions\CargoStateException;
use App\Domain\Cargo\Models\CargoTripApplication;
use App\Domain\Cargo\Support\CargoNotifier;
use App\Domain\Carrier\Models\Carrier;

/**
 * Carrier rejects a single application without accepting another one — the
 * job posting stays published and open to further applications.
 */
class RejectCargoTripApplicationAction
{
    public function __construct(
        private readonly CargoNotifier $notifier,
    ) {}

    public function execute(CargoTripApplication $application, Carrier $carrier, ?string $reason = null): CargoTripApplication
    {
        if ((string) $application->job->carrier_id !== (string) $carrier->getKey()) {
            throw new CargoStateException('This application does not belong to your carrier account.');
        }

        if (! $application->isPending()) {
            throw new CargoStateException('Only a pending application can be rejected.');
        }

        $application->update([
            'status' => CargoTripApplicationStatus::REJECTED,
            'responded_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $application = $application->fresh();

        $this->notifier->tripApplicationAnswered($application, 'rejected');

        return $application;
    }
}
