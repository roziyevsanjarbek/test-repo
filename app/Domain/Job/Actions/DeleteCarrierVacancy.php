<?php

namespace App\Domain\Job\Actions;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Job\Models\Vacancy;

class DeleteCarrierVacancy
{
    public function handle(Carrier $carrier, int $vacancyId): void
    {
        $vacancy = Vacancy::query()
            ->where('carrier_id', $carrier->id)
            ->findOrFail($vacancyId);

        $vacancy->delete();
    }
}