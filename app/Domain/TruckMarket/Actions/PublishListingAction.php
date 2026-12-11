<?php

namespace App\Domain\TruckMarket\Actions;

use App\Domain\TruckMarket\Enums\ListingStatus;
use App\Domain\TruckMarket\Models\TruckListing;
use App\Exceptions\ApiException;

class PublishListingAction
{
    public function execute(TruckListing $listing): TruckListing
    {
        if (in_array($listing->status, [ListingStatus::SOLD, ListingStatus::ARCHIVED], true)) {
            throw new ApiException('response.truck_listing.cannot_publish_from_status', ['status' => $listing->status->value], 422);
        }

        $listing->status = ListingStatus::ACTIVE;
        $listing->published_at ??= now();
        $listing->save();

        return $listing;
    }
}
