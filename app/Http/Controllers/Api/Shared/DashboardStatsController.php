<?php

namespace App\Http\Controllers\Api\Shared;

use App\Domain\TruckMarket\Models\TruckListing;
use App\Http\Controllers\Controller;
use App\Models\TransportOffer;
use Illuminate\Http\JsonResponse;

/**
 * Public web dashboard — summary counts across both marketplaces
 * (TruckMarket, Transport Offer), for a landing page's hero stats row. No auth, no filters — just the current
 * total per domain, using each domain's own "currently visible to the
 * public" scope.
 */
class DashboardStatsController extends Controller
{
    public function index(): JsonResponse
    {
        return $this->success([
            'truck_listings' => [
                'active' => TruckListing::query()->publiclyVisible()->count(),
            ],
            'transport_offers' => [
                'active' => TransportOffer::query()->active()->count(),
            ],
        ]);
    }
}
