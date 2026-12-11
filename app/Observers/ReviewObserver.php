<?php

namespace App\Observers;

use App\Models\Review;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps `rating_avg`/`rating_count` on drivers/carriers in step with
 * the `reviews` table.
 *
 * The reviews are the truth, those two
 * columns are a cache nothing hand-writes, and every path that can change a
 * reviewee's score — a new review, an edited rating, a review hidden by an
 * upheld complaint, a deletion, even a review moved to a different reviewee —
 * comes back through here.
 */
class ReviewObserver
{
    public function __construct(
        private readonly ReviewRepositoryInterface $reviews,
    ) {}

    public function saved(Review $review): void
    {
        $this->recalculate($review->reviewee);

        // An edit that moved the review to another reviewee has to fix the
        // score it left behind as well as the one it joined.
        if ($review->wasChanged(['reviewee_type', 'reviewee_id'])) {
            $this->recalculate($this->previousReviewee($review));
        }
    }

    public function deleted(Review $review): void
    {
        $this->recalculate($review->reviewee);
    }

    private function recalculate(?Model $reviewee): void
    {
        if (! $reviewee || ! $this->cachesRating($reviewee)) {
            return;
        }

        $summary = $this->reviews->computeSummaryForReviewee($reviewee);

        // Query-builder update: no model events, no touching `updated_at`,
        // and no risk of recursing back into an observer.
        $reviewee->newQuery()
            ->whereKey($reviewee->getKey())
            ->update([
                'rating_avg' => $summary['average'],
                'rating_count' => $summary['count'],
            ]);
    }

    private function previousReviewee(Review $review): ?Model
    {
        $type = $review->getOriginal('reviewee_type');
        $id = $review->getOriginal('reviewee_id');

        if (! $type || ! $id) {
            return null;
        }

        $class = Model::getActualClassNameForMorph($type);

        return $class::query()->find($id);
    }

    /** @var array<string, bool> table name => has cache columns */
    private static array $cachesRating = [];

    /**
     * Not every reviewee type carries the cache columns (an Admin, say), and
     * such a model reads its rating live instead — see
     * ReviewRepository::summaryForReviewee. Memoised per request: this runs
     * on every review write and `hasColumn` hits information_schema.
     */
    private function cachesRating(Model $reviewee): bool
    {
        $table = $reviewee->getTable();

        return self::$cachesRating[$table] ??= Schema::hasColumn($table, 'rating_count');
    }
}
