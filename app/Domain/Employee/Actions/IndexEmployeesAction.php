<?php

namespace App\Domain\Employee\Actions;

use App\Domain\Employee\Models\Employee;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class IndexEmployeesAction
{
    public function execute(
        int $carrierId,
        array $filters = []
    ): LengthAwarePaginator {
        $query = Employee::query()
    ->with([
        'driver.avatar',
    ])
    ->where('carrier_id', $carrierId);

        /*
         * Relations
         */
        $query->when(
            $filters['driver_id'] ?? null,
            fn ($query, $driverId) =>
                $query->where('driver_id', $driverId)
        );

        $query->when(
            $filters['vacancy_id'] ?? null,
            fn ($query, $vacancyId) =>
                $query->where('vacancy_id', $vacancyId)
        );

        $query->when(
            $filters['vacancy_application_id'] ?? null,
            fn ($query, $applicationId) =>
                $query->where(
                    'vacancy_application_id',
                    $applicationId
                )
        );

        /*
         * Exact filters
         */
        $query->when(
            $filters['employee_number'] ?? null,
            fn ($query, $employeeNumber) =>
                $query->where(
                    'employee_number',
                    $employeeNumber
                )
        );

        $query->when(
            $filters['status'] ?? null,
            fn ($query, $status) =>
                $query->where('status', $status)
        );

        $query->when(
            $filters['source'] ?? null,
            fn ($query, $source) =>
                $query->where('source', $source)
        );

        $query->when(
            $filters['position'] ?? null,
            fn ($query, $position) =>
                $query->where(
                    'position',
                    'like',
                    "%{$position}%"
                )
        );

        $query->when(
            $filters['employment_type'] ?? null,
            fn ($query, $employmentType) =>
                $query->where(
                    'employment_type',
                    $employmentType
                )
        );

        $query->when(
            $filters['salary_currency'] ?? null,
            fn ($query, $currency) =>
                $query->where(
                    'salary_currency',
                    strtoupper($currency)
                )
        );

        $query->when(
            $filters['pay_period'] ?? null,
            fn ($query, $payPeriod) =>
                $query->where(
                    'pay_period',
                    $payPeriod
                )
        );

        $query->when(
            $filters['termination_type'] ?? null,
            fn ($query, $terminationType) =>
                $query->where(
                    'termination_type',
                    $terminationType
                )
        );

        /*
         * Salary range
         */
        $query->when(
            $filters['salary_from'] ?? null,
            fn ($query, $salaryFrom) =>
                $query->where(
                    'salary',
                    '>=',
                    $salaryFrom
                )
        );

        $query->when(
            $filters['salary_to'] ?? null,
            fn ($query, $salaryTo) =>
                $query->where(
                    'salary',
                    '<=',
                    $salaryTo
                )
        );

        /*
         * Started date range
         */
        $query->when(
            $filters['started_from'] ?? null,
            fn ($query, $startedFrom) =>
                $query->whereDate(
                    'started_at',
                    '>=',
                    $startedFrom
                )
        );

        $query->when(
            $filters['started_to'] ?? null,
            fn ($query, $startedTo) =>
                $query->whereDate(
                    'started_at',
                    '<=',
                    $startedTo
                )
        );

        /*
         * Ended date range
         */
        $query->when(
            $filters['ended_from'] ?? null,
            fn ($query, $endedFrom) =>
                $query->whereDate(
                    'ended_at',
                    '>=',
                    $endedFrom
                )
        );

        $query->when(
            $filters['ended_to'] ?? null,
            fn ($query, $endedTo) =>
                $query->whereDate(
                    'ended_at',
                    '<=',
                    $endedTo
                )
        );

        /*
         * Global search
         */
        $query->when(
            $filters['search'] ?? null,
            function ($query, $search) {
                $search = trim($search);

                $query->where(function ($query) use ($search) {
                    $query
                        ->where(
                            'employee_number',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'position',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'source',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'employment_type',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'salary_currency',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhereHas('driver', fn ($query) => $query
                            ->where('fio', 'like', "%{$search}%")
                            ->orWhere('phone_number', 'like', "%{$search}%"));
                });
            }
        );

        /*
         * Sorting
         */
        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        $query->orderBy($sort, $direction);

        /*
         * Pagination
         */
        return $query->paginate(
            $filters['per_page'] ?? 20
        );
    }
}