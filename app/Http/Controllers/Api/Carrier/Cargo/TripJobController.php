<?php

namespace App\Http\Controllers\Api\Carrier\Cargo;

use App\Domain\Cargo\Actions\TripJob\CancelCargoTripJobAction;
use App\Domain\Cargo\Actions\TripJob\CreateCargoTripJobAction;
use App\Domain\Cargo\Actions\TripJob\PublishCargoTripJobAction;
use App\Domain\Cargo\Actions\TripJob\UpdateCargoTripJobAction;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Carrier\Cargo\CancelCargoTripJobRequest;
use App\Http\Requests\Api\Carrier\Cargo\StoreCargoTripJobRequest;
use App\Http\Requests\Api\Carrier\Cargo\UpdateCargoTripJobRequest;
use App\Http\Resources\Cargo\CargoTripJobResource;
use App\Repositories\Contracts\Cargo\CargoTripJobRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Carrier managing its own one-trip job postings — lining up an outside
 * Driver for a trip it found outside the platform. Alternative to
 * Api\Carrier\Cargo\AssignmentController::assignDriver (its own Employees).
 */
class TripJobController extends Controller
{
    public function __construct(
        protected CargoTripJobRepositoryInterface $tripJobRepository,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $tripJobs = $this->tripJobRepository->paginateForCarrier(
            $request->user('carrier'),
            $request->only(['status']),
            (int) ($request->integer('per_page') ?: 20)
        );

        return $this->responsePagination($tripJobs, CargoTripJobResource::collection($tripJobs->items()));
    }

    public function store(StoreCargoTripJobRequest $request, CreateCargoTripJobAction $action): JsonResponse
    {
        $tripJob = $action->execute($request->user('carrier'), $request->validated());

        return $this->success(
            new CargoTripJobResource($this->tripJobRepository->find($tripJob->id)),
            'cargo.trip_job.created',
            201
        );
    }

    public function show(Request $request, int $tripJobId): JsonResponse
    {
        return $this->success(new CargoTripJobResource($this->ownedOrFail($request, $tripJobId)));
    }

    public function update(UpdateCargoTripJobRequest $request, int $tripJobId, UpdateCargoTripJobAction $action): JsonResponse
    {
        $tripJob = $this->ownedOrFail($request, $tripJobId);

        $tripJob = $action->execute($tripJob, $request->user('carrier'), $request->validated());

        return $this->success(new CargoTripJobResource($this->tripJobRepository->find($tripJob->id)), 'cargo.trip_job.updated');
    }

    public function publish(Request $request, int $tripJobId, PublishCargoTripJobAction $action): JsonResponse
    {
        $tripJob = $this->ownedOrFail($request, $tripJobId);

        $tripJob = $action->execute($tripJob, $request->user('carrier'));

        return $this->success(new CargoTripJobResource($this->tripJobRepository->find($tripJob->id)), 'cargo.trip_job.published');
    }

    public function cancel(CancelCargoTripJobRequest $request, int $tripJobId, CancelCargoTripJobAction $action): JsonResponse
    {
        $tripJob = $this->ownedOrFail($request, $tripJobId);

        $tripJob = $action->execute($tripJob, $request->user('carrier'), $request->validated('reason'));

        return $this->success(new CargoTripJobResource($this->tripJobRepository->find($tripJob->id)), 'cargo.trip_job.cancelled');
    }

    private function ownedOrFail(Request $request, int $tripJobId): CargoTripJob
    {
        $tripJob = $this->tripJobRepository->findForCarrier($request->user('carrier'), $tripJobId);

        abort_if(! $tripJob, 404, 'Trip job not found');

        return $tripJob;
    }
}
