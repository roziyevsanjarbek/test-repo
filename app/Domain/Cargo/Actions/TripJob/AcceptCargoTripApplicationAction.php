<?php

namespace App\Domain\Cargo\Actions\TripJob;

use App\Domain\Cargo\Enums\CargoAssignmentStatus;
use App\Domain\Cargo\Enums\CargoTripApplicationStatus;
use App\Domain\Cargo\Enums\CargoTripJobStatus;
use App\Domain\Cargo\Exceptions\CargoStateException;
use App\Domain\Cargo\Models\CargoTripApplication;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Cargo\Support\CargoNotifier;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Carrier\Models\Carrier;
use App\Repositories\Contracts\Cargo\CargoAssignmentRepositoryInterface;
use App\Repositories\Contracts\Cargo\CargoTripApplicationRepositoryInterface;
use App\Services\Chat\ChatService;
use Illuminate\Support\Facades\DB;

/**
 * Carrier accepts one Driver's application. Two different requests racing
 * to accept two different applications for the *same* job is one scenario
 * that genuinely needs a DB-level lock (a plain "is this still pending?"
 * check in PHP has a TOCTOU window a unique index can't close, since
 * nothing here is a duplicate row) — the job and application rows are
 * locked for the duration of the transaction.
 *
 * Accepting *is* the commitment, so a CargoAssignment (the trip) is
 * created immediately, gated by the "1 Driver = 1 active trip" invariant
 * enforced everywhere a Driver gets committed (AssignDriverToCargoAction
 * too). The Driver's own row is locked first, so two flows cannot commit
 * the same Driver at the same instant.
 */
class AcceptCargoTripApplicationAction
{
    public function __construct(
        private readonly CargoTripApplicationRepositoryInterface $applications,
        private readonly CargoAssignmentRepositoryInterface $assignments,
        private readonly ChatService $chat,
        private readonly CargoNotifier $notifier,
    ) {
    }

    public function execute(CargoTripApplication $application, Carrier $carrier): CargoTripApplication
    {
        if ((string) $application->job->carrier_id !== (string) $carrier->getKey()) {
            throw new CargoStateException('This application does not belong to your carrier account.');
        }

        $lost = [];

        $application = DB::transaction(function () use ($application, &$lost) {
            /** @var CargoTripJob $job */
            $job = CargoTripJob::query()->whereKey($application->cargo_trip_job_id)->lockForUpdate()->firstOrFail();
            $application = CargoTripApplication::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();

            if ($job->status !== CargoTripJobStatus::PUBLISHED) {
                throw new CargoStateException('This trip job is no longer open.');
            }

            if (! $application->isPending()) {
                throw new CargoStateException('Only a pending application can be accepted.');
            }

            DriverProfile::lock($application->driver_id);

            if ($this->assignments->hasActiveAssignment($application->driver_id)) {
                throw new CargoStateException('This driver already has another active cargo/trip.');
            }

            $application->update([
                'status' => CargoTripApplicationStatus::ACCEPTED,
                'responded_at' => now(),
            ]);

            foreach ($this->applications->pendingForJob($job->id, excludingApplicationId: $application->id) as $other) {
                $other->update([
                    'status' => CargoTripApplicationStatus::REJECTED,
                    'responded_at' => now(),
                    'rejection_reason' => 'Another driver was accepted for this trip job.',
                ]);

                $lost[] = $other;
            }

            $this->assignments->create([
                'cargo_trip_job_id' => $job->id,
                'carrier_id' => $job->carrier_id,
                'driver_id' => $application->driver_id,
                'vehicle_id' => $job->vehicle_id,
                'status' => CargoAssignmentStatus::ASSIGNED,
                'assigned_at' => now(),
            ]);

            $job->update(['status' => CargoTripJobStatus::CLOSED]);

            return $application;
        });

        $application = $application->fresh(['driver', 'job.carrier']);

        // Terms are agreed — Carrier and Driver can now talk.
        $this->chat->getOrCreatePrivateConversation($application->job->carrier, $application->driver);

        $this->notifier->tripApplicationAnswered($application, 'accepted');

        foreach ($lost as $other) {
            $this->notifier->tripApplicationAnswered($other, 'lost');
        }

        return $application;
    }
}
