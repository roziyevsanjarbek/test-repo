<?php

namespace App\Repositories\Contracts;

use App\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

interface ReviewRepositoryInterface
{
    public function create(array $data): Review;

    public function hasReviewed(Model $reviewable, Model $reviewer): bool;

    public function paginateForReviewee(Model $reviewee, int $perPage): LengthAwarePaginator;

    public function paginateForReviewable(Model $reviewable, int $perPage): LengthAwarePaginator;

    /**
     * Cached where available, computed otherwise.
     *
     * @return array{average: float|null, count: int}
     */
    public function summaryForReviewee(Model $reviewee): array;

    /**
     * Always straight off `reviews` — what the cache is rebuilt from.
     *
     * @return array{average: float|null, count: int}
     */
    public function computeSummaryForReviewee(Model $reviewee): array;

    /**
     * @return array<string, float> category key => average score
     */
    public function categoryAveragesForReviewee(Model $reviewee): array;

    /**
     * The actor's own reviews: `received` (about them, visible only) or
     * `given` (written by them, hidden ones included so they can see an
     * admin took one down). Filters: rating (1-5), replied (bool, received).
     */
    public function paginateForActor(Model $actor, string $direction, array $filters, int $perPage): LengthAwarePaginator;

    /**
     * Rating distribution (1..5 => count) of the visible reviews about this reviewee.
     *
     * @return array<int, int>
     */
    public function distributionForReviewee(Model $reviewee): array;

    public function unansweredCountForReviewee(Model $reviewee): int;

    public function givenCountBy(Model $reviewer): int;
}
