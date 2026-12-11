<?php

namespace App\Domain\Employee\Actions;

use App\Actions\CreateReviewAction;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Employee\Models\Employee;
use App\Exceptions\ApiException;
use App\Models\Review;
use Illuminate\Database\Eloquent\Model;

/**
 * Carrier<->Driver reviews, keyed off a real employment relationship (an
 * Employee row) rather than a specific cargo job — the same employment
 * record backs one review per direction (reviewer), enforced by the
 * reviews table's unique(reviewable, reviewer) constraint.
 */
class CreateEmployeeReviewAction
{
    public function __construct(
        private readonly CreateReviewAction $createReview,
    ) {}

    public function execute(Employee $employee, Model $reviewer, array $data): Review
    {
        $reviewee = match (true) {
            $reviewer instanceof Carrier => $employee->driver,
            DriverProfile::idOf($reviewer) !== null => $employee->carrier,
            default => null,
        };

        $isValidReviewer = match (true) {
            $reviewer instanceof Carrier => (string) $employee->carrier_id === (string) $reviewer->getKey(),
            DriverProfile::idOf($reviewer) !== null => (string) $employee->driver_id === (string) $reviewer->getKey(),
            default => false,
        };

        if (! $isValidReviewer || ! $reviewee) {
            throw new ApiException('response.review.not_a_party', [], 422);
        }

        return $this->createReview->execute($reviewer, $reviewee, $data, $employee);
    }
}
