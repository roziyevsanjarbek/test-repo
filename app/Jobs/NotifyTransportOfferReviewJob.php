<?php

namespace App\Jobs;

use App\Models\Review;
use App\Models\TransportOfferRequest;
use App\Services\Shared\RecipientNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyTransportOfferReviewJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        protected int $reviewId,
    ) {
    }

    public function handle(RecipientNotificationService $notificationService): void
    {
        $review = Review::with(['reviewee', 'reviewable'])->find($this->reviewId);

        if (!$review || !$review->reviewee) {
            return;
        }

        $model = $review->reviewable instanceof TransportOfferRequest
            ? $review->reviewable->loadMissing('transportOffer')->transportOffer
            : null;

        if (!$model) {
            return;
        }

        $notificationService->notifyInLocale(
            model: $model,
            recipient: $review->reviewee,
            titleKey: 'response.natification.review_received_title',
            messageKey: 'response.natification.review_received_message',
            params: ['rating' => $review->rating],
            type: 'review_received',
        );
    }
}
