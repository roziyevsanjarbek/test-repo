<?php

namespace App\Http\Controllers\Api\Driver\Job;

use App\Domain\Job\Models\Vacancy;
use App\Domain\Job\Models\VacancyFavorite;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class VacancyFavoriteController extends Controller
{
    public function add(Request $request, int $vacancyId)
    {
        $user = $request->user();

        $vacancy = Vacancy::query()
            ->whereKey($vacancyId)
            ->where('status', Vacancy::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->first();

        if (! $vacancy) {
            return $this->error(
                message: 'Vacancy not found.',
                status: 404,
            );
        }

        $favorite = VacancyFavorite::firstOrCreate([
            'vacancy_id' => $vacancy->id,
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->getKey(),
        ]);

        return $this->success(
            message: $favorite->wasRecentlyCreated
                ? 'Added to favorites.'
                : 'Already in favorites.',
        );
    }

    public function remove(Request $request, int $vacancyId)
    {
        $user = $request->user();

        $deleted = VacancyFavorite::query()
            ->where('vacancy_id', $vacancyId)
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->delete();

        if (! $deleted) {
            return $this->error(
                message: 'Favorite not found.',
                status: 404,
            );
        }

        return $this->success(
            message: 'Removed from favorites.',
        );
    }
}