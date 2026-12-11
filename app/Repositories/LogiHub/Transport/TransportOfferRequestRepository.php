<?php

namespace App\Repositories\LogiHub\Transport;

use App\Enums\TransportOfferRequestStatus;
use App\Models\TransportOfferRequest;
use App\Repositories\Contracts\LogiHub\Transport\TransportOfferRequestRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class TransportOfferRequestRepository implements TransportOfferRequestRepositoryInterface
{
    public function create(array $data): TransportOfferRequest
    {
        return TransportOfferRequest::query()->create($data);
    }

    public function update(TransportOfferRequest $request, array $data): bool
    {
        return $request->update($data);
    }

    public function find(int $id): ?TransportOfferRequest
    {
        return TransportOfferRequest::query()->find($id);
    }

    public function findForRequester(Model $requester, int $id): ?TransportOfferRequest
    {
        return TransportOfferRequest::query()
            ->where('requester_id', $requester->getKey())
            ->where('requester_type', $requester->getMorphClass())
            ->find($id);
    }

    public function findForOwner(Model $owner, int $id): ?TransportOfferRequest
    {
        return TransportOfferRequest::query()
            ->whereHas('transportOffer', fn ($q) => $q
                ->where('postable_id', $owner->getKey())
                ->where('postable_type', $owner->getMorphClass()))
            ->find($id);
    }

    public function hasPendingRequestFromRequester(int $transportOfferId, Model $requester): bool
    {
        return TransportOfferRequest::query()
            ->where('transport_offer_id', $transportOfferId)
            ->where('requester_id', $requester->getKey())
            ->where('requester_type', $requester->getMorphClass())
            ->where('status', TransportOfferRequestStatus::PENDING->value)
            ->exists();
    }

    public function pendingForOffer(int $transportOfferId, ?int $excludingId = null): Collection
    {
        return TransportOfferRequest::query()
            ->where('transport_offer_id', $transportOfferId)
            ->where('status', TransportOfferRequestStatus::PENDING->value)
            ->when($excludingId, fn ($q, $id) => $q->whereKeyNot($id))
            ->get();
    }

    public function paginateForRequester(Model $requester, array $filters, int $perPage): LengthAwarePaginator
    {
        return TransportOfferRequest::query()
            ->where('requester_id', $requester->getKey())
            ->where('requester_type', $requester->getMorphClass())
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->with(['transportOffer.fromCity', 'transportOffer.toCity'])
            ->latest()
            ->paginate($perPage);
    }

    public function paginateForOwner(Model $owner, array $filters, int $perPage): LengthAwarePaginator
    {
        return TransportOfferRequest::query()
            ->whereHas('transportOffer', fn ($q) => $q
                ->where('postable_id', $owner->getKey())
                ->where('postable_type', $owner->getMorphClass()))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['transport_offer_id'] ?? null, fn ($q, $id) => $q->where('transport_offer_id', $id))
            ->with(['transportOffer.fromCity', 'transportOffer.toCity', 'requester'])
            ->latest()
            ->paginate($perPage);
    }
}
