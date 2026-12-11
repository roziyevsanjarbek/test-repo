<?php

namespace App\Domain\Cargo\Models;

use App\Domain\Cargo\Enums\CargoTripApplicationStatus;
use App\Domain\Carrier\Drivers\DriverProfile;
use Database\Factories\CargoTripApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Driver's application to a Carrier's CargoTripJob.
 */
class CargoTripApplication extends Model
{
    use HasFactory;

    protected static function newFactory(): CargoTripApplicationFactory
    {
        return CargoTripApplicationFactory::new();
    }

    protected $fillable = [
        'cargo_trip_job_id',
        'driver_id',
        'status',
        'message',
        'rejection_reason',
        'responded_at',
    ];

    protected $casts = [
        'status' => CargoTripApplicationStatus::class,
        'responded_at' => 'datetime',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(CargoTripJob::class, 'cargo_trip_job_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(DriverProfile::class, 'driver_id');
    }

    public function isPending(): bool
    {
        return $this->status === CargoTripApplicationStatus::PENDING;
    }
}
