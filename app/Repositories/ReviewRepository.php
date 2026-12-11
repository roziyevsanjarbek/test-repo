<?php

namespace App\Repositories;

use App\Domain\Cargo\Models\CargoAssignment;
use App\Domain\Review\Models\ReviewReport;
use App\Models\Review;
use App\Models\TransportOfferRequest;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ReviewRepository implements ReviewRepositoryInterface
{
    public function create(array $data): Review
    {
        return Review::query()->create($data);
    }

    public function hasReviewed(Model $reviewable, Model $reviewer): bool
    {
        return Review::query()
            ->where('reviewable_type', $reviewable->getMorphClass())
            ->where('reviewable_id', $reviewable->getKey())
            ->where('reviewer_type', $reviewer->getMorphClass())
            ->where('reviewer_id', $reviewer->getKey())
            ->exists();
    }

    public function paginateForReviewee(Model $reviewee, int $perPage): LengthAwarePaginator
    {
        return Review::query()
            ->visible()
            ->where('reviewee_type', $reviewee->getMorphClass())
            ->where('reviewee_id', $reviewee->getKey())
            ->with(['reviewer'])
            ->latest()
            ->paginate($perPage);
    }

    public function paginateForReviewable(Model $reviewable, int $perPage): LengthAwarePaginator
    {
        return Review::query()
            ->visible()
            ->where('reviewable_type', $reviewable->getMorphClass())
            ->where('reviewable_id', $reviewable->getKey())
            ->with(['reviewer', 'reviewee'])
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Reads the cached `rating_avg`/`rating_count` columns when the reviewee
     * carries them (drivers, carriers — kept current by
     * ReviewObserver), and only falls back to an AVG() for models that do
     * not, so a listing of 20 drivers costs zero extra queries instead of 20.
     */
    public function summaryForReviewee(Model $reviewee): array
    {
        if ($reviewee->getAttribute('rating_count') !== null) {
            $average = $reviewee->getAttribute('rating_avg');

            return [
                'average' => $average !== null ? round((float) $average, 2) : null,
                'count' => (int) $reviewee->getAttribute('rating_count'),
            ];
        }

        return $this->computeSummaryForReviewee($reviewee);
    }

    /**
     * The live AVG() straight off `reviews` — the source of truth the cache
     * is rebuilt from, and the fallback for models without cache columns.
     */
    public function computeSummaryForReviewee(Model $reviewee): array
    {
        $row = Review::query()
            ->visible()
            ->where('reviewee_type', $reviewee->getMorphClass())
            ->where('reviewee_id', $reviewee->getKey())
            ->selectRaw('avg(rating) as average, count(*) as count')
            ->first();

        return [
            'average' => $row?->average !== null ? round((float) $row->average, 2) : null,
            'count' => (int) ($row?->count ?? 0),
        ];
    }

    /**
     * Per-category averages (punctuality, communication, ...) across every
     * visible review of this reviewee. Done in PHP because `categories` is a
     * JSON map whose keys differ per reviewee type — a GROUP BY would need a
     * different JSON path per key and per database engine.
     *
     * @return array<string, float>
     */
    public function categoryAveragesForReviewee(Model $reviewee): array
    {
        $totals = [];

        Review::query()
            ->visible()
            ->where('reviewee_type', $reviewee->getMorphClass())
            ->where('reviewee_id', $reviewee->getKey())
            ->whereNotNull('categories')
            ->pluck('categories')
            ->each(function ($categories) use (&$totals) {
                foreach ((array) $categories as $key => $score) {
                    if (! is_numeric($score)) {
                        continue;
                    }

                    $totals[$key]['sum'] = ($totals[$key]['sum'] ?? 0) + (float) $score;
                    $totals[$key]['count'] = ($totals[$key]['count'] ?? 0) + 1;
                }
            });

        return array_map(
            fn (array $t) => round($t['sum'] / $t['count'], 2),
            array_filter($totals, fn (array $t) => $t['count'] > 0)
        );
    }

    public function paginateForActor(Model $actor, string $direction, array $filters, int $perPage): LengthAwarePaginator
    {
        $side = $direction === 'given' ? 'reviewer' : 'reviewee';

        return Review::query()
            ->where("{$side}_type", $actor->getMorphClass())
            ->where("{$side}_id", $actor->getKey())
            ->when($direction !== 'given', fn ($q) => $q->visible())
            ->when(! empty($filters['rating']), fn ($q) => $q->where('rating', (int) $filters['rating']))
            ->when(isset($filters['replied']) && $direction !== 'given', fn ($q) => $filters['replied']
                ? $q->whereNotNull('reply')
                : $q->whereNull('reply'))
            ->with([
                'reviewer',
                'reviewee',
                // Enough of the deal behind the review to name it ("Toshkent → Samarqand").
                'reviewable' => fn (MorphTo $morph) => $morph->morphWith([
                    CargoAssignment::class => ['tripJob.fromLocation.city', 'tripJob.toLocation.city'],
                    TransportOfferRequest::class => ['transportOffer.fromCity', 'transportOffer.toCity'],
                ]),
            ])
            // The actor's own complaint about each review, if they filed one.
            ->addSelect([
                'my_report_status' => ReviewReport::query()
                    ->select('status')
                    ->whereColumn('review_id', 'reviews.id')
                    ->where('reporter_type', $actor->getMorphClass())
                    ->where('reporter_id', $actor->getKey())
                    ->limit(1),
            ])
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function distributionForReviewee(Model $reviewee): array
    {
        $counts = Review::query()
            ->visible()
            ->where('reviewee_type', $reviewee->getMorphClass())
            ->where('reviewee_id', $reviewee->getKey())
            ->selectRaw('rating, count(*) as c')
            ->groupBy('rating')
            ->pluck('c', 'rating');

        return collect([5, 4, 3, 2, 1])->mapWithKeys(fn (int $r) => [$r => (int) ($counts[$r] ?? 0)])->all();
    }

    public function unansweredCountForReviewee(Model $reviewee): int
    {
        return Review::query()
            ->visible()
            ->where('reviewee_type', $reviewee->getMorphClass())
            ->where('reviewee_id', $reviewee->getKey())
            ->whereNull('reply')
            ->count();
    }

    public function givenCountBy(Model $reviewer): int
    {
        return Review::query()
            ->where('reviewer_type', $reviewer->getMorphClass())
            ->where('reviewer_id', $reviewer->getKey())
            ->count();
    }
}
