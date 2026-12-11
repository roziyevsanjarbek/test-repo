<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Http\Resources\ReviewResource;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;

/**
 * Generic, feature-agnostic review listing — usable for any reviewee type
 * (driver, carrier, admin, client) regardless of which feature
 * (TransportOffer today, others later) created the underlying reviews.
 */
class ReviewController extends Controller
{
    public function __construct(
        protected ReviewRepositoryInterface $reviews,
    )
    {
    }

    public function index(Request $request)
    {
        $data = $request->validate([
            'reviewee_type' => ['required', 'string'],
            'reviewee_id' => ['required', 'integer'],
        ]);

        $modelClass = Relation::getMorphedModel($data['reviewee_type']);

        if (!$modelClass) {
            throw new ApiException('response.review.invalid_reviewee_type', [], 422);
        }

        $reviewee = $modelClass::findOrFail($data['reviewee_id']);
        $perPage = (int)$request->query('per_page', 20);

        $reviews = $this->reviews->paginateForReviewee($reviewee, $perPage);
        $summary = $this->reviews->summaryForReviewee($reviewee);

        return ReviewResource::collection($reviews)->additional(['summary' => $summary]);
    }
}
