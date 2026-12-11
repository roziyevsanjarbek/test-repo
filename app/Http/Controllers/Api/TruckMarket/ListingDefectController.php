<?php

namespace App\Http\Controllers\Api\TruckMarket;

use App\Domain\TruckMarket\Actions\RecalculateCompletenessAction;
use App\Domain\TruckMarket\Actions\RecalculateTrustScoreAction;
use App\Http\Controllers\Api\TruckMarket\Concerns\ResolvesTruckMarketSeller;
use App\Http\Controllers\Controller;
use App\Http\Requests\TruckMarket\StoreListingDefectRequest;
use Illuminate\Http\Request;

class ListingDefectController extends Controller
{
    use ResolvesTruckMarketSeller;

    public function index(Request $request, int $truckListingId)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);

        return $this->success($listing->defects);
    }

    public function store(
        StoreListingDefectRequest $request,
        int $truckListingId,
        RecalculateCompletenessAction $recalculateCompleteness,
        RecalculateTrustScoreAction $recalculateTrustScore,
    ) {
        $listing = $this->findOwnedListing($request, $truckListingId);

        $defect = $listing->defects()->create($request->validated());
        $recalculateCompleteness->execute($listing);
        $recalculateTrustScore->execute($listing);

        return $this->success($defect, 'response.truck_listing.defect_added', 201);
    }

    public function destroy(
        Request $request,
        int $truckListingId,
        int $defectId,
        RecalculateCompletenessAction $recalculateCompleteness,
        RecalculateTrustScoreAction $recalculateTrustScore,
    ) {
        $listing = $this->findOwnedListing($request, $truckListingId);

        $listing->defects()->findOrFail($defectId)->delete();
        $recalculateCompleteness->execute($listing);
        $recalculateTrustScore->execute($listing);

        return $this->success(null, 'response.truck_listing.defect_removed');
    }
}
