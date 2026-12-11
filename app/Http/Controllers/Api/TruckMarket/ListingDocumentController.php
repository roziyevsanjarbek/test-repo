<?php

namespace App\Http\Controllers\Api\TruckMarket;

use App\Domain\TruckMarket\Actions\RecalculateCompletenessAction;
use App\Http\Controllers\Api\TruckMarket\Concerns\ResolvesTruckMarketSeller;
use App\Http\Controllers\Controller;
use App\Http\Requests\TruckMarket\StoreListingDocumentRequest;
use App\Http\Resources\TruckMarket\ListingDocumentResource;
use App\Infrastructure\Storage\FileStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Only ever uploads the ORIGINAL file (is_redacted stays false, no
 * file_url_redacted) — the redacted derivative is produced separately by an
 * admin, see Api\Admin\TruckMarket\ListingDocumentRedactionController. See
 * docs/architecture/truck-marketplace.md §2.4.
 */
class ListingDocumentController extends Controller
{
    use ResolvesTruckMarketSeller;

    public function index(Request $request, int $truckListingId)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);

        return $this->success(ListingDocumentResource::collection($listing->documents)->map(fn ($r) => $r->asOwner()));
    }

    public function store(StoreListingDocumentRequest $request, int $truckListingId, FileStorage $fileStorage, RecalculateCompletenessAction $recalculateCompleteness)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);
        $file = $request->file('file');

        $document = DB::transaction(function () use ($listing, $file, $fileStorage, $request) {
            $document = $listing->documents()->create([
                'doc_type' => $request->validated('doc_type'),
            ]);

            $stored = $fileStorage->store($file, 'truck-listings/documents', 'local');

            $document->attachment()->create([
                'name' => $stored['name'],
                'path' => $stored['path'],
                'disk' => $stored['disk'],
                'mime_type' => $stored['mime_type'],
                'size' => $stored['size'],
            ]);

            return $document;
        });

        $recalculateCompleteness->execute($listing);

        return $this->success(ListingDocumentResource::make($document)->asOwner(), 'response.truck_listing.document_added', 201);
    }

    public function destroy(Request $request, int $truckListingId, int $documentId, FileStorage $fileStorage, RecalculateCompletenessAction $recalculateCompleteness)
    {
        $listing = $this->findOwnedListing($request, $truckListingId);
        $document = $listing->documents()->findOrFail($documentId);

        DB::transaction(function () use ($document, $fileStorage) {
            $attachment = $document->attachment;
            $document->delete();
            if ($attachment) {
                $fileStorage->delete($attachment->path, $attachment->disk);
                $attachment->delete();
            }
        });

        $recalculateCompleteness->execute($listing);

        return $this->success(null, 'response.truck_listing.document_removed');
    }
}
