<?php

namespace App\Http\Controllers\Api\Driver\Cargo;

use App\Http\Controllers\Controller;
use App\Http\Resources\Cargo\CargoTripJobResource;
use App\Repositories\Contracts\Cargo\CargoTripJobRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Driver browsing published one-trip job postings — the one-trip
 * counterpart of Api\Driver\Cargo\CargoMarketplaceController (whole-cargo
 * offers). Filters mirror the Cargo marketplace's route filters plus the
 * pay range that's unique to this posting.
 */
class TripJobController extends Controller
{
    private const FILTER_KEYS = [
        'from_country_id', 'from_city_id', 'to_country_id', 'to_city_id',
        'transport_type_id', 'min_pay', 'max_pay', 'pay_currency_id', 'sort',
    ];

    public function __construct(
        protected CargoTripJobRepositoryInterface $tripJobRepository,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $tripJobs = $this->tripJobRepository->paginatePublished(
            $request->only(self::FILTER_KEYS),
            (int) ($request->integer('per_page') ?: 20)
        );

        return $this->responsePagination($tripJobs, CargoTripJobResource::collection($tripJobs->items()));
    }

    public function show(int $tripJobId): JsonResponse
    {
        $tripJob = $this->tripJobRepository->findPublished($tripJobId);

        abort_if(! $tripJob, 404, 'Trip job not found');

        return $this->success(new CargoTripJobResource($tripJob));
    }
}
