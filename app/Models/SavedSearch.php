<?php
// app/Models/SavedSearch.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedSearch extends Model
{
    protected $fillable = [
        'postable_id', 'postable_type', 'search_type',
        'from_city_id', 'to_city_id', 'filters', 'name',
        'is_active', 'notify_push', 'notify_telegram',
        'last_notified_at', 'matches_count',
    ];

    protected $casts = [
        'filters' => 'array',
        'is_active' => 'boolean',
        'notify_push' => 'boolean',
        'notify_telegram' => 'boolean',
        'last_notified_at' => 'datetime',
    ];

    public function postable(): MorphTo
    {
        return $this->morphTo();
    }

    public function fromCity(): BelongsTo { return $this->belongsTo(City::class, 'from_city_id'); }
    public function toCity(): BelongsTo   { return $this->belongsTo(City::class, 'to_city_id'); }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }


    public function scopeForTransportOffer($query)
    {
        return $query->where('search_type', 'transport_offer');
    }


    public function matchesTransportOffer(TransportOffer $offer): bool
    {
        if ($this->search_type !== 'transport_offer') {
            return false;
        }

        if ($this->from_city_id && $this->from_city_id !== $offer->from_city_id) {
            return false;
        }

        if ($this->to_city_id && $this->to_city_id !== $offer->to_city_id) {
            return false;
        }

        return $this->matchesFilters([
            'transport_type_id' => $offer->transport_type_id,
            'price' => $offer->price,
            'weight' => $offer->capacity_weight,
        ]);
    }

    protected function matchesFilters(array $target): bool
    {
        $filters = $this->filters ?? [];

        if (!empty($filters['transport_type_id']) && isset($target['transport_type_id'])) {
            if ($filters['transport_type_id'] !== $target['transport_type_id']) {
                return false;
            }
        }

        if (!empty($filters['min_price']) && isset($target['price']) && $target['price'] < $filters['min_price']) {
            return false;
        }

        if (!empty($filters['max_price']) && isset($target['price']) && $target['price'] > $filters['max_price']) {
            return false;
        }

        if (!empty($filters['min_weight']) && isset($target['weight']) && $target['weight'] < $filters['min_weight']) {
            return false;
        }

        if (!empty($filters['max_weight']) && isset($target['weight']) && $target['weight'] > $filters['max_weight']) {
            return false;
        }

        return true;
    }
}
