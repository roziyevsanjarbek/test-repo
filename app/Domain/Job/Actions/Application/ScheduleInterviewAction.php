<?php

namespace App\Domain\Job\Actions\Application;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Job\Enums\InterviewFormat;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Job\Support\ApplicationGuard;
use App\Domain\Job\Support\VacancyNotifier;
use App\Exceptions\ApiException;
use Carbon\CarbonInterface;

/**
 * Sets the interview: moves an earlier (or reserved) application to the
 * interview stage, or reschedules one already there.
 */
class ScheduleInterviewAction
{
    public function __construct(
        private readonly MoveApplicationAction $move,
        private readonly VacancyNotifier $notifier,
    ) {}

    public function execute(
        VacancyApplication $application,
        Carrier $carrier,
        CarbonInterface $at,
        InterviewFormat $format,
        ?string $address = null,
        ?string $note = null,
    ): VacancyApplication {
        ApplicationGuard::carrierOwns($application, $carrier);
        ApplicationGuard::active($application);

        $attributes = [
            'interview_at' => $at,
            'interview_format' => $format,
            'interview_address' => $address,
            'interview_note' => $note,
        ];

        if ($application->status === VacancyApplicationStatus::INTERVIEW) {
            $application->update($attributes);
            $this->notifier->interviewRescheduled($application);

            return $application->fresh(['vacancy', 'driver']);
        }

        $position = $application->status->position();
        $before = $position !== null && $position < VacancyApplicationStatus::INTERVIEW->position();

        if (! $before && $application->status !== VacancyApplicationStatus::RESERVE) {
            throw new ApiException('response.vacancy_application.interview_not_allowed', [
                'status' => $application->status->value,
            ], 422);
        }

        return $this->move->execute($application, VacancyApplicationStatus::INTERVIEW, $carrier, $note, $attributes);
    }
}
