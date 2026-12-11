<?php

namespace App\Domain\Job\Actions\Driver;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Job\Models\Vacancy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

class GetTopVacancies
{
    public function handle(
        array $filters = [],
        ?Model $user = null,
    ): LengthAwarePaginator {
        $query = Vacancy::query()
            ->with([
                'carrier.locations',
                'carrier.logo',
                'states:id,name',
                // VacancyResource::my_application — the caller's own only
                'applications' => fn ($q) => $q->where('driver_id', DriverProfile::idOf($user) ?? 0),
            ])
            ->withCount([
                'applications',
                'views',
            ])
            ->when($user, function ($query) use ($user) {
                $query->withExists([
                    'favorites as is_favorite' => function ($q) use ($user) {
                        $q->where('user_type', $user->getMorphClass())
                            ->where('user_id', $user->getKey());
                    },
                ]);
            })
            ->where('status', Vacancy::STATUS_PUBLISHED)
            ->whereNotNull('published_at');

        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('employment_type', 'like', "%{$search}%")
                    ->orWhere('salary_currency', 'like', "%{$search}%")
                    ->orWhereRaw('JSON_SEARCH(requirements, "one", ?) IS NOT NULL', [$search])
                    ->orWhereRaw('JSON_SEARCH(responsibilities, "one", ?) IS NOT NULL', [$search])
                    ->orWhereHas('carrier', function ($carrierQuery) use ($search) {
                        $carrierQuery->where('company_name', 'like', "%{$search}%")
                            ->orWhere('state_incorporated', 'like', "%{$search}%")
                            ->orWhere('website', 'like', "%{$search}%")
                            ->orWhereHas('locations', function ($locationQuery) use ($search) {
                                $locationQuery->where('name', 'like', "%{$search}%")
                                    ->orWhere('address_line1', 'like', "%{$search}%")
                                    ->orWhere('city', 'like', "%{$search}%")
                                    ->orWhere('region', 'like', "%{$search}%");
                            });
                    });
            });
        }

        if (($salaryFrom = $this->integerFilter($filters['salary_from'] ?? null)) !== null) {
            $query->where(function ($q) use ($salaryFrom) {
                $q->whereNull('salary_to')
                    ->orWhere('salary_to', '>=', $salaryFrom);
            });
        }

        if (($salaryTo = $this->integerFilter($filters['salary_to'] ?? null)) !== null) {
            $query->where(function ($q) use ($salaryTo) {
                $q->whereNull('salary_from')
                    ->orWhere('salary_from', '<=', $salaryTo);
            });
        }

        if ($currency = trim((string) ($filters['currency'] ?? ''))) {
            $query->where('salary_currency', $currency);
        }

        if ($employmentType = trim((string) ($filters['employment_type'] ?? ''))) {
            $query->where('employment_type', $employmentType);
        }

        if ($carrierName = trim((string) ($filters['carrier_name'] ?? ''))) {
            $query->whereHas('carrier', function ($q) use ($carrierName) {
                $q->where('company_name', 'like', "%{$carrierName}%");
            });
        }

        if ($state = trim((string) ($filters['state'] ?? ''))) {
            $query->whereHas('carrier', function ($q) use ($state) {
                $q->where('state_incorporated', 'like', "%{$state}%");
            });
        }

        if ($city = trim((string) ($filters['city'] ?? ''))) {
            $query->whereHas('carrier.locations', function ($q) use ($city) {
                $q->where('city', 'like', "%{$city}%");
            });
        }

        if (($publishedAfter = $filters['published_after'] ?? null) !== null && $publishedAfter !== '') {
            $query->whereDate('published_at', '>=', $publishedAfter);
        }

        if (!empty($filters['only_favorites']) && $user) {
            $query->whereHas('favorites', function ($q) use ($user) {
                $q->where('user_type', $user->getMorphClass())
                    ->where('user_id', $user->getKey());
            });
        }

        $sortBy = trim((string) ($filters['sort_by'] ?? 'latest'));

        match ($sortBy) {
            'most_viewed' => $query->orderByDesc('views_count'),
            'least_viewed' => $query->orderBy('views_count'),
            'most_applications' => $query->orderByDesc('applications_count'),
            'least_applications' => $query->orderBy('applications_count'),
            'oldest' => $query->orderBy('published_at'),
            default => $query->orderByDesc('published_at'),
        };

        return $query
            ->paginate(20)
            ->withQueryString();
    }

    private function integerFilter(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}