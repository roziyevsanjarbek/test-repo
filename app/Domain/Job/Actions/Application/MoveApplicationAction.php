<?php

namespace App\Domain\Job\Actions\Application;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Job\Models\VacancyApplicationEvent;
use App\Domain\Job\Support\VacancyNotifier;
use App\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Every status change of a vacancy application goes through here: the move
 * is checked, `status_changed_at` is reset and a timeline event is written.
 * Hiring has its own action (HireFromApplicationAction) since it also
 * creates the employee.
 *
 * Callers check that the actor owns the application.
 */
class MoveApplicationAction
{
    public function __construct(
        private readonly RequestApplicationDocumentsAction $requestDocuments,
        private readonly VacancyNotifier $notifier,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes  columns saved together with the move (interview, offer, rejection)
     */
    public function execute(
        VacancyApplication $application,
        VacancyApplicationStatus $to,
        Model $actor,
        ?string $note = null,
        array $attributes = [],
    ): VacancyApplication {
        $application = DB::transaction(function () use ($application, $to, $actor, $note, $attributes) {
            $application = VacancyApplication::query()->with('vacancy')->lockForUpdate()->findOrFail($application->getKey());
            $from = $application->status;

            $this->ensureAllowed($application, $from, $to, $actor);

            $application->fill($attributes);
            $application->status = $to;
            $application->status_changed_at = now();
            if ($to !== VacancyApplicationStatus::REJECTED) {
                $application->rejection_reason = null;
            }
            $application->save();

            VacancyApplicationEvent::record($application, $from, $to, $actor, $note);

            if ($to === VacancyApplicationStatus::DOCUMENTS) {
                $this->requestDocuments->execute($application, $application->vacancy->required_documents ?? []);
            }

            return $application->fresh(['vacancy', 'driver']);
        });

        $this->notifier->stageChanged($application, $to, $actor);

        return $application;
    }

    private function ensureAllowed(
        VacancyApplication $application,
        VacancyApplicationStatus $from,
        VacancyApplicationStatus $to,
        Model $actor,
    ): void {
        if ($to === VacancyApplicationStatus::HIRED || ! $from->canMoveTo($to)) {
            throw new ApiException('response.vacancy_application.invalid_transition', [
                'from' => $from->value,
                'to' => $to->value,
            ], 422);
        }

        // The driver only withdraws or turns an offer down; only the driver withdraws.
        $byDriver = DriverProfile::idOf($actor) !== null;
        $driverMove = $to === VacancyApplicationStatus::WITHDRAWN
            || ($to === VacancyApplicationStatus::REJECTED && $from === VacancyApplicationStatus::OFFER);

        if (($byDriver && ! $driverMove) || (! $byDriver && $to === VacancyApplicationStatus::WITHDRAWN)) {
            throw new ApiException('response.vacancy_application.invalid_transition', [
                'from' => $from->value,
                'to' => $to->value,
            ], 422);
        }

        if ($to === VacancyApplicationStatus::TRIAL && ! $application->vacancy->has_trial) {
            throw new ApiException('response.vacancy_application.trial_disabled', [], 422);
        }
    }
}
