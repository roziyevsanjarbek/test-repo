<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportOffer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'postable_id', 'postable_type',
        'from_country_id', 'from_state_id', 'from_city_id',
        'to_country_id', 'to_state_id', 'to_city_id',
        'capacity_weight', 'capacity_volume', 'transport_type_id',
        'available_date', 'has_partial_cargo', 'additional_info',
        'price', 'currency_id', 'advance_amount', 'payment_type',
        'status',
    ];

    protected $casts = [
        'available_date' => 'date',
        'has_partial_cargo' => 'boolean',
        'capacity_weight' => 'decimal:2',
        'capacity_volume' => 'decimal:2',
        'price' => 'decimal:2',
        'advance_amount' => 'decimal:2',
    ];

    // Egasi — Driver
    public function postable(): MorphTo
    {
        return $this->morphTo();
    }

    public function fromCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'from_country_id');
    }

    public function fromState(): BelongsTo
    {
        return $this->belongsTo(State::class, 'from_state_id');
    }

    public function fromCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'from_city_id');
    }

    public function toCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'to_country_id');
    }

    public function toState(): BelongsTo
    {
        return $this->belongsTo(State::class, 'to_state_id');
    }

    public function toCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'to_city_id');
    }

    public function transportType(): BelongsTo
    {
        return $this->belongsTo(TransportType::class);
    }

    public function transportOffers(): MorphMany
    {
        return $this->morphMany(TransportOffer::class, 'postable');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(TransportOfferRequest::class);
    }

    public function isOwnedBy(Model $owner): bool
    {
        return $this->postable_type === $owner->getMorphClass()
            && (string) $this->postable_id === (string) $owner->getKey();
    }

    // Scope'lar
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeAvailableFrom($query, $date)
    {
        return $query->where('available_date', '>=', $date);
    }

    public function scopeRoute($query, int $fromCityId, int $toCityId)
    {
        return $query->where('from_city_id', $fromCityId)
            ->where('to_city_id', $toCityId);
    }
}
