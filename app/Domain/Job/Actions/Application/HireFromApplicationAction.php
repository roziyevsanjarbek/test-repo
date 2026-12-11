<?php

namespace App\Domain\Job\Actions\Application;

use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Job\Models\VacancyApplicationEvent;
use App\Domain\Job\Support\ApplicationGuard;
use App\Domain\Job\Support\VacancyNotifier;
use App\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Turns an application into an employee of the vacancy's carrier and marks
 * it hired. Terms not given explicitly come from the accepted offer.
 *
 * Callers decide when hiring is allowed: the driver accepting an offer
 * (RespondToOfferAction), or the carrier's direct hire from the interview
 * stage (POST carrier/employees).
 */
class HireFromApplicationAction
{
    public function __construct(
        private readonly VacancyNotifier $notifier,
    ) {}

    /**
     * @param  array<string, mixed>  $employment  position, employment_type, salary, salary_currency,
     *                                            pay_period, started_at, notes, meta
     * @param  array<string, mixed>  $attributes  application columns saved with the hire
     */
    public function execute(
        VacancyApplication $application,
        Model $actor,
        array $employment = [],
        ?string $note = null,
        array $attributes = [],
    ): Employee {
        [$employee, $application] = DB::transaction(function () use ($application, $actor, $employment, $note, $attributes) {
            $application = VacancyApplication::query()->with('vacancy')->lockForUpdate()->findOrFail($application->getKey());
            ApplicationGuard::active($application);

            $carrierId = (int) $application->vacancy->carrier_id;

            $alreadyEmployee = Employee::query()
                ->where('carrier_id', $carrierId)
                ->where('driver_id', $application->driver_id)
                ->where('status', EmployeeStatus::ACTIVE)
                ->exists();

            if ($alreadyEmployee) {
                throw new ApiException('response.employee.already_active', [], 422);
            }

            $employee = Employee::query()->create([
                'carrier_id' => $carrierId,
                'driver_id' => $application->driver_id,
                'vacancy_id' => $application->vacancy_id,
                'vacancy_application_id' => $application->getKey(),

                'employee_number' => Employee::generateNumber(),
                'status' => EmployeeStatus::ACTIVE,
                'source' => 'vacancy',

                'position' => $employment['position'] ?? $application->vacancy->title,
                'employment_type' => $employment['employment_type'] ?? $application->vacancy->employment_type,

                'salary' => $employment['salary'] ?? $application->offer_salary,
                'salary_currency' => $employment['salary_currency'] ?? $application->offer_currency,
                'pay_period' => $employment['pay_period'] ?? $application->offer_pay_period,

                'started_at' => $employment['started_at'] ?? $application->offer_start_date,
                'notes' => $employment['notes'] ?? null,
                'meta' => $employment['meta'] ?? null,
            ]);

            $from = $application->status;
            $application->update([
                ...$attributes,
                'status' => VacancyApplicationStatus::HIRED,
                'status_changed_at' => now(),
                'rejection_reason' => null,
            ]);

            VacancyApplicationEvent::record($application, $from, VacancyApplicationStatus::HIRED, $actor, $note);

            return [$employee, $application];
        });

        $this->notifier->stageChanged($application, VacancyApplicationStatus::HIRED, $actor);

        return $employee;
    }
}
