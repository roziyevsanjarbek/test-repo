<?php

namespace App\Http\Controllers\Api\Driver\Job;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Job\Actions\Driver\GetTopVacancies;
use App\Domain\Job\Models\Vacancy;
use App\Http\Controllers\Controller;
use App\Http\Resources\Job\VacancyCollection;
use App\Http\Resources\Job\VacancyResource;
use Illuminate\Http\Request;

class DriverVacancyController extends Controller
{
    public function index(
        Request $request,
        GetTopVacancies $getTopVacancies,
    ) {
        $vacancies = $getTopVacancies->handle(
            filters: $request->only([
                'search',
                'salary_from',
                'salary_to',
                'currency',
                'employment_type',
                'carrier_name',
                'state',
                'city',
                'published_after',
                'only_favorites',
                'sort_by',
            ]),
            user: $request->user(),
        );

        return $this->responsePagination(
            paginator: $vacancies,
            data: new VacancyCollection($vacancies, true),
        );
    }

    public function show(int $id)
    {
        $user = auth()->user();

        $vacancy = Vacancy::query()
            ->with([
                'carrier.logo',
                'carrier.locations',
                'states:id,name',
                // VacancyResource::my_application — the caller's own only
                'applications' => fn ($q) => $q->where('driver_id', DriverProfile::idOf($user) ?? 0),
            ])
            ->withCount([
                'applications',
                'views',
            ])
            ->when($user, function ($query) use ($user) {
                $query->withExists([
                    'favorites as is_favorite' => function ($query) use ($user) {
                        $query->where('user_type', $user->getMorphClass())
                            ->where('user_id', $user->getKey());
                    },
                ]);
            })
            ->whereKey($id)
            ->where('status', Vacancy::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->first();

        if (! $vacancy) {
            return $this->error('Vacancy not found.', 404);
        }

        if ($user) {
            $vacancy->registerView($user);

            // withCount() requestdan oldin ishlaganligi sababli
            // yangi view'ni response'da ham ko'rsatish uchun +1 qilamiz.
            $vacancy->views_count += 1;
        }

        return $this->success(
            data: new VacancyResource($vacancy)
        );
    }
}