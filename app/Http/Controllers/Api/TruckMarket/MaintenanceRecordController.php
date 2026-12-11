<?php

namespace App\Http\Controllers\Api\TruckMarket;

use App\Domain\TruckMarket\Actions\RecalculateCompletenessAction;
use App\Domain\TruckMarket\Actions\RecalculateTrustScoreAction;
use App\Http\Controllers\Api\TruckMarket\Concerns\ResolvesTruckMarketSeller;
use App\Http\Controllers\Controller;
use App\Http\Requests\TruckMarket\StoreMaintenanceRecordRequest;
use Illuminate\Http\Request;

class MaintenanceRecordController extends Controller
{
    use ResolvesTruckMarketSeller;

    public function index(Request $request, int $truckListingId)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);

        return $this->success($listing->maintenanceRecords);
    }

    public function store(
        StoreMaintenanceRecordRequest $request,
        int $truckListingId,
        RecalculateCompletenessAction $recalculateCompleteness,
        RecalculateTrustScoreAction $recalculateTrustScore,
    ) {
        $listing = $this->findOwnedListing($request, $truckListingId);

        $record = $listing->maintenanceRecords()->create($request->validated());
        $recalculateCompleteness->execute($listing);
        $recalculateTrustScore->execute($listing);

        return $this->success($record, 'response.truck_listing.maintenance_record_added', 201);
    }

    public function destroy(
        Request $request,
        int $truckListingId,
        int $recordId,
        RecalculateCompletenessAction $recalculateCompleteness,
        RecalculateTrustScoreAction $recalculateTrustScore,
    ) {
        $listing = $this->findOwnedListing($request, $truckListingId);

        $listing->maintenanceRecords()->findOrFail($recordId)->delete();
        $recalculateCompleteness->execute($listing);
        $recalculateTrustScore->execute($listing);

        return $this->success(null, 'response.truck_listing.maintenance_record_removed');
    }
}
