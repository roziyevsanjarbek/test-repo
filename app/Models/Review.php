<?php

namespace App\Models;

use App\Domain\Review\Models\ReviewReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Generic peer review/rating — reusable by any feature (TransportOffer, Cargo,
 * TripDeclaration, ...) and any actor type (driver, carrier,
 * admin). `reviewable` points at the transaction/context being
 * reviewed (e.g. a TransportOfferRequest); it is nullable so a future
 * feature can also support a general profile review with no specific context.
 */
class Review extends Model
{
    protected $fillable = [
        'reviewer_id', 'reviewer_type',
        'reviewee_id', 'reviewee_type',
        'reviewable_id', 'reviewable_type',
        'rating', 'categories', 'comment', 'reply', 'replied_at',
        'is_anonymous', 'is_visible',
    ];

    protected $casts = [
        'rating' => 'integer',
        'categories' => 'array',
        'replied_at' => 'datetime',
        'is_anonymous' => 'boolean',
        'is_visible' => 'boolean',
    ];

    public function reviewer(): MorphTo
    {
        return $this->morphTo();
    }

    public function reviewee(): MorphTo
    {
        return $this->morphTo();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ReviewReport::class);
    }

    /**
     * Reviews that count: public listings and every rating average are built
     * on this scope, so a review hidden by an upheld complaint stops
     * affecting the reviewee's score the moment it is hidden.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    public function hasReply(): bool
    {
        return $this->reply !== null;
    }

    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }
}
