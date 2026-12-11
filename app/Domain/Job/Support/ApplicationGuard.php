<?php

namespace App\Domain\Job\Support;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use App\Domain\Job\Models\VacancyApplication;
use App\Exceptions\ApiException;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Ownership and state checks shared by the vacancy application actions.
 */
class ApplicationGuard
{
    /** The carrier must own the vacancy the application was sent to. */
    public static function carrierOwns(VacancyApplication $application, Carrier $carrier): void
    {
        $application->loadMissing('vacancy');

        if ((int) $application->vacancy?->carrier_id !== (int) $carrier->id) {
            throw new AuthorizationException('Forbidden.');
        }
    }

    public static function driverOwns(VacancyApplication $application, DriverProfile $driver): void
    {
        if ((int) $application->driver_id !== (int) $driver->id) {
            throw new AuthorizationException('Forbidden.');
        }
    }

    public static function active(VacancyApplication $application): void
    {
        if ($application->status->isFinal()) {
            throw new ApiException('response.vacancy_application.closed', ['status' => $application->status->value], 422);
        }
    }

    /**
     * The driver's active job at another carrier, if any. Hiring is still
     * allowed — the carrier only gets a warning.
     */
    public static function employedElsewhere(int $driverId, int $carrierId): ?Employee
    {
        return Employee::query()
            ->with('carrier:id,company_name')
            ->where('driver_id', $driverId)
            ->where('carrier_id', '!=', $carrierId)
            ->where('status', EmployeeStatus::ACTIVE)
            ->latest('started_at')
            ->first();
    }
}
