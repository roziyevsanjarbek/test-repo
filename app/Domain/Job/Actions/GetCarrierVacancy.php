<?php

namespace App\Domain\Job\Actions;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Job\Models\Vacancy;
use App\Domain\Job\Support\VacancyFunnel;

class GetCarrierVacancy
{
    public function handle(
        Carrier $carrier,
        int $vacancyId,
    ): Vacancy {
        $vacancy = Vacancy::query()
            ->where('carrier_id', $carrier->id)
            ->with([
                'carrier.logo',
                'carrier.locations',
                'states:id,name',
            ])
            ->withCount([
                'applications',
                'views',
            ])
            ->findOrFail($vacancyId);

        $vacancy->funnel = VacancyFunnel::for([$vacancy->id])[$vacancy->id];

        return $vacancy;
    }
}