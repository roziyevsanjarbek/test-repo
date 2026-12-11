<?php

namespace App\Domain\Review\Actions;

use App\Exceptions\ApiException;
use App\Models\Review;
use Illuminate\Database\Eloquent\Model;

/**
 * The reviewed party's right of response. Only the reviewee may answer, and
 * only once: a review is a statement and its reply is the other side of it,
 * not a thread. Editing your own reply is allowed — changing your mind about
 * how you answered is not the same as arguing twice.
 */
class ReplyToReviewAction
{
    public function execute(Review $review, Model $responder, string $reply): Review
    {
        $isReviewee = $review->reviewee_type === $responder->getMorphClass()
            && (string) $review->reviewee_id === (string) $responder->getKey();

        if (! $isReviewee) {
            throw new ApiException('response.review.only_reviewee_can_reply', [], 403);
        }

        $review->forceFill([
            'reply' => $reply,
            'replied_at' => now(),
        ])->save();

        return $review->refresh();
    }
}
