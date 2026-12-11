<?php

namespace App\Http\Controllers\Api\TruckMarket;

use App\Domain\TruckMarket\Actions\RecalculateCompletenessAction;
use App\Domain\TruckMarket\Actions\RecalculateTrustScoreAction;
use App\Http\Controllers\Api\TruckMarket\Concerns\ResolvesTruckMarketSeller;
use App\Http\Controllers\Controller;
use App\Http\Requests\TruckMarket\StoreCabinFeatureRequest;

class CabinFeatureController extends Controller
{
    use ResolvesTruckMarketSeller;

    public function update(
        StoreCabinFeatureRequest $request,
        int $truckListingId,
        RecalculateCompletenessAction $recalculateCompleteness,
        RecalculateTrustScoreAction $recalculateTrustScore,
    ) {
        $listing = $this->findOwnedListing($request, $truckListingId);

        $detail = $listing->cabinFeature()->updateOrCreate([], $request->validated());

        $recalculateCompleteness->execute($listing);
        $recalculateTrustScore->execute($listing);

        return $this->success($detail, 'response.truck_listing.cabin_feature_saved');
    }
}
