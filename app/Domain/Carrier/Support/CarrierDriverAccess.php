<?php

namespace App\Domain\Carrier\Support;

use App\Domain\Cargo\Models\CargoTripApplication;
use App\Domain\Employee\Models\Employee;
use App\Domain\Job\Models\VacancyApplication;

/**
 * Whether a carrier may look at a driver's profile and employment history:
 * only drivers who applied to one of its vacancies or one-off trips, or who
 * work / worked for it. Everyone else stays private.
 */
class CarrierDriverAccess
{
    public function allows(int $carrierId, int $driverId): bool
    {
        return Employee::query()->withTrashed()->where('carrier_id', $carrierId)->where('driver_id', $driverId)->exists()
            || VacancyApplication::query()
                ->where('driver_id', $driverId)
                ->whereHas('vacancy', fn ($q) => $q->where('carrier_id', $carrierId))
                ->exists()
            || CargoTripApplication::query()
                ->where('driver_id', $driverId)
                ->whereHas('job', fn ($q) => $q->where('carrier_id', $carrierId))
                ->exists();
    }
}
