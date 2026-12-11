<?php

namespace App\Domain\Job\Actions;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Job\Enums\VacancyStatus;
use App\Domain\Job\Models\Vacancy;

class UpdateCarrierVacancy
{
    public function handle(Carrier $carrier, int $vacancyId, array $data): Vacancy
    {
        $vacancy = Vacancy::query()
            ->where('carrier_id', $carrier->id)
            ->findOrFail($vacancyId);

        $newStatus = isset($data['status'])
            ? VacancyStatus::from($data['status'])
            : VacancyStatus::from($vacancy->status->value ?? $vacancy->status);

        // absent: provinces stay as they are; null or []: cleared
        $syncStates = array_key_exists('state_ids', $data);
        $stateIds = $data['state_ids'] ?? [];
        unset($data['state_ids']);

        if (array_key_exists('min_experience_years', $data)) {
            $data['min_experience_years'] ??= 0;
        }

        $vacancy->fill($data);
        $vacancy->status = $newStatus->value;

        if ($newStatus === VacancyStatus::STATUS_PUBLISHED) {
            $vacancy->published_at ??= now();
        } else {
            $vacancy->published_at = null;
        }

        $vacancy->save();

        if ($syncStates) {
            $vacancy->states()->sync($stateIds);
        }

        return $vacancy->load(['carrier', 'states']);
    }
}