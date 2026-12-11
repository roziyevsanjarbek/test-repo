<?php

namespace App\Domain\TruckMarket\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceRecord extends Model
{
    protected $table = 'truck_maintenance_records';

    protected $fillable = [
        'truck_listing_id', 'part_name', 'action_taken', 'service_date', 'mileage_at_service',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
        ];
    }

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }
}
