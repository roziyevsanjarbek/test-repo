<?php

namespace App\Repositories\Contracts\LogiHub\Transport;

use App\Models\TransportOfferRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface TransportOfferRequestRepositoryInterface
{
    public function create(array $data): TransportOfferRequest;

    public function update(TransportOfferRequest $request, array $data): bool;

    public function find(int $id): ?TransportOfferRequest;

    public function findForRequester(Model $requester, int $id): ?TransportOfferRequest;

    public function findForOwner(Model $owner, int $id): ?TransportOfferRequest;

    public function hasPendingRequestFromRequester(int $transportOfferId, Model $requester): bool;

    public function pendingForOffer(int $transportOfferId, ?int $excludingId = null): Collection;

    public function paginateForRequester(Model $requester, array $filters, int $perPage): LengthAwarePaginator;

    public function paginateForOwner(Model $owner, array $filters, int $perPage): LengthAwarePaginator;
}
