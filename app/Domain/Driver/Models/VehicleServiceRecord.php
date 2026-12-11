<?php

namespace App\Domain\Driver\Models;

use App\Domain\Attachments\Models\Attachment;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Enums\ServiceType;
use App\Models\Currency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * One job in a vehicle's service log: oil change, tire change, repair,
 * inspection or anything else. A repair without `completed_at` means the
 * vehicle is still in the workshop.
 */
class VehicleServiceRecord extends Model
{
    protected $fillable = [
        'vehicle_id',
        'carrier_id',
        'type',
        'performed_at',
        'completed_at',
        'mileage_km',
        'service_place',
        'cost',
        'currency_id',
        'next_due_km',
        'next_due_date',
        'details',
        'notes',
    ];

    protected $casts = [
        'type' => ServiceType::class,
        'performed_at' => 'date',
        'completed_at' => 'date',
        'mileage_km' => 'integer',
        'cost' => 'decimal:2',
        'next_due_km' => 'integer',
        'next_due_date' => 'date',
        'details' => 'array',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /** Units repaired or wheels re-tired, in the order they were entered. */
    public function items(): HasMany
    {
        return $this->hasMany(VehicleServiceItem::class)->orderBy('id');
    }

    /** Receipts and photos. */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /** Repairs the vehicle hasn't come out of yet. */
    public function scopeOpenRepairs(Builder $query): Builder
    {
        return $query->where('type', ServiceType::REPAIR)->whereNull('completed_at');
    }

    public function isOpenRepair(): bool
    {
        return $this->type === ServiceType::REPAIR && $this->completed_at === null;
    }
}
