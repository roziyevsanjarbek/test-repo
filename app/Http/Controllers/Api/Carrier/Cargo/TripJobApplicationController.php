<?php

namespace App\Http\Controllers\Api\Carrier\Cargo;

use App\Domain\Cargo\Actions\TripJob\AcceptCargoTripApplicationAction;
use App\Domain\Cargo\Actions\TripJob\RejectCargoTripApplicationAction;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Carrier\Support\DriverHistorySummary;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Carrier\Cargo\RejectCargoTripApplicationRequest;
use App\Http\Resources\Cargo\CargoTripApplicationResource;
use App\Repositories\Contracts\Cargo\CargoTripApplicationRepositoryInterface;
use App\Repositories\Contracts\Cargo\CargoTripJobRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Carrier reviewing/accepting/rejecting Driver applications on its own
 * one-trip job postings.
 */
class TripJobApplicationController extends Controller
{
    public function __construct(
        protected CargoTripJobRepositoryInterface $tripJobRepository,
        protected CargoTripApplicationRepositoryInterface $applicationRepository,
    ) {
    }

    public function index(Request $request, int $tripJobId): JsonResponse
    {
        $tripJob = $this->ownedJobOrFail($request, $tripJobId);

        $applications = $this->applicationRepository->paginateForJob(
            $tripJob->id,
            $request->only(['status']),
            min(100, (int) ($request->integer('per_page') ?: 20))
        );

        // The carrier compares many applicants at once: each row carries a short history summary.
        $summaries = app(DriverHistorySummary::class)->forDrivers(collect($applications->items())->pluck('driver_id')->all());
        $items = collect($applications->items())->map(function ($application) use ($summaries) {
            return [
                ...(new CargoTripApplicationResource($application))->resolve(),
                'history_summary' => $summaries[$application->driver_id] ?? null,
            ];
        });

        return $this->responsePagination($applications, $items);
    }

    public function show(Request $request, int $tripJobId, int $applicationId): JsonResponse
    {
        $this->ownedJobOrFail($request, $tripJobId);

        $application = $this->applicationRepository->findForJob($tripJobId, $applicationId);

        abort_if(! $application, 404, 'Application not found');

        return $this->success(new CargoTripApplicationResource($application));
    }

    public function accept(Request $request, int $tripJobId, int $applicationId, AcceptCargoTripApplicationAction $action): JsonResponse
    {
        $this->ownedJobOrFail($request, $tripJobId);

        $application = $this->applicationRepository->findForJob($tripJobId, $applicationId);

        abort_if(! $application, 404, 'Application not found');

        $application = $action->execute($application, $request->user('carrier'));

        return $this->success(
            new CargoTripApplicationResource($this->applicationRepository->findForJob($tripJobId, $application->id)),
            'cargo.trip_job.application.accepted'
        );
    }

    public function reject(RejectCargoTripApplicationRequest $request, int $tripJobId, int $applicationId, RejectCargoTripApplicationAction $action): JsonResponse
    {
        $this->ownedJobOrFail($request, $tripJobId);

        $application = $this->applicationRepository->findForJob($tripJobId, $applicationId);

        abort_if(! $application, 404, 'Application not found');

        $application = $action->execute($application, $request->user('carrier'), $request->validated('reason'));

        return $this->success(
            new CargoTripApplicationResource($this->applicationRepository->findForJob($tripJobId, $application->id)),
            'cargo.trip_job.application.rejected'
        );
    }

    private function ownedJobOrFail(Request $request, int $tripJobId): CargoTripJob
    {
        $tripJob = $this->tripJobRepository->findForCarrier($request->user('carrier'), $tripJobId);

        abort_if(! $tripJob, 404, 'Trip job not found');

        return $tripJob;
    }
}
