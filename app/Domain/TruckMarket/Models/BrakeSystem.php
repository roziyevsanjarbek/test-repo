<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\TruckMarket\Enums\ConditionRating;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrakeSystem extends Model
{
    protected $primaryKey = 'truck_listing_id';

    public $incrementing = false;

    protected $table = 'truck_brake_systems';

    protected $fillable = [
        'truck_listing_id', 'has_abs', 'has_ebs', 'compressor_status', 'air_system_status',
        'air_leak', 'pads_status', 'discs_or_drums_status', 'overall_condition',
    ];

    protected function casts(): array
    {
        return [
            'has_abs' => 'boolean',
            'has_ebs' => 'boolean',
            'compressor_status' => ConditionRating::class,
            'air_system_status' => ConditionRating::class,
            'air_leak' => 'boolean',
            'pads_status' => ConditionRating::class,
            'discs_or_drums_status' => ConditionRating::class,
            'overall_condition' => ConditionRating::class,
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
