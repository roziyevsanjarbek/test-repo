<?php

namespace App\Http\Controllers\Api\Review;

use App\Domain\Review\Actions\ReplyToReviewAction;
use App\Domain\Review\Actions\ReportReviewAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Review\ReplyToReviewRequest;
use App\Http\Requests\Api\Review\ReportReviewRequest;
use App\Http\Resources\ReviewReportResource;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The two things a party to a review can do about it after the fact: answer
 * it publicly, or complain that it is unfair.
 *
 * Shared by Client, Driver and Carrier — the rules are about the actor's
 * relationship to the review, not about which app they are using, so one
 * route group serves all three guards and the Actions decide who may do what.
 */
class ReviewInteractionController extends Controller
{
    public function reply(ReplyToReviewRequest $request, int $reviewId, ReplyToReviewAction $action): JsonResponse
    {
        $review = Review::query()->visible()->findOrFail($reviewId);

        $review = $action->execute($review, $this->actor($request), $request->validated()['reply']);

        return $this->success(new ReviewResource($review), 'review.replied');
    }

    public function report(ReportReviewRequest $request, int $reviewId, ReportReviewAction $action): JsonResponse
    {
        $review = Review::query()->findOrFail($reviewId);

        $report = $action->execute($review, $this->actor($request), $request->validated());

        return $this->success(new ReviewReportResource($report), 'review.reported', 201);
    }

    /**
     * The actor that actually authenticated THIS request.
     *
     * `auth:driver,carrier` calls Auth::shouldUse() on whichever guard
     * accepted the credentials, so the no-argument user() is that one. Asking
     * guard by guard instead would return the first guard that happens to
     * hold a user — which is not necessarily the one that authenticated here,
     * and would let the wrong identity act on a review.
     */
    private function actor(Request $request)
    {
        $actor = $request->user();

        abort_if(! $actor, 401, 'Unauthenticated');

        return $actor;
    }
}
