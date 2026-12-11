<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\TruckMarket\Enums\FuelType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelSystem extends Model
{
    protected $primaryKey = 'truck_listing_id';

    public $incrementing = false;

    protected $table = 'truck_fuel_systems';

    protected $fillable = [
        'truck_listing_id', 'fuel_type', 'tank_capacity_l', 'adblue_present',
        'adblue_system_original', 'dpf_original', 'dpf_serviced_or_replaced',
    ];

    protected function casts(): array
    {
        return [
            'fuel_type' => FuelType::class,
            'adblue_present' => 'boolean',
            'adblue_system_original' => 'boolean',
            'dpf_original' => 'boolean',
            'dpf_serviced_or_replaced' => 'boolean',
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
