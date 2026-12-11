<?php

namespace App\Domain\Job\Actions\Application;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Job\Support\ApplicationGuard;

/**
 * The driver takes the application back. It is kept (as withdrawn) so the
 * carrier still sees its history.
 */
class WithdrawApplicationAction
{
    public function __construct(
        private readonly MoveApplicationAction $move,
    ) {}

    public function execute(VacancyApplication $application, DriverProfile $driver, ?string $note = null): VacancyApplication
    {
        ApplicationGuard::driverOwns($application, $driver);
        ApplicationGuard::active($application);

        return $this->move->execute($application, VacancyApplicationStatus::WITHDRAWN, $driver, $note);
    }
}
