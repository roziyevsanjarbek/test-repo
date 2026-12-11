<?php

namespace App\Domain\Driver\Models;

use App\Domain\Driver\Enums\ServiceAction;
use App\Domain\Driver\Enums\ServiceComponent;
use App\Domain\Driver\Enums\TirePlace;
use App\Domain\Driver\Enums\TireSide;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line of a service record: a repaired unit ("brakes — replaced — front
 * pads") or a wheel that got a tire ("axle 2, left, outer — Michelin 315/80").
 */
class VehicleServiceItem extends Model
{
    protected $fillable = [
        'vehicle_service_record_id',
        'component',
        'action',
        'part_name',
        'cost',
        'axle',
        'side',
        'place',
        'tire_brand',
        'tire_size',
        'is_new',
        'quantity',
    ];

    protected $casts = [
        'component' => ServiceComponent::class,
        'action' => ServiceAction::class,
        'cost' => 'decimal:2',
        'axle' => 'integer',
        'side' => TireSide::class,
        'place' => TirePlace::class,
        'is_new' => 'boolean',
        'quantity' => 'integer',
    ];

    public function record(): BelongsTo
    {
        return $this->belongsTo(VehicleServiceRecord::class, 'vehicle_service_record_id');
    }
}
