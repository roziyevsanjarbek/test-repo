<?php

namespace App\Models;

use App\Support\Countries;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Checkpoint extends Model
{
    protected $fillable = [
        'name',
        'external_id',
        'latitude',
        'longitude',
        'country_code',
    ];

    protected $casts = [
        'latitude'  => 'float',
        'longitude' => 'float',
    ];

    public function queueRecords(): HasMany
    {
        return $this->hasMany(QueueRecord::class);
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
