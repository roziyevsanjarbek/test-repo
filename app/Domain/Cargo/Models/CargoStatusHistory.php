<?php

namespace App\Domain\Cargo\Models;

use App\Domain\Cargo\Enums\CargoOperationalStatus;
use App\Domain\Carrier\Drivers\DriverProfile;
use Database\Factories\CargoStatusHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One step of a trip's operational timeline, in the cargo_status_logs
 * table. Keyed by `cargo_assignment_id` — the trip — and written by the
 * actor (`actor_type`/`actor_id`) who reported it. Rows are never edited.
 */
class CargoStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'cargo_status_logs';

    protected static function newFactory(): CargoStatusHistoryFactory
    {
        return CargoStatusHistoryFactory::new();
    }

    protected $fillable = [
        'cargo_assignment_id',
        'driver_id',
        'status',
        'actor_type',
        'actor_id',
        'occurred_at',
        'latitude',
        'longitude',
        'comment',
        'metadata',
    ];

    protected $casts = [
        'status' => CargoOperationalStatus::class,
        'occurred_at' => 'datetime',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'metadata' => 'array',
    ];


    public function assignment(): BelongsTo
    {
        return $this->belongsTo(CargoAssignment::class, 'cargo_assignment_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(DriverProfile::class, 'driver_id');
    }

    public function actor(): MorphTo
    {
        return $this->morphTo();
    }

    /** Files the Driver uploaded together with this step. */

    /**
     * One assignment's steps, oldest first, with their uploaded files — the
     * timeline every tracking screen (Driver, Carrier, Client) renders.
     *
     * @return Collection<int, self>
     */
    public static function timelineFor(int $assignmentId): Collection
    {
        return static::query()
            ->where('cargo_assignment_id', $assignmentId)
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();
    }
}
