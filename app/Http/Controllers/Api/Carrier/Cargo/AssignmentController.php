<?php

namespace App\Http\Controllers\Api\Carrier\Cargo;

use App\Domain\Cargo\Actions\Assignment\AssignDriverToCargoAction;
use App\Domain\Cargo\Actions\Assignment\ConfirmCargoAssignmentAction;
use App\Domain\Cargo\Actions\Review\CreateCargoAssignmentReviewAction;
use App\Domain\Cargo\Models\CargoAssignment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Carrier\Cargo\AssignDriverRequest;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Resources\Cargo\CargoAssignmentResource;
use App\Http\Resources\ReviewResource;
use App\Repositories\Cargo\CargoAssignmentRepository;
use App\Repositories\Contracts\Cargo\CargoAssignmentRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Carrier's own Cargo assignments — confirming them and, uniquely to Flow
 * B, assigning one of its Drivers (+ optional Vehicle) to perform it.
 */
class AssignmentController extends Controller
{
    public function __construct(
        protected CargoAssignmentRepositoryInterface $assignmentRepository,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $assignments = $this->assignmentRepository->paginateForCarrier(
            $request->user('carrier'),
            $request->only(['active']),
            min(100, (int) ($request->integer('per_page') ?: 20))
        );

        return $this->responsePagination($assignments, CargoAssignmentResource::collection($assignments->items()));
    }

    public function show(Request $request, int $assignmentId): JsonResponse
    {
        $assignment = $this->ownedOrFail($request, $assignmentId);

        return $this->success(new CargoAssignmentResource($assignment));
    }

    public function confirm(Request $request, int $assignmentId, ConfirmCargoAssignmentAction $action): JsonResponse
    {
        $assignment = $this->ownedOrFail($request, $assignmentId);

        $assignment = $action->execute($assignment);

        return $this->success(new CargoAssignmentResource($assignment->load(CargoAssignmentRepository::DEFAULT_WITH)), 'cargo.assignment.confirmed');
    }

    public function assignDriver(AssignDriverRequest $request, int $assignmentId, AssignDriverToCargoAction $action): JsonResponse
    {
        $assignment = $this->ownedOrFail($request, $assignmentId);

        $newAssignment = $action->execute(
            $assignment,
            $request->user('carrier'),
            (int) $request->validated('driver_id'),
            $request->validated('vehicle_id') !== null ? (int) $request->validated('vehicle_id') : null,
        );

        return $this->success(
            new CargoAssignmentResource($newAssignment->load(CargoAssignmentRepository::DEFAULT_WITH)),
            'cargo.assignment.driver_assigned'
        );
    }

    public function reviewDriver(StoreReviewRequest $request, int $assignmentId, CreateCargoAssignmentReviewAction $action): JsonResponse
    {
        $assignment = $this->ownedOrFail($request, $assignmentId);

        $review = $action->execute($assignment, $request->user('carrier'), $request->validated());

        return $this->success(new ReviewResource($review->load(['reviewer', 'reviewee'])), 'review.created', 201);
    }

    private function ownedOrFail(Request $request, int $assignmentId): CargoAssignment
    {
        $assignment = $this->assignmentRepository->findForCarrier($request->user('carrier'), $assignmentId);

        abort_if(! $assignment, 404, 'Assignment not found');

        return $assignment;
    }
}
