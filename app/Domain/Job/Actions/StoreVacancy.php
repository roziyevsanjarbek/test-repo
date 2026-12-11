<?php

namespace App\Domain\Job\Actions;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Job\Enums\VacancyStatus;
use App\Domain\Job\Models\Vacancy;

class StoreVacancy
{
    public function handle(Carrier $carrier, array $data): Vacancy
    {
         $status = VacancyStatus::from(
            $data['status'] ?? VacancyStatus::STATUS_DRAFT->value
        );
        $stateIds = $data['state_ids'] ?? null;
        unset($data['state_ids']);

        $vacancy = Vacancy::create([
            'carrier_id' => $carrier->id,
            ...$data,
            'min_experience_years' => $data['min_experience_years'] ?? 0,
            'has_trial' => $data['has_trial'] ?? false,
            'status' => $status->value,
            // Only a published vacancy has a publish date; a draft gets one when it is published.
            'published_at' => $status === VacancyStatus::STATUS_PUBLISHED ? now() : null,
        ]);

        if ($stateIds !== null) {
            $vacancy->states()->sync($stateIds);
        }

        return $vacancy->load('states');
    }
}