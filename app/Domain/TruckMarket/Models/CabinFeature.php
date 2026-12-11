<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\TruckMarket\Enums\ConditionRating;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CabinFeature extends Model
{
    protected $primaryKey = 'truck_listing_id';

    public $incrementing = false;

    protected $table = 'truck_cabin_features';

    protected $fillable = [
        'truck_listing_id', 'air_conditioner', 'autonomous_heater', 'heater', 'fridge',
        'cruise_control', 'power_windows', 'power_seat', 'multifunction_wheel',
        'multimedia', 'sleeping_berth', 'condition_rating',
    ];

    protected function casts(): array
    {
        return [
            'air_conditioner' => 'boolean',
            'autonomous_heater' => 'boolean',
            'heater' => 'boolean',
            'fridge' => 'boolean',
            'cruise_control' => 'boolean',
            'power_windows' => 'boolean',
            'power_seat' => 'boolean',
            'multifunction_wheel' => 'boolean',
            'multimedia' => 'boolean',
            'sleeping_berth' => 'boolean',
            'condition_rating' => ConditionRating::class,
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
