<?php

namespace App\Actions;

use App\Domain\Review\Enums\ReviewCategory;
use App\Exceptions\ApiException;
use App\Models\Review;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Generic review-creation guard, reusable by any feature: prevents self-review
 * and duplicate review of the same reviewable context. Feature-specific rules
 * (who counts as the "other party", whether the underlying transaction is in
 * a reviewable state) belong to the calling feature, not here.
 */
class CreateReviewAction
{
    public function __construct(
        protected ReviewRepositoryInterface $reviews,
    ) {
    }

    public function execute(Model $reviewer, Model $reviewee, array $data, ?Model $reviewable = null): Review
    {
        if ($reviewer->getMorphClass() === $reviewee->getMorphClass()
            && (string) $reviewer->getKey() === (string) $reviewee->getKey()) {
            throw new ApiException('response.review.self_review', [], 422);
        }

        if ($reviewable && $this->reviews->hasReviewed($reviewable, $reviewer)) {
            throw new ApiException('response.review.already_reviewed', [], 422);
        }

        return $this->reviews->create([
            'reviewer_id' => $reviewer->getKey(),
            'reviewer_type' => $reviewer->getMorphClass(),
            'reviewee_id' => $reviewee->getKey(),
            'reviewee_type' => $reviewee->getMorphClass(),
            'reviewable_id' => $reviewable?->getKey(),
            'reviewable_type' => $reviewable?->getMorphClass(),
            'rating' => $data['rating'],
            'categories' => $this->applicableCategories($reviewee, $data['categories'] ?? null),
            'comment' => $data['comment'] ?? null,
            'is_anonymous' => (bool) ($data['is_anonymous'] ?? false),
        ]);
    }

    /**
     * Keeps only the per-aspect scores that mean something for this reviewee
     * — you cannot rate a Carrier on cargo condition. Dropped rather than
     * rejected: the request was valid, these keys simply do not apply here,
     * and a caller reusing one payload across reviewee types should not fail.
     *
     * @return array<string, int>|null
     */
    private function applicableCategories(Model $reviewee, ?array $categories): ?array
    {
        if (empty($categories)) {
            return null;
        }

        $allowed = ReviewCategory::valuesForRevieweeType($reviewee->getMorphClass());

        $kept = array_map(
            'intval',
            array_intersect_key($categories, array_flip($allowed))
        );

        return $kept ?: null;
    }
}
