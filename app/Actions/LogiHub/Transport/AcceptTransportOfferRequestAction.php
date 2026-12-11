<?php

namespace App\Actions\LogiHub\Transport;

use App\Exceptions\ApiException;
use App\Jobs\NotifyTransportOfferRequestJob;
use App\Models\TransportOfferRequest;
use App\Repositories\Contracts\LogiHub\Transport\TransportOfferRepositoryInterface;
use App\Repositories\Contracts\LogiHub\Transport\TransportOfferRequestRepositoryInterface;
use App\Services\Chat\ChatService;
use Illuminate\Support\Facades\DB;

class AcceptTransportOfferRequestAction
{
    public function __construct(
        protected TransportOfferRequestRepositoryInterface $requests,
        protected TransportOfferRepositoryInterface $offers,
        protected ChatService $chatService,
    ) {
    }

    public function execute(TransportOfferRequest $request): TransportOfferRequest
    {
        if (!$request->isPending()) {
            throw new ApiException('response.transport_offer.request_not_pending', [], 422);
        }

        $offer = $request->transportOffer;

        if ($offer->status !== 'active') {
            throw new ApiException('response.transport_offer.not_active', [], 422);
        }

        DB::transaction(function () use ($request, $offer) {
            $this->requests->update($request, [
                'status' => 'accepted',
                'responded_at' => now(),
            ]);

            foreach ($this->requests->pendingForOffer($offer->id, $request->id) as $other) {
                $this->requests->update($other, [
                    'status' => 'rejected',
                    'rejection_reason' => 'Boshqa so\'rov qabul qilindi.',
                    'responded_at' => now(),
                ]);
            }

            $this->offers->update($offer, ['status' => 'matched']);
        });

        $this->chatService->getOrCreatePrivateConversation($offer->postable, $request->requester);

        NotifyTransportOfferRequestJob::dispatch($request->id, 'accepted')->onQueue('notifications');

        return $request->fresh(['transportOffer', 'requester']);
    }
}
