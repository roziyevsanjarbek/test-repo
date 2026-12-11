<?php

namespace App\Domain\Job\Actions;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Job\Models\Vacancy;
use App\Domain\Job\Support\VacancyFunnel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetCarrierVacancies
{
    public function handle(
        Carrier $carrier,
        array $filters = [],
    ): LengthAwarePaginator {
        $query = Vacancy::query()
            ->where('carrier_id', $carrier->id)
            ->with('states:id,name')
            ->withCount([
                'applications',
                'views',
            ]);

        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('employment_type', 'like', "%{$search}%")
                    ->orWhere('salary_currency', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhereRaw(
                        'JSON_SEARCH(requirements, "one", ?) IS NOT NULL',
                        [$search]
                    )
                    ->orWhereRaw(
                        'JSON_SEARCH(responsibilities, "one", ?) IS NOT NULL',
                        [$search]
                    );
            });
        }

        if (($salaryFrom = $filters['salary_from'] ?? null) !== null
            && $salaryFrom !== '') {
            $query->where(function ($q) use ($salaryFrom) {
                $q->whereNull('salary_to')
                    ->orWhere('salary_to', '>=', $salaryFrom);
            });
        }

        if (($salaryTo = $filters['salary_to'] ?? null) !== null
            && $salaryTo !== '') {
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

        if ($status = trim((string) ($filters['status'] ?? ''))) {
            $query->where('status', $status);
        }

        $sortBy = trim((string) ($filters['sort_by'] ?? 'latest'));

        match ($sortBy) {
            'most_viewed' => $query->orderByDesc('views_count'),
            'least_viewed' => $query->orderBy('views_count'),

            'most_applications' => $query->orderByDesc('applications_count'),
            'least_applications' => $query->orderBy('applications_count'),

            'oldest' => $query->orderBy('created_at'),

            default => $query->orderByDesc('created_at'),
        };

        $vacancies = $query
            ->paginate(20)
            ->withQueryString();

        $funnel = VacancyFunnel::for($vacancies->getCollection()->modelKeys());
        $vacancies->getCollection()->each(fn (Vacancy $vacancy) => $vacancy->funnel = $funnel[$vacancy->id]);

        return $vacancies;
    }
}