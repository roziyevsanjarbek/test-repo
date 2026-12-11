<?php

namespace App\Actions\LogiHub\Transport;

use App\Exceptions\ApiException;
use App\Jobs\NotifyTransportOfferRequestJob;
use App\Models\TransportOfferRequest;
use App\Repositories\Contracts\LogiHub\Transport\TransportOfferRequestRepositoryInterface;
use App\Enums\TransportOfferRequestStatus;

class CompleteTransportOfferRequestAction
{
    public function __construct(
        protected TransportOfferRequestRepositoryInterface $requests,
    ) {
    }

    public function execute(TransportOfferRequest $request): TransportOfferRequest
    {
        if ($request->status !== TransportOfferRequestStatus::ACCEPTED) {
            throw new ApiException('response.transport_offer.request_not_accepted', [], 422);
        }

        $this->requests->update($request, [
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        NotifyTransportOfferRequestJob::dispatch($request->id, 'completed')->onQueue('notifications');

        return $request->fresh(['transportOffer', 'requester']);
    }
}
