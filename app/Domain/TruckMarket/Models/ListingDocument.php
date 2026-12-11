<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\Attachments\Models\Attachment;
use App\Domain\TruckMarket\Enums\DocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * `attachment` is the ORIGINAL, unredacted file — never expose it to a buyer.
 * Buyer-facing serialization must only ever read `file_url_redacted` and
 * check `is_redacted === true`.
 */
class ListingDocument extends Model
{
    protected $table = 'truck_listing_documents';

    protected $fillable = ['truck_listing_id', 'doc_type', 'file_url_redacted', 'is_redacted'];

    protected function casts(): array
    {
        return [
            'doc_type' => DocumentType::class,
            'is_redacted' => 'boolean',
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }

    public function attachment(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'attachable');
    }
}
