<?php

namespace App\Domain\Cargo\Support;

use App\Domain\Cargo\Enums\CargoOperationalStatus;
use App\Domain\Cargo\Models\CargoAssignment;
use App\Domain\Cargo\Models\CargoTripApplication;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Contracts\Drivers\DriverMessage;
use App\Contracts\Drivers\DriverNotifier;
use App\Services\Shared\RecipientNotificationService;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Everything the parties of a Carrier's one-trip job and the trip it turns
 * into — Driver and Carrier — are told. One place, so every message is
 * stored the same way: `notifiable` is the CargoTripJob — the morph is the
 * category the notification lists filter on (`?filter=cargo_trip_job`) —
 * and `type` names the event.
 *
 * Callers invoke this only after their transaction has committed. A failed
 * notification is logged and swallowed: the action already happened and
 * must not be reported back to whoever did it as a failure.
 */
readonly class CargoNotifier
{
    public function __construct(
        private RecipientNotificationService $notifications,
        private DriverNotifier $drivers,
    ) {
    }

    /**
     * A Carrier swapped the Driver on one of its trips: the new Driver is on
     * it, the previous one is off it.
     */
    public function driverReplaced(CargoAssignment $assignment, ?int $previousDriverId): void
    {
        $assignment->loadMissing('tripJob');
        $tripJob = $assignment->tripJob;

        $this->toDriver($tripJob, $assignment->driver_id, 'cargo_trip_assigned');

        if ($previousDriverId && $previousDriverId !== $assignment->driver_id) {
            $this->toDriver($tripJob, $previousDriverId, 'cargo_trip_unassigned');
        }
    }

    /**
     * Every step the Driver reports on the trip, for its Carrier.
     */
    public function tripStatusUpdated(CargoAssignment $assignment, CargoOperationalStatus $status): void
    {
        $assignment->loadMissing(['carrier', 'tripJob']);

        $this->send($assignment->tripJob, $assignment->carrier, 'cargo_status_updated', [
            'status' => fn () => __("response.natification.cargo_status.{$status->value}"),
        ]);
    }

    /**
     * A Driver applied for one of the Carrier's one-trip jobs.
     */
    public function tripApplicationReceived(CargoTripApplication $application): void
    {
        $application->loadMissing(['job.carrier', 'driver']);

        $this->send($application->job, $application->job?->carrier, 'cargo_trip_application_received', [
            'driver' => $application->driver?->fio ?: __('response.natification.driver'),
        ]);
    }

    public function tripApplicationWithdrawn(CargoTripApplication $application): void
    {
        $application->loadMissing(['job.carrier', 'driver']);

        $this->send($application->job, $application->job?->carrier, 'cargo_trip_application_withdrawn', [
            'driver' => $application->driver?->fio ?: __('response.natification.driver'),
        ]);
    }

    /**
     * @param  string  $outcome  `accepted`, `rejected` (by hand) or `lost`
     *                           (another Driver was accepted)
     */
    public function tripApplicationAnswered(CargoTripApplication $application, string $outcome): void
    {
        $application->loadMissing('job');

        $this->toDriver($application->job, $application->driver_id, "cargo_trip_application_{$outcome}");
    }

    /**
     * @param  iterable<CargoTripApplication>  $applications  the ones still
     *                                                        waiting when it was cancelled
     */
    public function tripJobCancelled(CargoTripJob $tripJob, iterable $applications): void
    {
        foreach ($applications as $application) {
            $this->toDriver($tripJob, $application->driver_id, 'cargo_trip_job_cancelled');
        }
    }

    /** A driver is told through IziDriver (DriverNotifier, internal API D9). */
    private function toDriver(?CargoTripJob $subject, ?int $driverId, string $type): void
    {
        if (! $subject || ! $driverId) {
            return;
        }

        $this->drivers->notify($driverId, new DriverMessage(
            subjectType: $subject->getMorphClass(),
            subjectId: (int) $subject->getKey(),
            type: $type,
            titleKey: "response.natification.{$type}_title",
            messageKey: "response.natification.{$type}_message",
            params: ['cargo' => $this->subjectName($subject)],
        ));
    }

    /**
     * @param  array<string, mixed>  $params  a Closure value is resolved in
     *                                        the recipient's locale
     * @param  string|null  $messageKey  a recipient-specific wording of the
     *                                   same event; `{$type}_message` otherwise
     */
    private function send(?CargoTripJob $subject, ?Model $recipient, string $type, array $params = [], ?string $messageKey = null): void
    {
        if (! $subject || ! $recipient) {
            return;
        }

        $messageKey = 'response.natification.'.($messageKey ?? "{$type}_message");

        // RecipientNotificationService switches the app locale to the
        // recipient's and leaves it there — put it back, or the rest of the
        // acting user's own response comes out in the recipient's language.
        $locale = App::getLocale();

        try {
            App::setLocale($recipient->language ?? 'uz');

            $params = array_map(fn ($value) => $value instanceof Closure ? $value() : $value, $params);

            $this->notifications->notify(
                model: $subject,
                recipient: $recipient,
                titleKey: "response.natification.{$type}_title",
                messageKey: $messageKey,
                notificationMessage: __($messageKey, [
                    'cargo' => $this->subjectName($subject),
                    ...$params,
                ]),
                type: $type,
            );
        } catch (Throwable $e) {
            Log::error('Failed to notify a party about a trip', [
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => $subject->getKey(),
                'recipient_type' => $recipient->getMorphClass(),
                'recipient_id' => $recipient->getKey(),
                'type' => $type,
                'message' => $e->getMessage(),
            ]);
        } finally {
            App::setLocale($locale);
        }
    }

    /** What `:cargo` reads as: the trip job's cargo name, or its id. */
    private function subjectName(CargoTripJob $subject): string
    {
        return $subject->cargo_name ?: ('#'.$subject->getKey());
    }
}
