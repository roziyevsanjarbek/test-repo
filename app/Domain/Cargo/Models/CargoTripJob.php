<?php

namespace App\Domain\Cargo\Models;

use App\Domain\Cargo\Enums\CargoTripJobStatus;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Models\Vehicle;
use App\Domain\Job\Models\TransportType;
use App\Models\Currency;
use Database\Factories\CargoTripJobFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * "Work for one trip": a Carrier looking for a Driver for exactly one trip
 * it found outside the platform, without either side entering the
 * Employee/Vacancy relationship. `cargo_name`/`from_location_id`/
 * `to_location_id`/`weight`/`transport_type_id`/`loading_at`/`unloading_at`
 * describe the trip. Accepting an application creates the CargoAssignment
 * (the trip the driver then tracks) immediately.
 */
class CargoTripJob extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): CargoTripJobFactory
    {
        return CargoTripJobFactory::new();
    }

    protected $fillable = [
        'carrier_id',
        'cargo_name',
        'from_location_id',
        'to_location_id',
        'weight',
        'transport_type_id',
        'loading_at',
        'unloading_at',
        'vehicle_id',
        'pay_amount',
        'pay_currency_id',
        'advance_amount',
        'payment_terms',
        'requirements',
        'status',
        'published_at',
        'expires_at',
        'cancelled_at',
        'cancel_reason',
    ];

    protected $casts = [
        'status' => CargoTripJobStatus::class,
        'weight' => 'decimal:2',
        'pay_amount' => 'decimal:2',
        'advance_amount' => 'decimal:2',
        'loading_at' => 'datetime',
        'unloading_at' => 'datetime',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }


    public function fromLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    public function transportType(): BelongsTo
    {
        return $this->belongsTo(TransportType::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function payCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'pay_currency_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(CargoTripApplication::class);
    }

    /**
     * Every CargoAssignment ever produced from this job — normally exactly
     * one, created when the carrier accepts a driver's application.
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(CargoAssignment::class, 'cargo_trip_job_id');
    }



    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Open to new applications right now — published, not cancelled/closed,
     * and (if set) not past its own application deadline.
     */
    public function acceptsApplications(): bool
    {
        return $this->status === CargoTripJobStatus::PUBLISHED && ! $this->isExpired();
    }

    public function scopePublished($query)
    {
        return $query->where('status', CargoTripJobStatus::PUBLISHED->value)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }
}
