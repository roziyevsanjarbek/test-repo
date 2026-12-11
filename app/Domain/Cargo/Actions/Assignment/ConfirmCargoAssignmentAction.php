<?php

namespace App\Domain\Cargo\Actions\Assignment;

use App\Domain\Cargo\Enums\CargoAssignmentStatus;
use App\Domain\Cargo\Exceptions\CargoStateException;
use App\Domain\Cargo\Models\CargoAssignment;

/**
 * The Driver or the Carrier confirming they will perform a freshly
 * created assignment. "09:10 — Driver accepted assignment" in the tracking
 * timeline is this event, recorded via `accepted_at` on the assignment row.
 */
class ConfirmCargoAssignmentAction
{
    public function execute(CargoAssignment $assignment): CargoAssignment
    {
        if ($assignment->status !== CargoAssignmentStatus::ASSIGNED) {
            throw new CargoStateException('Only a freshly assigned assignment can be confirmed.');
        }

        $assignment->update([
            'status' => CargoAssignmentStatus::ACCEPTED,
            'accepted_at' => now(),
        ]);

        return $assignment->fresh();
    }
}
