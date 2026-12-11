<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\TruckMarket\Enums\ConditionRating;
use App\Domain\TruckMarket\Enums\YesNoUnknown;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AxleDetail extends Model
{
    protected $primaryKey = 'truck_listing_id';

    public $incrementing = false;

    protected $table = 'truck_axle_details';

    protected $fillable = [
        'truck_listing_id', 'axle_type', 'reductor_type', 'ratio',
        'oil_change_date', 'was_repaired', 'condition_rating', 'oil_leak',
    ];

    protected function casts(): array
    {
        return [
            'oil_change_date' => 'date',
            'was_repaired' => YesNoUnknown::class,
            'condition_rating' => ConditionRating::class,
            'oil_leak' => 'boolean',
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
