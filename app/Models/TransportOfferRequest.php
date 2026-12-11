<?php

namespace App\Models;

use App\Enums\TransportOfferRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class TransportOfferRequest extends Model
{
    protected $fillable = [
        'transport_offer_id', 'requester_id', 'requester_type',
        'cargo_weight', 'cargo_volume', 'message',
        'status', 'responded_at', 'rejection_reason', 'completed_at',
    ];

    protected $casts = [
        'cargo_weight' => 'decimal:2',
        'cargo_volume' => 'decimal:2',
        'status' => TransportOfferRequestStatus::class,
        'responded_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function transportOffer(): BelongsTo
    {
        return $this->belongsTo(TransportOffer::class);
    }

    public function requester(): MorphTo
    {
        return $this->morphTo();
    }

    public function isPending(): bool
    {
        return $this->status === TransportOfferRequestStatus::PENDING;
    }

    public function requestedBy(Model $model): bool
    {
        return $this->requester_type === $model->getMorphClass()
            && (string) $this->requester_id === (string) $model->getKey();
    }
}
