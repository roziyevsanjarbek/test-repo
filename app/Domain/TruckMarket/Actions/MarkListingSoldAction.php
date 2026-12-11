<?php

namespace App\Domain\TruckMarket\Actions;

use App\Domain\TruckMarket\Enums\ListingStatus;
use App\Domain\TruckMarket\Models\TruckListing;
use App\Exceptions\ApiException;

class MarkListingSoldAction
{
    public function execute(TruckListing $listing): TruckListing
    {
        if ($listing->status === ListingStatus::ARCHIVED) {
            throw new ApiException('response.truck_listing.cannot_sell_archived', [], 422);
        }

        $listing->update(['status' => ListingStatus::SOLD]);

        return $listing;
    }
}
