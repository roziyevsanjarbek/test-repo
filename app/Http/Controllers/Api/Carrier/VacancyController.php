<?php

namespace App\Http\Controllers\Api\Carrier;

use App\Domain\Job\Enums\VacancyStatus;

use App\Domain\Job\Actions\DeleteCarrierVacancy;
use App\Domain\Job\Actions\GetCarrierVacancies;
use App\Domain\Job\Actions\GetCarrierVacancy;
use App\Domain\Job\Actions\StoreVacancy;
use App\Domain\Job\Actions\UpdateCarrierVacancy;
use App\Domain\Job\Models\Vacancy;
use App\Http\Controllers\Controller;
use App\Http\Requests\Job\StoreVacancyRequest;
use App\Http\Requests\Job\UpdateVacancyRequest;
use App\Http\Resources\Job\VacancyResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VacancyController extends Controller
{
    public function index(
        Request $request,
        GetCarrierVacancies $action
    ) {
        $vacancies = $action->handle(
            $request->user(),
            $request->all()
        );

        return $this->responsePagination(
            $vacancies,
            VacancyResource::collection($vacancies->items()),
        );
    }
    public function store(
        StoreVacancyRequest $request,
        StoreVacancy $action,
    ): JsonResponse {
        $vacancy = $action->handle(
            $request->user('carrier'),
            $request->validated()
        );

        return $this->success(VacancyResource::make($vacancy));
    }
    public function show(
        Vacancy $vacancy,
        GetCarrierVacancy $action
    ) {
        $vacancy = $action->handle(
            request()->user(),
            $vacancy->id
        );

        return $this->success(VacancyResource::make($vacancy));
    }

    public function update(
        UpdateVacancyRequest $request,
        Vacancy $vacancy,
        UpdateCarrierVacancy $action
    ) {
        $vacancy = $action->handle(
            $request->user('carrier'),
            $vacancy->id,
            $request->validated()
        );

        return $this->success(VacancyResource::make($vacancy), 'vacancy_updated');
    }

    public function destroy(
        Vacancy $vacancy,
        DeleteCarrierVacancy $action
    ) {
        $action->handle(
            request()->user(),
            $vacancy->id
        );

        return $this->success(null, 'vacancy_deleted');
    }

    /** Puts a draft (or closed) vacancy in front of drivers. */
    public function publish(Vacancy $vacancy): JsonResponse
    {
        $vacancy = $this->ownVacancy($vacancy);
        $vacancy->update([
            'status' => VacancyStatus::STATUS_PUBLISHED->value,
            'published_at' => $vacancy->published_at ?? now(),
        ]);

        return $this->success(VacancyResource::make($vacancy->fresh()->load('states:id,name')->loadCount(['applications', 'views'])), 'vacancy_published');
    }

    /** Closes a vacancy: drivers no longer see it, its applications stay. */
    public function archive(Vacancy $vacancy): JsonResponse
    {
        $vacancy = $this->ownVacancy($vacancy);
        $vacancy->update(['status' => VacancyStatus::STATUS_CLOSED->value]);

        return $this->success(VacancyResource::make($vacancy->fresh()->load('states:id,name')->loadCount(['applications', 'views'])), 'vacancy_archived');
    }

    private function ownVacancy(Vacancy $vacancy): Vacancy
    {
        abort_if((int) $vacancy->carrier_id !== (int) request()->user('carrier')->id, 404, 'Vacancy not found');

        return $vacancy;
    }
}
