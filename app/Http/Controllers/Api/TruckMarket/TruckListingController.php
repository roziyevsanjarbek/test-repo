<?php

namespace App\Http\Controllers\Api\TruckMarket;

use App\Domain\Attachments\Models\Attachment;
use App\Domain\TruckMarket\Actions\ArchiveListingAction;
use App\Domain\TruckMarket\Actions\CreateDraftListingAction;
use App\Domain\TruckMarket\Actions\MarkListingSoldAction;
use App\Domain\TruckMarket\Actions\PublishListingAction;
use App\Domain\TruckMarket\Actions\RecalculateTrustScoreAction;
use App\Domain\TruckMarket\Enums\ListingStatus;
use App\Domain\TruckMarket\Models\TruckListing;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\TruckMarket\Concerns\ResolvesTruckMarketSeller;
use App\Http\Controllers\Controller;
use App\Http\Requests\TruckMarket\StoreTruckListingRequest;
use App\Http\Requests\TruckMarket\UpdateTruckListingRequest;
use App\Http\Resources\TruckMarket\TruckListingResource;
use App\Infrastructure\Storage\FileStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TruckListingController extends Controller
{
    use ResolvesTruckMarketSeller;

    public function index(Request $request)
    {
        $seller = $this->resolveSeller($request);

        $listings = TruckListing::query()->ownedBy($seller)
            ->with(TruckListingResource::listRelations())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest()
            ->orderByDesc('id')
            ->paginate(min(max($request->integer('per_page', 20), 1), 100));

        return $this->responsePagination(
            $listings,
            $listings->getCollection()->map(fn ($listing) => TruckListingResource::make($listing)->asOwner())
        );
    }

    public function store(StoreTruckListingRequest $request, CreateDraftListingAction $createDraftListing)
    {
        $seller = $this->resolveSeller($request);

        $listing = $createDraftListing->execute($seller, $request->validated());

        return $this->success(TruckListingResource::make($listing)->asOwner(), 'response.truck_listing.created', 201);
    }

    public function show(Request $request, int $id)
    {
        $listing = $this->findOwnedListing($request, $id)->load(TruckListingResource::detailRelations());

        return $this->success(TruckListingResource::make($listing)->asOwner());
    }

    public function update(UpdateTruckListingRequest $request, int $id, RecalculateTrustScoreAction $recalculateTrustScore)
    {
        $listing = $this->findOwnedListing($request, $id);

        $listing->fill($request->validated());
        // A verified VIN is only verified for the VIN that was checked.
        if ($listing->isDirty('vin')) {
            $listing->vin_verified = false;
        }
        $listing->save();
        $recalculateTrustScore->execute($listing);

        return $this->success(
            TruckListingResource::make($listing->fresh()->load(TruckListingResource::detailRelations()))->asOwner(),
            'response.truck_listing.updated'
        );
    }

    public function destroy(Request $request, int $id, FileStorage $fileStorage)
    {
        $listing = $this->findOwnedListing($request, $id);

        // Media/document rows cascade in the DB, but their polymorphic
        // attachments (and the files behind them) would be left orphaned.
        $attachments = $listing->media()->with('attachment')->get()->pluck('attachment')
            ->merge($listing->documents()->with('attachment')->get()->pluck('attachment'))
            ->filter();

        DB::transaction(function () use ($listing, $attachments) {
            Attachment::query()->whereKey($attachments->pluck('id'))->delete();
            $listing->delete();
        });

        $attachments->each(fn ($attachment) => $fileStorage->delete($attachment->path, $attachment->disk));

        return $this->success(null, 'response.truck_listing.deleted');
    }

    public function publish(Request $request, int $id, PublishListingAction $publishListing)
    {
        $listing = $this->findOwnedListing($request, $id);

        // Only an admin can take a listing out of moderation (approve/reject).
        if ($listing->status === ListingStatus::IN_MODERATION) {
            throw new ApiException('response.truck_listing.in_moderation', [], 422);
        }

        return $this->success(TruckListingResource::make($publishListing->execute($listing))->asOwner(), 'response.truck_listing.published');
    }

    public function markSold(Request $request, int $id, MarkListingSoldAction $markListingSold)
    {
        $listing = $this->findOwnedListing($request, $id);

        return $this->success(TruckListingResource::make($markListingSold->execute($listing))->asOwner(), 'response.truck_listing.sold');
    }

    public function archive(Request $request, int $id, ArchiveListingAction $archiveListing)
    {
        $listing = $this->findOwnedListing($request, $id);

        return $this->success(TruckListingResource::make($archiveListing->execute($listing))->asOwner(), 'response.truck_listing.archived');
    }
}
