<?php

namespace App\Domain\Cargo\Models;

use App\Domain\Cargo\Enums\CargoAssignmentStatus;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Models\Vehicle;
use App\Domain\Carrier\Drivers\DriverProfile;
use Database\Factories\CargoAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CargoAssignment extends Model
{
    use HasFactory;

    protected static function newFactory(): CargoAssignmentFactory
    {
        return CargoAssignmentFactory::new();
    }

    protected $fillable = [
        'cargo_trip_job_id',
        'carrier_id',
        'driver_id',
        'vehicle_id',
        'status',
        'assigned_at',
        'accepted_at',
        'started_at',
        'completed_at',
        'cancelled_at',
        'cancel_reason',
        'notes',
    ];

    protected $casts = [
        'status' => CargoAssignmentStatus::class,
        'assigned_at' => 'datetime',
        'accepted_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];



    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(DriverProfile::class, 'driver_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** The CargoTripJob whose accepted Driver application produced this trip. */
    public function tripJob(): BelongsTo
    {
        return $this->belongsTo(CargoTripJob::class, 'cargo_trip_job_id');
    }

    /**
     * Still the "live" assignment for its trip — not superseded by a
     * reassignment and not cancelled/completed.
     */
    public function isActive(): bool
    {
        return in_array($this->status, [
            CargoAssignmentStatus::ASSIGNED,
            CargoAssignmentStatus::ACCEPTED,
            CargoAssignmentStatus::STARTED,
        ], true);
    }

    /**
     * Open for a Carrier to source a Driver for (Employee assignment or a
     * one-trip job posting) — active and nobody's driving it yet.
     */
    public function needsDriver(): bool
    {
        return $this->driver_id === null && $this->isActive();
    }


    /** The two fixed end points of the trip, from its trip job. */
    public function routeFrom(): ?Location
    {
        return $this->tripJob?->fromLocation;
    }

    public function routeTo(): ?Location
    {
        return $this->tripJob?->toLocation;
    }
}
