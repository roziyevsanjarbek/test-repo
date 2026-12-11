<?php
// app/Services/Transport/TransportOfferService.php

namespace App\Services\LogiHub\Transport;

use App\Models\TransportOffer;
use App\Repositories\Contracts\LogiHub\Transport\TransportOfferRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class TransportOfferService
{
    public function __construct(
        protected TransportOfferRepositoryInterface $offers
    ) {}

    public function createForOwner(Model $owner, array $data): TransportOffer
    {
        $data['postable_type'] = $owner->getMorphClass();
        $data['postable_id'] = $owner->id;
        $data['status'] = 'active';

        return $this->offers->create($data);
    }

    public function updateForOwner(Model $owner, int $offerId, array $data): TransportOffer
    {
        $offer = $this->findOwnedOrFail($owner, $offerId);

        if ($offer->status !== 'active') {
            throw ValidationException::withMessages([
                'status' => ['Faqat "active" holatidagi e\'lonni tahrirlash mumkin.'],
            ]);
        }

        $this->offers->update($offer, $data);

        return $offer->fresh();
    }

    public function deleteForOwner(Model $owner, int $offerId): void
    {
        $offer = $this->findOwnedOrFail($owner, $offerId);

        if ($offer->status !== 'active') {
            throw ValidationException::withMessages([
                'status' => ['Faqat "active" holatidagi e\'lonni o\'chirish mumkin.'],
            ]);
        }

        $this->offers->delete($offer);
    }

    public function findOwnedOrFail(Model $owner, int $offerId): TransportOffer
    {
        $offer = $this->offers->findForOwner($owner, $offerId);

        if (!$offer) {
            throw ValidationException::withMessages([
                'offer' => ['E\'lon topilmadi yoki sizga tegishli emas.'],
            ]);
        }

        return $offer;
    }

    public function listForOwner(Model $owner, array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return $this->offers->paginateForOwner($owner, $filters, $perPage);
    }

    public function listActive(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return $this->offers->paginateActive($filters, $perPage);
    }

    public function listNearby(array $filters, float $lat, float $lng, ?float $radiusKm, int $perPage = 20): LengthAwarePaginator
    {
        return $this->offers->paginateActiveNearby($filters, $lat, $lng, $radiusKm, $perPage);
    }

    public function popularRoutes(int $limit): array
    {
        return $this->offers->popularRoutes($limit);
    }

    public function similarByRoute(TransportOffer $offer, int $limit): array
    {
        return $this->offers->similarByRoute($offer, $limit);
    }

    public function mapActive(array $filters, array $bbox, ?int $zoom): array
    {
        return $this->offers->mapActive($filters, $bbox, $zoom);
    }
}
