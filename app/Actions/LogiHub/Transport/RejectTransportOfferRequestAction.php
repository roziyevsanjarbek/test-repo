<?php

namespace App\Actions\LogiHub\Transport;

use App\Exceptions\ApiException;
use App\Jobs\NotifyTransportOfferRequestJob;
use App\Models\TransportOfferRequest;
use App\Repositories\Contracts\LogiHub\Transport\TransportOfferRequestRepositoryInterface;

class RejectTransportOfferRequestAction
{
    public function __construct(
        protected TransportOfferRequestRepositoryInterface $requests,
    ) {
    }

    public function execute(TransportOfferRequest $request, ?string $reason = null): TransportOfferRequest
    {
        if (!$request->isPending()) {
            throw new ApiException('response.transport_offer.request_not_pending', [], 422);
        }

        $this->requests->update($request, [
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'responded_at' => now(),
        ]);

        NotifyTransportOfferRequestJob::dispatch($request->id, 'rejected')->onQueue('notifications');

        return $request->fresh();
    }
}
