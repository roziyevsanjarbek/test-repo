<?php

namespace App\Http\Controllers\Api\Admin\TruckMarket;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\TruckMarket\Actions\PublishListingAction;
use App\Domain\TruckMarket\Enums\ListingStatus;
use App\Domain\TruckMarket\Models\TruckListing;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\TruckMarket\TruckListingResource;
use Illuminate\Http\Request;

/**
 * Admin never sells (docs/architecture/truck-marketplace.md §0.2) — this
 * controller only moderates listings submitted for review.
 */
class AdminTruckListingController extends Controller
{
    public function index(Request $request)
    {
        $listings = TruckListing::query()
            ->with(TruckListingResource::listRelations())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return $this->responsePagination(
            $listings,
            $listings->getCollection()->map(fn ($listing) => TruckListingResource::make($listing)->asOwner())
        );
    }

    public function show(int $id)
    {
        // Everything the moderator has to check: photos, original documents, the technical blocks.
        $listing = TruckListing::with(TruckListingResource::detailRelations())->findOrFail($id);

        return $this->success(TruckListingResource::make($listing)->asOwner());
    }

    public function approve(int $id, PublishListingAction $publishListing)
    {
        $listing = $publishListing->execute(TruckListing::findOrFail($id));
        AuditLog::ifCarrierAdmin('truck_listing.approved', $listing);

        return $this->success(TruckListingResource::make($listing)->asOwner(), 'response.truck_listing.approved');
    }

    public function reject(Request $request, int $id)
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $listing = TruckListing::findOrFail($id);

        if ($listing->status !== ListingStatus::IN_MODERATION) {
            throw new ApiException('response.truck_listing.not_in_moderation', [], 422);
        }

        $listing->update([
            'status' => ListingStatus::DRAFT,
            'rejection_reason' => $request->input('reason'),
        ]);
        AuditLog::ifCarrierAdmin('truck_listing.rejected', $listing, ['reason' => $request->input('reason')]);

        return $this->success(TruckListingResource::make($listing)->asOwner(), 'response.truck_listing.rejected');
    }
}
