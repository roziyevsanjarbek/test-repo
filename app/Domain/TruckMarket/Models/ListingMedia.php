<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\Attachments\Models\Attachment;
use App\Domain\TruckMarket\Enums\MediaCategory;
use App\Domain\TruckMarket\Enums\MediaType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class ListingMedia extends Model
{
    protected $table = 'truck_listing_media';

    protected $fillable = ['truck_listing_id', 'media_type', 'category', 'sort_order'];

    protected function casts(): array
    {
        return [
            'media_type' => MediaType::class,
            'category' => MediaCategory::class,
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
