<?php

namespace App\Domain\TruckMarket\Actions;

use App\Domain\TruckMarket\Enums\ListingStatus;
use App\Domain\TruckMarket\Models\TruckListing;

class ArchiveListingAction
{
    public function execute(TruckListing $listing): TruckListing
    {
        $listing->update(['status' => ListingStatus::ARCHIVED]);

        return $listing;
    }
}
