<?php

namespace App\Repositories\Contracts\Cargo;

use App\Domain\Cargo\Models\CargoTripJob;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface CargoTripJobRepositoryInterface
{
    public function create(array $data): CargoTripJob;

    public function find(int $tripJobId): ?CargoTripJob;

    public function findForCarrier(Model $carrier, int $tripJobId): ?CargoTripJob;

    public function findPublished(int $tripJobId): ?CargoTripJob;

    public function paginateForCarrier(Model $carrier, array $filters, int $perPage): LengthAwarePaginator;

    public function paginatePublished(array $filters, int $perPage): LengthAwarePaginator;

}
