<?php

namespace App\Domain\Carrier\Actions\Admin;

use App\Domain\Carrier\Models\Carrier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ListCarriersAction
{
    public function execute(array $filters): LengthAwarePaginator
    {
        $query = $this->filtered($filters)
            ->with(['locations.contacts', 'logo'])
            ->withCount(['vehicles', 'employees'])
            ->latest();

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Real aggregate counts for the current filter set (ignoring `status`,
     * since the breakdown is by status) — deliberately not derived from a
     * paginated page of results, which would only reflect the current page.
     */
    public function stats(array $filters): array
    {
        $base = $this->filtered(['search' => $filters['search'] ?? null]);

        return [
            'total' => (clone $base)->count(),
            'approved' => (clone $base)->where('status', Carrier::STATUS_APPROVED)->count(),
            'pending' => (clone $base)->where('status', Carrier::STATUS_PENDING)->count(),
            'rejected' => (clone $base)->where('status', Carrier::STATUS_REJECTED)->count(),
        ];
    }

    private function filtered(array $filters): Builder
    {
        $query = Carrier::query();

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                    ->orWhere('tin', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('state_incorporated', 'like', "%{$search}%")
                    ->orWhereHas('locations', function ($locationQuery) use ($search) {
                        $locationQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('city', 'like', "%{$search}%")
                            ->orWhere('region', 'like', "%{$search}%");
                    });
            });
        }

        return $query;
    }
}