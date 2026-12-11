<?php

namespace App\Http\Controllers\Api\Review;

use App\Domain\Review\Enums\ReviewCategory;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in user's own reviews page: what others wrote about them
 * (received) and what they wrote (given), plus the numbers above it.
 * Shared by drivers and carriers — always the actor who
 * authenticated this request, never a reviewee picked by id.
 */
class MyReviewsController extends Controller
{
    public function __construct(
        private readonly ReviewRepositoryInterface $reviews,
    ) {}

    public function index(Request $request)
    {
        $data = $request->validate([
            'direction' => ['nullable', 'in:received,given'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'replied' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $page = $this->reviews->paginateForActor(
            $this->actor($request),
            $data['direction'] ?? 'received',
            [
                'rating' => $data['rating'] ?? null,
                'replied' => isset($data['replied']) ? (bool) $data['replied'] : null,
            ],
            (int) ($data['per_page'] ?? 20),
        );

        return ReviewResource::collection($page);
    }

    public function summary(Request $request): JsonResponse
    {
        $actor = $this->actor($request);
        $summary = $this->reviews->computeSummaryForReviewee($actor);
        $averages = $this->reviews->categoryAveragesForReviewee($actor);

        return $this->success([
            'average' => $summary['average'],
            'count' => $summary['count'],
            'distribution' => $this->reviews->distributionForReviewee($actor),
            // Only the aspects someone like this actor is rated on, in a stable order.
            'categories' => collect(ReviewCategory::forRevieweeType($actor->getMorphClass()))
                ->mapWithKeys(fn (ReviewCategory $c) => [$c->value => $averages[$c->value] ?? null])
                ->all(),
            'unanswered' => $this->reviews->unansweredCountForReviewee($actor),
            'given' => $this->reviews->givenCountBy($actor),
        ]);
    }

    /** See ReviewInteractionController::actor() — the guard that authenticated THIS request. */
    private function actor(Request $request)
    {
        $actor = $request->user();

        abort_if(! $actor, 401, 'Unauthenticated');

        return $actor;
    }
}
