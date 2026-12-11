<?php

namespace App\Domain\Cargo\Actions\TripJob;

use App\Domain\Cargo\Enums\CargoTripApplicationStatus;
use App\Domain\Cargo\Enums\CargoTripJobStatus;
use App\Domain\Cargo\Exceptions\CargoStateException;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Cargo\Support\CargoNotifier;
use App\Domain\Carrier\Models\Carrier;
use App\Repositories\Contracts\Cargo\CargoTripApplicationRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Carrier withdraws the posting before it's fulfilled. The underlying
 * CargoAssignment is untouched — it goes back to needing a driver, and the
 * Carrier may assign an Employee or open a new trip job for it later.
 */
class CancelCargoTripJobAction
{
    public function __construct(
        private readonly CargoTripApplicationRepositoryInterface $applications,
        private readonly CargoNotifier $notifier,
    ) {
    }

    public function execute(CargoTripJob $tripJob, Carrier $carrier, ?string $reason = null): CargoTripJob
    {
        if ((string) $tripJob->carrier_id !== (string) $carrier->getKey()) {
            throw new CargoStateException('This trip job does not belong to your carrier account.');
        }

        if (! in_array($tripJob->status, [CargoTripJobStatus::DRAFT, CargoTripJobStatus::PUBLISHED], true)) {
            throw new CargoStateException('Only a draft or published trip job can be cancelled.');
        }

        $waiting = [];

        DB::transaction(function () use ($tripJob, $reason, &$waiting) {
            foreach ($this->applications->pendingForJob($tripJob->id) as $application) {
                $waiting[] = $application;

                $application->update([
                    'status' => CargoTripApplicationStatus::REJECTED,
                    'responded_at' => now(),
                    'rejection_reason' => 'This trip job was cancelled by the carrier.',
                ]);
            }

            $tripJob->update([
                'status' => CargoTripJobStatus::CANCELLED,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);
        });

        $tripJob = $tripJob->fresh();

        $this->notifier->tripJobCancelled($tripJob, $waiting);

        return $tripJob;
    }
}
