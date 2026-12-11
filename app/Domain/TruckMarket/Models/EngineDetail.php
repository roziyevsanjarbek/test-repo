<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\TruckMarket\Enums\ConditionRating;
use App\Domain\TruckMarket\Enums\FuelType;
use App\Domain\TruckMarket\Enums\YesNoUnknown;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EngineDetail extends Model
{
    protected $primaryKey = 'truck_listing_id';

    public $incrementing = false;

    protected $table = 'truck_engine_details';

    protected $fillable = [
        'truck_listing_id', 'volume_l', 'engine_code', 'horsepower', 'fuel_type',
        'euro_standard', 'engine_mileage_km', 'capital_repair_done', 'capital_repair_km',
        'capital_repair_date', 'turbo_status', 'oil_consumption_note', 'oil_change_mileage',
        'oil_change_date', 'condition_rating', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'fuel_type' => FuelType::class,
            'capital_repair_done' => YesNoUnknown::class,
            'capital_repair_date' => 'date',
            'turbo_status' => ConditionRating::class,
            'oil_change_date' => 'date',
            'condition_rating' => ConditionRating::class,
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
