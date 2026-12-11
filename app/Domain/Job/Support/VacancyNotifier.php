<?php

namespace App\Domain\Job\Support;

use App\Contracts\Drivers\DriverMessage;
use App\Contracts\Drivers\DriverNotifier;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Job\Models\VacancyApplicationDocument;
use App\Services\Shared\RecipientNotificationService;
use Illuminate\Database\Eloquent\Model;

/**
 * A Carrier's vacancy and the Drivers applying to it. Stored against the
 * Vacancy (`?filter=vacancy`), in each recipient's language.
 *
 * Type names are `vacancy_application_<event>`; the interview stage keeps
 * its former name `vacancy_application_invited`, which the mobile app
 * already routes.
 */
readonly class VacancyNotifier
{
    public function __construct(
        private RecipientNotificationService $notifications,
        private DriverNotifier $drivers,
    ) {}

    public function applicationReceived(VacancyApplication $application): void
    {
        $application->loadMissing(['vacancy.carrier', 'driver']);

        $this->toCarrier($application, 'received');
    }

    /** A move made by $actor: the other side is told. */
    public function stageChanged(VacancyApplication $application, VacancyApplicationStatus $to, Model $actor): void
    {
        $application->loadMissing(['vacancy.carrier', 'driver']);

        if (DriverProfile::idOf($actor) !== null) {
            $event = match ($to) {
                VacancyApplicationStatus::WITHDRAWN => 'withdrawn',
                VacancyApplicationStatus::HIRED => 'offer_accepted',
                VacancyApplicationStatus::REJECTED => 'offer_declined',
                default => null,
            };

            if ($event) {
                $this->toCarrier($application, $event);
            }

            return;
        }

        $event = match ($to) {
            VacancyApplicationStatus::SCREENING => 'screening',
            VacancyApplicationStatus::INTERVIEW => VacancyApplicationStatus::LEGACY_INVITED,
            VacancyApplicationStatus::DOCUMENTS => 'documents_requested',
            VacancyApplicationStatus::TRIAL => 'trial',
            VacancyApplicationStatus::OFFER => 'offer',
            VacancyApplicationStatus::REJECTED => 'rejected',
            VacancyApplicationStatus::RESERVE => 'reserve',
            VacancyApplicationStatus::HIRED => 'hired',
            default => null,
        };

        if ($event) {
            $this->toDriver($application, $event, [
                'count' => $application->documents()->where('status', 'requested')->count(),
            ]);
        }
    }

    public function interviewRescheduled(VacancyApplication $application): void
    {
        $application->loadMissing(['vacancy', 'driver']);

        $this->toDriver($application, 'interview_rescheduled', [
            'date' => $application->interview_at?->format('d.m.Y H:i'),
        ]);
    }

    /** The carrier changed an offer the driver has not answered yet. */
    public function offerUpdated(VacancyApplication $application): void
    {
        $application->loadMissing(['vacancy', 'driver']);

        $this->toDriver($application, 'offer');
    }

    /** Documents asked for outside the documents stage. */
    public function documentsRequested(VacancyApplication $application, int $count): void
    {
        $application->loadMissing(['vacancy', 'driver']);

        $this->toDriver($application, 'documents_requested', ['count' => $count]);
    }

    public function documentUploaded(VacancyApplication $application, VacancyApplicationDocument $document): void
    {
        $application->loadMissing(['vacancy.carrier', 'driver']);

        $this->toCarrier($application, 'document_uploaded', [
            'document' => fn () => __('response.vacancy_document_type.'.$document->type->value),
        ]);
    }

    public function documentReturned(VacancyApplication $application, VacancyApplicationDocument $document): void
    {
        $application->loadMissing(['vacancy', 'driver']);

        $this->toDriver($application, 'document_returned', [
            'comment' => (string) $document->comment,
        ], [
            'document' => 'response.vacancy_document_type.'.$document->type->value,
        ]);
    }

    private function toCarrier(VacancyApplication $application, string $event, array $params = []): void
    {
        $this->send($application, $application->vacancy?->carrier, $event, [
            'driver' => $application->driver?->fio ?: __('response.natification.driver'),
            ...$params,
        ]);
    }

    /**
     * @param  array<string, scalar|null>  $params
     * @param  array<string, string>  $translated  params given as translation keys
     */
    private function toDriver(VacancyApplication $application, string $event, array $params = [], array $translated = []): void
    {
        if (! $application->vacancy || ! $application->driver_id) {
            return;
        }

        $type = "vacancy_application_{$event}";

        $this->drivers->notify((int) $application->driver_id, new DriverMessage(
            subjectType: $application->vacancy->getMorphClass(),
            subjectId: (int) $application->vacancy->getKey(),
            type: $type,
            titleKey: "response.natification.{$type}_title",
            messageKey: "response.natification.{$type}_message",
            params: ['vacancy' => $application->vacancy->title, ...$params],
            translatedParams: $translated,
        ));
    }

    private function send(VacancyApplication $application, ?Model $recipient, string $event, array $params = []): void
    {
        if (! $application->vacancy) {
            return;
        }

        $type = "vacancy_application_{$event}";

        $this->notifications->notifyInLocale(
            model: $application->vacancy,
            recipient: $recipient,
            titleKey: "response.natification.{$type}_title",
            messageKey: "response.natification.{$type}_message",
            params: ['vacancy' => $application->vacancy->title, ...$params],
            type: $type,
        );
    }
}
