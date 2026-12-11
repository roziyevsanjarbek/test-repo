<?php

namespace App\Http\Controllers\Api\TruckMarket\Concerns;

use App\Domain\TruckMarket\Models\TruckListing;
use App\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Shared across every seller-facing TruckMarket controller because the same
 * route/controller set serves two different guards (driver/carrier)
 * — see docs/architecture/truck-marketplace.md §3. This is
 *  a plain resource-resolution boilerplate, not the enum-branching "one
 * controller per type" antipattern rejected in §6.4.
 */
trait ResolvesTruckMarketSeller
{
    /**
     * @throws ApiException
     */
    protected function resolveSeller(Request $request): Model
    {
        foreach (['driver', 'carrier'] as $guard) {
            if ($user = $request->user($guard)) {
                return $user;
            }
        }

        throw new ApiException('response.truck_listing.unauthenticated', [], 401);
    }

    /**
     * @throws ApiException
     */
    protected function findOwnedListing(Request $request, int $truckListingId): TruckListing
    {
        $listing = TruckListing::findOrFail($truckListingId);

        if (! $listing->isOwnedBy($this->resolveSeller($request))) {
            throw new ApiException('response.truck_listing.not_owner', [], 403);
        }

        return $listing;
    }
}
