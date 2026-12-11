<?php

namespace App\Actions\LogiHub\Transport;

use App\Actions\CreateReviewAction;
use App\Enums\TransportOfferRequestStatus;
use App\Exceptions\ApiException;
use App\Jobs\NotifyTransportOfferReviewJob;
use App\Models\Review;
use App\Models\TransportOfferRequest;
use Illuminate\Database\Eloquent\Model;

/**
 * TransportOffer-specific rules on top of the generic CreateReviewAction:
 * only the two parties of a completed request may review each other, and
 * the "other party" is resolved automatically.
 */
class CreateTransportOfferRequestReviewAction
{
    public function __construct(
        protected CreateReviewAction $createReview,
    ) {
    }

    public function execute(TransportOfferRequest $offerRequest, Model $reviewer, array $data): Review
    {
        if ($offerRequest->status !== TransportOfferRequestStatus::COMPLETED) {
            throw new ApiException('response.transport_offer.request_not_completed', [], 422);
        }

        $offer = $offerRequest->transportOffer;
        $isOwner = $offer->isOwnedBy($reviewer);
        $isRequester = $offerRequest->requestedBy($reviewer);

        if (!$isOwner && !$isRequester) {
            throw new ApiException('response.transport_offer.not_a_party', [], 422);
        }

        $reviewee = $isOwner ? $offerRequest->requester : $offer->postable;

        $review = $this->createReview->execute($reviewer, $reviewee, $data, $offerRequest);

        NotifyTransportOfferReviewJob::dispatch($review->id)->onQueue('notifications');

        return $review;
    }
}
