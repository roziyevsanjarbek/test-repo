<?php

namespace App\Domain\TruckMarket\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only — only ever created, never updated (see
 * RecalculateTrustScoreAction). Timestamps are just `computed_at`.
 */
class TrustScoreLog extends Model
{
    protected $table = 'truck_listing_trust_score_logs';

    public $timestamps = false;

    protected $fillable = ['truck_listing_id', 'criterion', 'points', 'computed_at'];

    protected function casts(): array
    {
        return [
            'computed_at' => 'datetime',
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
