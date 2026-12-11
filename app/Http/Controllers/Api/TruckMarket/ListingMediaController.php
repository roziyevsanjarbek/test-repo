<?php

namespace App\Http\Controllers\Api\TruckMarket;

use App\Domain\TruckMarket\Actions\RecalculateCompletenessAction;
use App\Domain\TruckMarket\Enums\MediaType;
use App\Http\Controllers\Api\TruckMarket\Concerns\ResolvesTruckMarketSeller;
use App\Http\Controllers\Controller;
use App\Http\Requests\TruckMarket\StoreListingMediaRequest;
use App\Http\Resources\TruckMarket\ListingMediaResource;
use App\Infrastructure\Storage\FileStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ListingMediaController extends Controller
{
    use ResolvesTruckMarketSeller;

    public function index(Request $request, int $truckListingId)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);

        return $this->success(ListingMediaResource::collection($listing->media));
    }

    public function store(StoreListingMediaRequest $request, int $truckListingId, FileStorage $fileStorage, RecalculateCompletenessAction $recalculateCompleteness)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);
        $file = $request->file('file');
        $mediaType = str_starts_with((string) $file->getMimeType(), 'video/') ? MediaType::VIDEO : MediaType::PHOTO;

        $media = DB::transaction(function () use ($listing, $file, $fileStorage, $mediaType, $request) {
            $media = $listing->media()->create([
                'media_type' => $mediaType,
                'category' => $request->validated('category'),
                'sort_order' => $request->validated('sort_order', 0),
            ]);

            $stored = $fileStorage->store($file, 'truck-listings/media', 'public');

            $media->attachment()->create([
                'name' => $stored['name'],
                'path' => $stored['path'],
                'disk' => $stored['disk'],
                'mime_type' => $stored['mime_type'],
                'size' => $stored['size'],
            ]);

            return $media;
        });

        $recalculateCompleteness->execute($listing);

        return $this->success(ListingMediaResource::make($media), 'response.truck_listing.media_added', 201);
    }

    public function destroy(Request $request, int $truckListingId, int $mediaId, FileStorage $fileStorage, RecalculateCompletenessAction $recalculateCompleteness)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);
        $media = $listing->media()->findOrFail($mediaId);

        DB::transaction(function () use ($media, $fileStorage) {
            $attachment = $media->attachment;
            $media->delete();
            if ($attachment) {
                $fileStorage->delete($attachment->path, $attachment->disk);
                $attachment->delete();
            }
        });

        $recalculateCompleteness->execute($listing);

        return $this->success(null, 'response.truck_listing.media_removed');
    }
}
