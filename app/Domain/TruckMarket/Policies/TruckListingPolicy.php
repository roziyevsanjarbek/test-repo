<?php

namespace App\Domain\TruckMarket\Policies;

use App\Domain\TruckMarket\Models\TruckListing;
use Illuminate\Database\Eloquent\Model;

/**
 * Not wired into Laravel's Gate — called directly from controllers, since the seller
 * can be either of two differently guarded models (Driver/Carrier),
 * not a single `Authenticatable` "User".
 */
class TruckListingPolicy
{
    public function view(Model $actor, TruckListing $listing): bool
    {
        return $listing->isOwnedBy($actor) || $listing->status->isPubliclyVisible();
    }

    public function update(Model $actor, TruckListing $listing): bool
    {
        return $listing->isOwnedBy($actor);
    }

    public function delete(Model $actor, TruckListing $listing): bool
    {
        return $listing->isOwnedBy($actor);
    }
}
