<?php

namespace App\Domain\Cargo\Actions\Tracking;

use App\Domain\Cargo\Enums\CargoAssignmentStatus;
use App\Domain\Cargo\Enums\CargoOperationalStatus;
use App\Domain\Cargo\Exceptions\CargoStateException;
use App\Domain\Cargo\Models\CargoAssignment;
use App\Domain\Cargo\Models\CargoStatusHistory;
use App\Domain\Cargo\Support\CargoNotifier;
use App\Domain\Carrier\Drivers\DriverProfile;
use Illuminate\Support\Facades\DB;

/**
 * The Driver moving the trip through its operational lifecycle
 * (assigned -> going_to_pickup -> ... -> delivered -> completed). Every
 * call appends a new, immutable CargoStatusHistory row — never edits one.
 * History is keyed by `cargo_assignment_id`: one trip (the assignment a
 * carrier's one-off trip job produced) is one execution.
 */
class UpdateCargoOperationalStatusAction
{
    public function __construct(
        private readonly CargoNotifier $notifier,
    ) {}

    public function execute(
        CargoAssignment $assignment,
        DriverProfile $driver,
        CargoOperationalStatus $status,
        ?float $latitude = null,
        ?float $longitude = null,
        ?string $notes = null,
        ?array $metadata = null,
    ): CargoStatusHistory {
        if (! $assignment->isActive()) {
            throw new CargoStateException('This assignment is no longer active.');
        }

        $current = $this->currentStatus($assignment->id);

        if (! in_array($status, $current->next(), true)) {
            $allowed = implode(', ', array_map(fn ($s) => $s->value, $current->next()));
            throw new CargoStateException(
                "Cannot move from '{$current->value}' to '{$status->value}'. Allowed next: [{$allowed}]."
            );
        }

        $history = DB::transaction(function () use ($assignment, $driver, $status, $latitude, $longitude, $notes, $metadata) {
            $history = CargoStatusHistory::create([
                'cargo_assignment_id' => $assignment->id,
                'driver_id' => $driver->id,
                'actor_type' => $driver->getMorphClass(),
                'actor_id' => $driver->id,
                'status' => $status,
                'occurred_at' => now(),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'comment' => $notes,
                'metadata' => $metadata,
            ]);

            if (in_array($assignment->status, [CargoAssignmentStatus::ASSIGNED, CargoAssignmentStatus::ACCEPTED], true)) {
                $assignment->update(['status' => CargoAssignmentStatus::STARTED, 'started_at' => now()]);
            }

            if ($status === CargoOperationalStatus::COMPLETED) {
                $assignment->update(['status' => CargoAssignmentStatus::COMPLETED, 'completed_at' => now()]);
            }

            return $history;
        });

        $this->notifier->tripStatusUpdated($assignment, $status);

        return $history;
    }

    private function currentStatus(int $assignmentId): CargoOperationalStatus
    {
        $latest = CargoStatusHistory::query()
            ->where('cargo_assignment_id', $assignmentId)
            ->latest('occurred_at')
            ->latest('id')
            ->first();

        return $latest?->status ?? CargoOperationalStatus::ASSIGNED;
    }
}
