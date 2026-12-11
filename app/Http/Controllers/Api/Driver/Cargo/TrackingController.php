<?php

namespace App\Http\Controllers\Api\Driver\Cargo;

use App\Domain\Cargo\Models\CargoStatusHistory;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Http\Controllers\Controller;
use App\Http\Resources\Cargo\CargoStatusHistoryResource;
use App\Http\Resources\Cargo\LocationResource;
use App\Repositories\Contracts\Cargo\CargoAssignmentRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function __construct(
        protected CargoAssignmentRepositoryInterface $assignmentRepository,
    ) {
    }

    public function show(Request $request, int $assignmentId): JsonResponse
    {
        $assignment = $this->assignmentRepository->findForDriver(DriverProfile::current(), $assignmentId);

        abort_if(! $assignment, 404, 'Assignment not found');

        $history = CargoStatusHistory::timelineFor($assignment->id);

        $from = $assignment->routeFrom();
        $to = $assignment->routeTo();

        return $this->success([
            'assignment_id' => $assignment->id,
            // The Driver is the one actually driving there, so the exact
            // pickup/delivery points travel with the status history.
            'route' => [
                'from' => $from ? LocationResource::make($from) : null,
                'to' => $to ? LocationResource::make($to) : null,
            ],
            'status_history' => CargoStatusHistoryResource::collection($history),
        ]);
    }
}
