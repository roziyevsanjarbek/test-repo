<?php
// app/Repositories/Contracts/TransportOfferRepositoryInterface.php

namespace App\Repositories\Contracts\LogiHub\Transport;

use App\Models\TransportOffer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

interface TransportOfferRepositoryInterface
{
    public function create(array $data): TransportOffer;

    public function update(TransportOffer $offer, array $data): bool;

    public function delete(TransportOffer $offer): bool;

    public function findForOwner(Model $owner, int $offerId): ?TransportOffer;

    public function paginateForOwner(Model $owner, array $filters, int $perPage): LengthAwarePaginator;

    public function paginateActive(array $filters, int $perPage): LengthAwarePaginator;

    public function paginateActiveNearby(array $filters, float $lat, float $lng, ?float $radiusKm, int $perPage): LengthAwarePaginator;

    /**
     * "Gavjum yo'nalishlar" — active offers grouped by from-city/to-city
     * route, most-offered route first.
     *
     * @return array<int, array{from: array, to: array, offer_count: int}>
     */
    public function popularRoutes(int $limit): array;

    /**
     * Other active offers on the exact same from-city/to-city route as
     * `$offer`, excluding `$offer` itself, most recent first.
     *
     * @return array<int, TransportOffer>
     */
    public function similarByRoute(TransportOffer $offer, int $limit): array;

    /**
     * Viewport (bbox) map, clustered by origin-city coordinates.
     *
     * @param array{south: float, north: float, west: float, east: float} $bbox
     * @return array<int, array{type: string, lat: float, lng: float}>
     */
    public function mapActive(array $filters, array $bbox, ?int $zoom): array;
}
