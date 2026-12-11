<?php

namespace App\Domain\TruckMarket\Models;

use App\Domain\TruckMarket\Enums\TirePosition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tire extends Model
{
    protected $table = 'truck_tires';

    protected $fillable = [
        'truck_listing_id', 'position', 'brand', 'size', 'tread_percent', 'is_new', 'quantity',
    ];

    protected function casts(): array
    {
        return [
            'position' => TirePosition::class,
            'is_new' => 'boolean',
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
