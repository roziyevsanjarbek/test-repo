<?php

namespace App\Domain\Parking\Models;

use App\Domain\Parking\Enums\ParkingAssessment;
use App\Support\Countries;
use Illuminate\Database\Eloquent\Model;

/**
 * A truck parking area from an outside directory (IRU TRANSPark).
 * Written only by `transpark:sync`; carriers and drivers just read it.
 */
class TruckParking extends Model
{
    public const SOURCE_TRANSPARK = 'transpark';

    protected $fillable = [
        'source',
        'source_id',
        'name',
        'company',
        'country_code',
        'latitude',
        'longitude',
        'address',
        'nearest_town',
        'zip',
        'road',
        'security_level',
        'comfort_level',
        'assessment',
        'services',
        'slots',
        'tariff_hour',
        'tariff_day',
        'currency',
        'phone',
        'email',
        'website',
        'details_synced_at',
        'last_synced_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'security_level' => 'integer',
        'comfort_level' => 'integer',
        'assessment' => ParkingAssessment::class,
        'services' => 'array',
        'slots' => 'integer',
        'details_synced_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    public function getCountryNameAttribute(): ?string
    {
        return Countries::name($this->country_code);
    }

    public function getCountryFlagAttribute(): ?string
    {
        return Countries::flagUrl($this->country_code);
    }
}
