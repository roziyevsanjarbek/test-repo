<?php

namespace App\Http\Resources\Concerns;

use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared `rating`/`rating_count` fields for any public resource whose model
 * can be a Review `reviewee` — always computed live from the reviews table
 * (never a hand-maintained column), so it can never drift out of sync.
 * `rating` is null (not 0.0) when nobody has reviewed the entity yet.
 */
trait HasRatingSummary
{
    protected function ratingSummary(Model $model): array
    {
        $summary = app(ReviewRepositoryInterface::class)->summaryForReviewee($model);

        return [
            'rating' => $summary['average'],
            'rating_count' => $summary['count'],
        ];
    }
}
