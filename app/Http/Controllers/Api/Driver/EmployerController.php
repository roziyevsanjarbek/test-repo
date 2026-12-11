<?php

namespace App\Http\Controllers\Api\Driver;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Employee\Actions\CreateEmployeeReviewAction;
use App\Domain\Employee\Models\Employee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Resources\ReviewResource;
use Illuminate\Http\JsonResponse;

/**
 * Driver's own employment relationships — currently limited to leaving a
 * review for a Carrier it has actually worked for.
 */
class EmployerController extends Controller
{
    public function review(StoreReviewRequest $request, Employee $employee, CreateEmployeeReviewAction $action): JsonResponse
    {
        $driver = DriverProfile::current();

        if ((string) $employee->driver_id !== (string) $driver->id) {
            return $this->error('Employer not found.', 404);
        }

        $review = $action->execute($employee, $driver, $request->validated());

        return $this->success(
            new ReviewResource($review->load(['reviewer', 'reviewee'])),
            'review.created',
            201
        );
    }
}
