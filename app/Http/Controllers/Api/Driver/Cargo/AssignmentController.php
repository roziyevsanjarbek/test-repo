<?php

namespace App\Http\Controllers\Api\Driver\Cargo;

use App\Domain\Cargo\Actions\Assignment\ConfirmCargoAssignmentAction;
use App\Domain\Cargo\Actions\Review\CreateCargoAssignmentReviewAction;
use App\Domain\Cargo\Actions\Tracking\UpdateCargoOperationalStatusAction;
use App\Domain\Cargo\Actions\Tracking\UpdateDriverLocationAction;
use App\Domain\Cargo\Enums\CargoOperationalStatus;
use App\Domain\Cargo\Models\CargoAssignment;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Driver\Cargo\UpdateDriverLocationRequest;
use App\Http\Requests\Api\Driver\Cargo\UpdateOperationalStatusRequest;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Resources\Cargo\CargoAssignmentResource;
use App\Http\Resources\Cargo\CargoStatusHistoryResource;
use App\Http\Resources\ReviewResource;
use App\Repositories\Cargo\CargoAssignmentRepository;
use App\Repositories\Contracts\Cargo\CargoAssignmentRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Driver's own Cargo assignments — confirming them and driving the
 * operational lifecycle (going_to_pickup -> ... -> delivered -> completed).
 */
class AssignmentController extends Controller
{
    public function __construct(
        protected CargoAssignmentRepositoryInterface $assignmentRepository,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $assignments = $this->assignmentRepository->paginateForDriver(
            DriverProfile::current(),
            $request->only(['active']),
            (int) ($request->integer('per_page') ?: 20)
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

    public function updateStatus(UpdateOperationalStatusRequest $request, int $assignmentId, UpdateCargoOperationalStatusAction $action): JsonResponse
    {
        $assignment = $this->ownedOrFail($request, $assignmentId);

        $history = $action->execute(
            $assignment,
            DriverProfile::current(),
            CargoOperationalStatus::from($request->validated('status')),
            $request->validated('latitude'),
            $request->validated('longitude'),
            $request->validated('notes'),
            $request->validated('metadata'),
        );

        return $this->success(new CargoStatusHistoryResource($history), 'cargo.status.updated', 201);
    }

    public function updateLocation(UpdateDriverLocationRequest $request, UpdateDriverLocationAction $action): JsonResponse
    {
        $location = $action->execute(
            DriverProfile::current(),
            (float) $request->validated('latitude'),
            (float) $request->validated('longitude'),
        );

        return $this->success([
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'recorded_at' => $location->recordedAt?->format('Y-m-d H:i:s'),
        ], 'cargo.location.updated');
    }

    public function review(StoreReviewRequest $request, int $assignmentId, CreateCargoAssignmentReviewAction $action): JsonResponse
    {
        $assignment = $this->ownedOrFail($request, $assignmentId);

        $review = $action->execute($assignment, DriverProfile::current(), $request->validated());

        return $this->success(new ReviewResource($review->load(['reviewer', 'reviewee'])), 'review.created', 201);
    }

    private function ownedOrFail(Request $request, int $assignmentId): CargoAssignment
    {
        $assignment = $this->assignmentRepository->findForDriver(DriverProfile::current(), $assignmentId);

        abort_if(! $assignment, 404, 'Assignment not found');

        return $assignment;
    }
}
