<?php

namespace App\Domain\Review\Models;

use App\Domain\Review\Enums\ReviewReportReason;
use App\Domain\Review\Enums\ReviewReportStatus;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A complaint that a review is unfair, false or abusive. Upholding one hides
 * the review (`reviews.is_visible = false`), which also removes it from the
 * reviewee's rating average — see ReviewObserver.
 */
class ReviewReport extends Model
{
    protected $fillable = [
        'review_id',
        'reporter_type',
        'reporter_id',
        'reason',
        'details',
        'status',
        'resolved_by',
        'resolved_by_type',
        'resolved_at',
        'resolution_note',
    ];

    protected $casts = [
        'reason' => ReviewReportReason::class,
        'status' => ReviewReportStatus::class,
        'resolved_at' => 'datetime',
    ];

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    public function reporter(): MorphTo
    {
        return $this->morphTo();
    }

    /** The admin who decided: an IziDriver admin, or one of IziCarrier's own. */
    public function resolver(): MorphTo
    {
        return $this->morphTo('resolver', 'resolved_by_type', 'resolved_by');
    }

    /** NULL type = an IziDriver admin (rows from before IziCarrier had admins of its own). */
    protected function getResolvedByTypeAttribute(?string $value): ?string
    {
        return $value ?? ($this->attributes['resolved_by'] ?? null ? 'admin' : null);
    }

    /**
     * The type column for a decision: only IziCarrier's admins are written
     * down, so an IziDriver admin's row looks as it always did.
     *
     * @return array{resolved_by_type?: string}
     */
    public static function resolverType(Model $admin): array
    {
        return $admin->getMorphClass() !== 'admin' ? ['resolved_by_type' => $admin->getMorphClass()] : [];
    }

    /** Complaints about a review a carrier wrote or received — what IziCarrier's admins moderate. */
    public function scopeAboutCarriers(Builder $query): Builder
    {
        return $query->whereHas('review', fn ($review) => $review
            ->where('reviewer_type', 'carrier')
            ->orWhere('reviewee_type', 'carrier'));
    }
}
