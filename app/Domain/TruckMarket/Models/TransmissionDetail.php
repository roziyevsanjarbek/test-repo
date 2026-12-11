<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\TruckMarket\Enums\ConditionRating;
use App\Domain\TruckMarket\Enums\TransmissionType;
use App\Domain\TruckMarket\Enums\YesNoUnknown;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransmissionDetail extends Model
{
    protected $primaryKey = 'truck_listing_id';

    public $incrementing = false;

    protected $table = 'truck_transmission_details';

    protected $fillable = [
        'truck_listing_id', 'transmission_type', 'gear_count', 'model',
        'was_repaired', 'clutch_replaced', 'clutch_replaced_date', 'condition_rating',
    ];

    protected function casts(): array
    {
        return [
            'transmission_type' => TransmissionType::class,
            'was_repaired' => YesNoUnknown::class,
            'clutch_replaced' => YesNoUnknown::class,
            'clutch_replaced_date' => 'date',
            'condition_rating' => ConditionRating::class,
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
