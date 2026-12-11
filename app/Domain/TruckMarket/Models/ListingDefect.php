<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\TruckMarket\Enums\SeverityLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Seller-disclosed defects. In trust-score calculation these earn POSITIVE
 * points for openness — see RecalculateTrustScoreAction.
 */
class ListingDefect extends Model
{
    protected $table = 'truck_listing_defects';

    protected $fillable = ['truck_listing_id', 'component', 'description', 'severity'];

    protected function casts(): array
    {
        return [
            'severity' => SeverityLevel::class,
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
