<?php

namespace App\Domain\Cargo\Actions\Review;

use App\Actions\CreateReviewAction;
use App\Domain\Cargo\Enums\CargoAssignmentStatus;
use App\Domain\Cargo\Models\CargoAssignment;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Carrier\Models\Carrier;
use App\Exceptions\ApiException;
use App\Models\Review;
use Illuminate\Database\Eloquent\Model;

/**
 * Reviews between the two parties of a completed trip (CargoAssignment):
 * the Driver and the Carrier review each other. The reviewee is always
 * derived from the assignment, never trusted from the request.
 */
class CreateCargoAssignmentReviewAction
{
    public function __construct(
        private readonly CreateReviewAction $createReview,
    ) {}

    /**
     * @throws ApiException
     */
    public function execute(CargoAssignment $assignment, Model $reviewer, array $data): Review
    {
        if ($assignment->status !== CargoAssignmentStatus::COMPLETED) {
            throw new ApiException('response.review.assignment_not_completed', [], 422);
        }

        $assignment->loadMissing(['carrier', 'driver']);

        $reviewee = match (true) {
            DriverProfile::idOf($reviewer) !== null => $assignment->carrier,
            $reviewer instanceof Carrier => $assignment->driver,
            default => null,
        };

        $isValidReviewer = match (true) {
            DriverProfile::idOf($reviewer) !== null => $assignment->driver_id !== null && (string) $assignment->driver_id === (string) $reviewer->getKey(),
            $reviewer instanceof Carrier => (string) $assignment->carrier_id === (string) $reviewer->getKey(),
            default => false,
        };

        if (! $isValidReviewer || ! $reviewee) {
            throw new ApiException('response.review.not_a_party', [], 422);
        }

        return $this->createReview->execute($reviewer, $reviewee, $data, $assignment);
    }
}
