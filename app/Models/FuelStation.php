<?php

namespace App\Models;

use App\Support\Countries;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuelStation extends Model
{
    protected $fillable = [
        'source',
        'source_id',
        'name',
        'brand',
        'country_code',
        'latitude',
        'longitude',
        'address',
        'last_synced_at',
    ];

    protected $casts = [
        'latitude'       => 'float',
        'longitude'      => 'float',
        'last_synced_at' => 'datetime',
    ];

    public function fuelTypes(): HasMany
    {
        return $this->hasMany(FuelStationFuelType::class);
    }

    public function getCountryNameAttribute(): ?string
    {
        return Countries::name($this->country_code);
    }

    public function getCountryFlagAttribute(): ?string
    {
        return Countries::flagUrl($this->country_code);
    }
}
