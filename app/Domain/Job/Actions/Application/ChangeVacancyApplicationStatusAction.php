<?php

namespace App\Domain\Job\Actions\Application;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Job\Support\ApplicationGuard;

/**
 * The carrier's former two-answer endpoint (`change-status`: invited /
 * rejected), kept for the current clients on top of MoveApplicationAction.
 */
class ChangeVacancyApplicationStatusAction
{
    public function __construct(
        private readonly MoveApplicationAction $move,
    ) {}

    public function execute(
        VacancyApplication $vacancyApplication,
        Carrier $carrier,
        string $status,
        ?string $rejection_reason = null
    ): VacancyApplication {
        ApplicationGuard::carrierOwns($vacancyApplication, $carrier);

        $to = VacancyApplicationStatus::fromInput($status);

        // Sending the same answer again changes nothing and notifies no one.
        if ($vacancyApplication->status === $to) {
            return $vacancyApplication->fresh(['vacancy', 'driver']);
        }

        return $this->move->execute(
            $vacancyApplication,
            $to,
            $carrier,
            $rejection_reason,
            $to === VacancyApplicationStatus::REJECTED ? ['rejection_reason' => $rejection_reason] : [],
        );
    }
}
