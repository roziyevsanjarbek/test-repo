<?php

namespace App\Http\Controllers\Api\Driver\Cargo;

use App\Domain\Cargo\Actions\TripJob\CreateCargoTripApplicationAction;
use App\Domain\Cargo\Actions\TripJob\WithdrawCargoTripApplicationAction;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Driver\Cargo\ApplyCargoTripJobRequest;
use App\Http\Resources\Cargo\CargoTripApplicationResource;
use App\Repositories\Cargo\CargoTripApplicationRepository;
use App\Repositories\Contracts\Cargo\CargoTripApplicationRepositoryInterface;
use App\Repositories\Contracts\Cargo\CargoTripJobRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Driver applying to / managing its own applications on one-trip jobs —
 * the one-trip counterpart of Api\Driver\Cargo\OfferController.
 */
class TripJobApplicationController extends Controller
{
    public function __construct(
        protected CargoTripJobRepositoryInterface $tripJobRepository,
        protected CargoTripApplicationRepositoryInterface $applicationRepository,
    ) {
    }

    public function store(ApplyCargoTripJobRequest $request, int $tripJobId, CreateCargoTripApplicationAction $action): JsonResponse
    {
        $tripJob = $this->tripJobRepository->findPublished($tripJobId);

        abort_if(! $tripJob, 404, 'Trip job not found');

        $application = $action->execute($tripJob, DriverProfile::current(), $request->validated());

        return $this->success(new CargoTripApplicationResource($application->load(CargoTripApplicationRepository::DEFAULT_WITH)), 'cargo.trip_job.application.created', 201);
    }

    public function index(Request $request): JsonResponse
    {
        $applications = $this->applicationRepository->paginateForDriver(
            DriverProfile::current(),
            $request->only(['status']),
            (int) ($request->integer('per_page') ?: 20)
        );

        return $this->responsePagination($applications, CargoTripApplicationResource::collection($applications->items()));
    }

    public function show(Request $request, int $applicationId): JsonResponse
    {
        $application = $this->applicationRepository->findForDriver(DriverProfile::current(), $applicationId);

        abort_if(! $application, 404, 'Application not found');

        return $this->success(new CargoTripApplicationResource($application));
    }

    public function withdraw(Request $request, int $applicationId, WithdrawCargoTripApplicationAction $action): JsonResponse
    {
        $application = $this->applicationRepository->findForDriver(DriverProfile::current(), $applicationId);

        abort_if(! $application, 404, 'Application not found');

        $application = $action->execute($application);

        return $this->success(
            new CargoTripApplicationResource($this->applicationRepository->findForDriver(DriverProfile::current(), $application->id)),
            'cargo.trip_job.application.withdrawn'
        );
    }
}
