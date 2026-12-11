<?php

namespace App\Domain\Driver\Models;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Driver\Enums\VehicleRentalStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleRental extends Model
{

    protected $table = 'vehicle_rentals';

    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'started_at',
        'ended_at',
        'price',
        'status',
        'notes',
    ];

    protected $casts = [
        'started_at' => 'date',
        'ended_at' => 'date',
        'price' => 'decimal:2',
        'status' => VehicleRentalStatus::class,
    ];

    /**
     * Машина
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Водитель
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(DriverProfile::class, 'driver_id');
    }
}