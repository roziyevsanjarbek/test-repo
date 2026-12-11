<?php

namespace App\Domain\Job\Actions\Application;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Job\Support\ApplicationGuard;
use App\Exceptions\ApiException;

/**
 * The driver accepts the offer (and becomes the carrier's employee) or turns
 * it down (the application ends as rejected, with the driver's reason).
 */
class RespondToOfferAction
{
    public function __construct(
        private readonly HireFromApplicationAction $hire,
        private readonly MoveApplicationAction $move,
    ) {}

    public function execute(VacancyApplication $application, DriverProfile $driver, bool $accept, ?string $note = null): VacancyApplication
    {
        ApplicationGuard::driverOwns($application, $driver);

        if ($application->status !== VacancyApplicationStatus::OFFER) {
            throw new ApiException('response.vacancy_application.no_open_offer', [], 422);
        }

        if ($application->offer_expires_at?->isPast()) {
            throw new ApiException('response.vacancy_application.offer_expired', [], 422);
        }

        if (! $accept) {
            return $this->move->execute($application, VacancyApplicationStatus::REJECTED, $driver, $note, [
                'rejection_reason' => $note,
                'offer_responded_at' => now(),
            ]);
        }

        $this->hire->execute($application, $driver, [], $note, ['offer_responded_at' => now()]);

        return $application->fresh(['vacancy', 'driver']);
    }
}
