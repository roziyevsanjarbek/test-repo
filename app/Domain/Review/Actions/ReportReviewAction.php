<?php

namespace App\Domain\Review\Actions;

use App\Domain\Review\Enums\ReviewReportReason;
use App\Domain\Review\Enums\ReviewReportStatus;
use App\Domain\Review\Models\ReviewReport;
use App\Exceptions\ApiException;
use App\Models\Review;
use Illuminate\Database\Eloquent\Model;

/**
 * Filing a complaint that a review is unfair, false or abusive.
 *
 * Only a party to the review may file — the reviewee above all, but the
 * reviewer too (a review posted from a compromised account, say). Filing
 * does NOT hide the review: an accusation is not a verdict, and letting a
 * report silence a review on its own would hand every bad actor a mute
 * button. An admin decides, and that decision is what flips
 * `reviews.is_visible`.
 */
class ReportReviewAction
{
    public function execute(Review $review, Model $reporter, array $data): ReviewReport
    {
        if (! $this->isParty($review, $reporter)) {
            throw new ApiException('response.review.not_a_party', [], 403);
        }

        $alreadyReported = ReviewReport::query()
            ->where('review_id', $review->getKey())
            ->where('reporter_type', $reporter->getMorphClass())
            ->where('reporter_id', $reporter->getKey())
            ->exists();

        if ($alreadyReported) {
            throw new ApiException('response.review.already_reported', [], 422);
        }

        return ReviewReport::query()->create([
            'review_id' => $review->getKey(),
            'reporter_type' => $reporter->getMorphClass(),
            'reporter_id' => $reporter->getKey(),
            'reason' => ReviewReportReason::from($data['reason']),
            'details' => $data['details'] ?? null,
            'status' => ReviewReportStatus::PENDING,
        ]);
    }

    private function isParty(Review $review, Model $actor): bool
    {
        $matches = fn (?string $type, $id) => $type === $actor->getMorphClass()
            && (string) $id === (string) $actor->getKey();

        return $matches($review->reviewee_type, $review->reviewee_id)
            || $matches($review->reviewer_type, $review->reviewer_id);
    }
}
