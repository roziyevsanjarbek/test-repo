<?php

namespace App\Http\Controllers\Api\TruckMarket;

use App\Domain\TruckMarket\Actions\RecalculateCompletenessAction;
use App\Http\Controllers\Api\TruckMarket\Concerns\ResolvesTruckMarketSeller;
use App\Http\Controllers\Controller;
use App\Http\Requests\TruckMarket\StoreTireRequest;
use Illuminate\Http\Request;

class TireController extends Controller
{
    use ResolvesTruckMarketSeller;

    public function index(Request $request, int $truckListingId)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);

        return $this->success($listing->tires);
    }

    public function store(StoreTireRequest $request, int $truckListingId, RecalculateCompletenessAction $recalculateCompleteness)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);

        $tire = $listing->tires()->create($request->validated());
        $recalculateCompleteness->execute($listing);

        return $this->success($tire, 'response.truck_listing.tire_added', 201);
    }

    public function destroy(Request $request, int $truckListingId, int $tireId, RecalculateCompletenessAction $recalculateCompleteness)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);

        $listing->tires()->findOrFail($tireId)->delete();
        $recalculateCompleteness->execute($listing);

        return $this->success(null, 'response.truck_listing.tire_removed');
    }
}
