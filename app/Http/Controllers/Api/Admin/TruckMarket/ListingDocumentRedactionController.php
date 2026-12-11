<?php

namespace App\Http\Controllers\Api\Admin\TruckMarket;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\TruckMarket\Models\ListingDocument;
use App\Http\Controllers\Controller;
use App\Http\Resources\TruckMarket\ListingDocumentResource;
use App\Infrastructure\Storage\FileStorage;
use Illuminate\Http\Request;

/**
 * Attaches the redacted (passport/INN/address blurred) derivative an admin
 * produced for an already-uploaded document. Redaction itself is a manual/
 * external step, not automated here — see docs/architecture/
 * truck-marketplace.md §2.4.
 */
class ListingDocumentRedactionController extends Controller
{
    public function store(Request $request, int $documentId, FileStorage $fileStorage)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:20480'],
        ]);

        $document = ListingDocument::findOrFail($documentId);

        $stored = $fileStorage->store($request->file('file'), 'truck-listings/documents/redacted', 'public');

        $document->update([
            'file_url_redacted' => $fileStorage->url($stored['path'], $stored['disk']),
            'is_redacted' => true,
        ]);
        AuditLog::ifCarrierAdmin('truck_listing.document_redacted', $document);

        return $this->success(ListingDocumentResource::make($document)->asOwner(), 'response.truck_listing.document_redacted');
    }
}
