<?php

namespace App\Http\Controllers\Api\TruckMarket;

use App\Domain\TruckMarket\Actions\RecalculateCompletenessAction;
use App\Http\Controllers\Api\TruckMarket\Concerns\ResolvesTruckMarketSeller;
use App\Http\Controllers\Controller;
use App\Http\Requests\TruckMarket\StoreSuspensionComponentRequest;
use Illuminate\Http\Request;

class SuspensionComponentController extends Controller
{
    use ResolvesTruckMarketSeller;

    public function index(Request $request, int $truckListingId)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);

        return $this->success($listing->suspensionComponents);
    }

    /**
     * Upsert keyed by component_type — truck_suspension_components has a
     * unique(truck_listing_id, component_type) constraint, so re-submitting
     * the same component just updates its condition instead of erroring.
     */
    public function store(StoreSuspensionComponentRequest $request, int $truckListingId, RecalculateCompletenessAction $recalculateCompleteness)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);

        $component = $listing->suspensionComponents()->updateOrCreate(
            ['component_type' => $request->validated('component_type')],
            $request->validated()
        );
        $recalculateCompleteness->execute($listing);

        return $this->success($component, 'response.truck_listing.suspension_component_saved', 201);
    }

    public function destroy(Request $request, int $truckListingId, int $componentId, RecalculateCompletenessAction $recalculateCompleteness)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);

        $listing->suspensionComponents()->findOrFail($componentId)->delete();
        $recalculateCompleteness->execute($listing);

        return $this->success(null, 'response.truck_listing.suspension_component_removed');
    }
}
