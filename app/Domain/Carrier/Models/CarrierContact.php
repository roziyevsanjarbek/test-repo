<?php

namespace App\Domain\Carrier\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarrierContact extends Model
{
    use HasFactory;

    protected $fillable = [
        'carrier_location_id',
        'first_name',
        'last_name',
        'title',
        'phone',
        'email',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    public function location()
    {
        return $this->belongsTo(CarrierLocation::class, 'carrier_location_id');
    }
}