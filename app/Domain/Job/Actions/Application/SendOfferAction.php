<?php

namespace App\Domain\Job\Actions\Application;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Job\Support\ApplicationGuard;
use App\Domain\Job\Support\VacancyNotifier;

/**
 * Sends the job offer, or replaces an offer the driver has not answered yet.
 * A driver still employed elsewhere can be offered the job; the carrier sees
 * a warning (ApplicationGuard::employedElsewhere) instead of a refusal.
 */
class SendOfferAction
{
    public function __construct(
        private readonly MoveApplicationAction $move,
        private readonly VacancyNotifier $notifier,
    ) {}

    /**
     * @param  array{salary?: float|int|string|null, currency?: string|null, pay_period?: string|null,
     *     start_date?: mixed, expires_at?: mixed, note?: string|null}  $offer
     */
    public function execute(VacancyApplication $application, Carrier $carrier, array $offer): VacancyApplication
    {
        ApplicationGuard::carrierOwns($application, $carrier);
        ApplicationGuard::active($application);

        $attributes = [
            'offer_salary' => $offer['salary'] ?? null,
            'offer_currency' => $offer['currency'] ?? null,
            'offer_pay_period' => $offer['pay_period'] ?? null,
            'offer_start_date' => $offer['start_date'] ?? null,
            'offer_expires_at' => $offer['expires_at'] ?? null,
            'offer_note' => $offer['note'] ?? null,
            'offer_responded_at' => null,
        ];

        if ($application->status === VacancyApplicationStatus::OFFER) {
            $application->update($attributes);
            $this->notifier->offerUpdated($application);

            return $application->fresh(['vacancy', 'driver']);
        }

        return $this->move->execute($application, VacancyApplicationStatus::OFFER, $carrier, null, $attributes);
    }
}
