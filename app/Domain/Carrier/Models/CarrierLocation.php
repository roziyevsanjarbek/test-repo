<?php

namespace App\Domain\Carrier\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarrierLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'carrier_id',
        'name',
        'address_line1',
        'city',
        'region',
        'phone',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    public function carrier()
    {
        return $this->belongsTo(Carrier::class);
    }

    public function contacts()
    {
        return $this->hasMany(CarrierContact::class);
    }
}