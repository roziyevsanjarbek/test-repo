<?php

namespace App\Jobs;

use App\Models\TransportOfferRequest;
use App\Services\Shared\RecipientNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyTransportOfferRequestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        protected int $requestId,
        protected string $event, // created|accepted|rejected|completed|withdrawn
    ) {
    }

    public function handle(RecipientNotificationService $notificationService): void
    {
        $request = TransportOfferRequest::with(['transportOffer.postable', 'transportOffer.fromCity', 'transportOffer.toCity', 'requester'])
            ->find($this->requestId);

        $offer = $request?->transportOffer;

        if (!$request || !$offer) {
            return;
        }

        $route = trim(($offer->fromCity->name ?? '') . ' - ' . ($offer->toCity->name ?? ''), ' -');

        // created/withdrawn concern the listing's owner, accepted/rejected
        // the requester, completed both sides of the deal.
        $recipients = match ($this->event) {
            'created', 'withdrawn' => [$offer->postable],
            'accepted', 'rejected' => [$request->requester],
            'completed' => [$offer->postable, $request->requester],
            default => [],
        };

        foreach (array_filter($recipients) as $recipient) {
            $notificationService->notifyInLocale(
                model: $offer,
                recipient: $recipient,
                titleKey: "response.natification.transport_offer_request_{$this->event}_title",
                messageKey: "response.natification.transport_offer_request_{$this->event}_message",
                params: ['route' => $route],
                type: "transport_offer_request_{$this->event}",
            );
        }
    }
}
