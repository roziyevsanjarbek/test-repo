<?php

namespace App\Http\Controllers\Api\Carrier\Cargo;

use App\Contracts\Drivers\DriverDirectory;
use App\Domain\Cargo\Models\CargoStatusHistory;
use App\Http\Controllers\Controller;
use App\Http\Resources\Cargo\CargoStatusHistoryResource;
use App\Http\Resources\Cargo\LocationResource;
use App\Repositories\Contracts\Cargo\CargoAssignmentRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Carrier viewing operational progress + its assigned Driver's last known
 * location for one of its own assignments — read-only (only the Driver
 * updates status/location).
 */
class TrackingController extends Controller
{
    public function __construct(
        protected CargoAssignmentRepositoryInterface $assignmentRepository,
        protected DriverDirectory $drivers,
    ) {
    }

    public function show(Request $request, int $assignmentId): JsonResponse
    {
        $assignment = $this->assignmentRepository->findForCarrier($request->user('carrier'), $assignmentId);

        abort_if(! $assignment, 404, 'Assignment not found');

        $history = CargoStatusHistory::timelineFor($assignment->id);

        // The driver's live position is only the carrier's business while the trip runs.
        $driverLocation = $assignment->driver_id && $assignment->isActive()
            ? $this->drivers->latestPosition((int) $assignment->driver_id)
            : null;

        $from = $assignment->routeFrom();
        $to = $assignment->routeTo();

        return $this->success([
            'assignment_id' => $assignment->id,
            // The two fixed pins the `driver_location` below moves between.
            'route' => [
                'from' => $from ? LocationResource::make($from) : null,
                'to' => $to ? LocationResource::make($to) : null,
            ],
            'status_history' => CargoStatusHistoryResource::collection($history),
            'driver_location' => $driverLocation ? [
                'latitude' => $driverLocation->latitude,
                'longitude' => $driverLocation->longitude,
                'recorded_at' => $driverLocation->recordedAt?->format('Y-m-d H:i:s'),
            ] : null,
        ]);
    }
}
