<?php

namespace App\Repositories\Cargo;

use App\Domain\Cargo\Enums\CargoTripJobStatus;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Repositories\Contracts\Cargo\CargoTripJobRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

class CargoTripJobRepository implements CargoTripJobRepositoryInterface
{
    /**
     * `fromLocation`/`toLocation`/`transportType` cover the job's route.
     */
    private const DEFAULT_WITH = [
        'carrier', 'vehicle', 'payCurrency',
        'fromLocation.country', 'fromLocation.state', 'fromLocation.city',
        'toLocation.country', 'toLocation.state', 'toLocation.city',
        'transportType',
    ];

    public function create(array $data): CargoTripJob
    {
        return CargoTripJob::query()->create($data);
    }

    public function find(int $tripJobId): ?CargoTripJob
    {
        return CargoTripJob::query()->with(self::DEFAULT_WITH)->find($tripJobId);
    }

    public function findForCarrier(Model $carrier, int $tripJobId): ?CargoTripJob
    {
        return CargoTripJob::query()
            ->with(self::DEFAULT_WITH)
            ->withCount([
                'applications',
                'applications as pending_applications_count' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->where('carrier_id', $carrier->getKey())
            ->find($tripJobId);
    }

    public function findPublished(int $tripJobId): ?CargoTripJob
    {
        return CargoTripJob::query()
            ->with(self::DEFAULT_WITH)
            ->published()
            ->find($tripJobId);
    }

    public function paginateForCarrier(Model $carrier, array $filters, int $perPage): LengthAwarePaginator
    {
        return CargoTripJob::query()
            ->where('carrier_id', $carrier->getKey())
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->with(self::DEFAULT_WITH)
            ->withCount([
                'applications',
                'applications as pending_applications_count' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->latest('id')
            ->paginate($perPage);
    }

    public function paginatePublished(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->applyFilters(CargoTripJob::query()->published(), $filters)
            ->with(self::DEFAULT_WITH)
            ->when(
                ($filters['sort'] ?? null) === 'pay_asc',
                fn ($q) => $q->orderBy('pay_amount'),
                fn ($q) => ($filters['sort'] ?? null) === 'pay_desc'
                    ? $q->orderByDesc('pay_amount')
                    : $q->latest('id')
            )
            ->paginate($perPage);
    }


    /**
     * Route/transport filters match the job's own from/to Location and
     * transport_type_id.
     */
    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['min_pay'] ?? null, fn ($q, $v) => $q->where('pay_amount', '>=', $v))
            ->when($filters['max_pay'] ?? null, fn ($q, $v) => $q->where('pay_amount', '<=', $v))
            ->when($filters['pay_currency_id'] ?? null, fn ($q, $v) => $q->where('pay_currency_id', $v))
            ->when(
                $filters['from_country_id'] ?? null,
                fn ($q, $v) => $q->whereHas('fromLocation', fn ($q) => $q->where('country_id', $v))
            )
            ->when(
                $filters['from_city_id'] ?? null,
                fn ($q, $v) => $q->whereHas('fromLocation', fn ($q) => $q->where('city_id', $v))
            )
            ->when(
                $filters['to_country_id'] ?? null,
                fn ($q, $v) => $q->whereHas('toLocation', fn ($q) => $q->where('country_id', $v))
            )
            ->when(
                $filters['to_city_id'] ?? null,
                fn ($q, $v) => $q->whereHas('toLocation', fn ($q) => $q->where('city_id', $v))
            )
            ->when(
                $filters['transport_type_id'] ?? null,
                fn ($q, $v) => $q->where('transport_type_id', $v)
            );
    }
}
