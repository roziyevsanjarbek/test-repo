<?php

namespace App\Http\Controllers\Api\TruckMarket;

use App\Domain\TruckMarket\Actions\RecalculateCompletenessAction;
use App\Domain\TruckMarket\Actions\RecalculateTrustScoreAction;
use App\Http\Controllers\Api\TruckMarket\Concerns\ResolvesTruckMarketSeller;
use App\Http\Controllers\Controller;
use App\Http\Requests\TruckMarket\StoreAxleDetailRequest;

class AxleDetailController extends Controller
{
    use ResolvesTruckMarketSeller;

    public function update(
        StoreAxleDetailRequest $request,
        int $truckListingId,
        RecalculateCompletenessAction $recalculateCompleteness,
        RecalculateTrustScoreAction $recalculateTrustScore,
    ) {
        $listing = $this->findOwnedListing($request, $truckListingId);

        $detail = $listing->axleDetail()->updateOrCreate([], $request->validated());

        $recalculateCompleteness->execute($listing);
        $recalculateTrustScore->execute($listing);

        return $this->success($detail, 'response.truck_listing.axle_detail_saved');
    }
}
