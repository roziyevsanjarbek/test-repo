<?php

namespace App\Domain\Carrier\Support;

use App\Domain\Employee\Enums\TerminationType;
use App\Domain\Employee\Models\Employee;
use App\Models\Review;
use Carbon\CarbonImmutable;

/**
 * A one-line picture of several drivers' work history at once, so a carrier
 * can scan a long list of applicants without opening each one: how many
 * workplaces, total months, how often fired, and what employers rated them.
 * Same data as DriverHistoryController, counted in two queries.
 */
class DriverHistorySummary
{
    /**
     * @param  int[]  $driverIds
     * @return array<int, array{workplaces:int, months:int, fired:int, employer_rating:?float, employer_reviews:int, employed_now:bool}>
     */
    public function forDrivers(array $driverIds): array
    {
        $driverIds = array_values(array_unique(array_map('intval', $driverIds)));
        if (! $driverIds) {
            return [];
        }

        $employments = Employee::query()
            ->withTrashed()
            ->whereIn('driver_id', $driverIds)
            ->get(['id', 'driver_id', 'carrier_id', 'status', 'started_at', 'ended_at', 'termination_type']);

        $reviews = Review::query()
            ->where('reviewable_type', (new Employee)->getMorphClass())
            ->whereIn('reviewable_id', $employments->pluck('id'))
            ->where('reviewee_type', 'driver')
            ->whereIn('reviewee_id', $driverIds)
            ->where('is_visible', true)
            ->get(['reviewee_id', 'rating']);

        $now = CarbonImmutable::now();
        $out = [];

        foreach ($driverIds as $id) {
            $mine = $employments->where('driver_id', $id);
            $rated = $reviews->where('reviewee_id', $id);

            $months = $mine->sum(function (Employee $e) use ($now) {
                if (! $e->started_at) {
                    return 0;
                }
                $end = $e->ended_at ?? $now;

                return max(0, (int) $e->started_at->diffInMonths($end));
            });

            $out[$id] = [
                'workplaces' => $mine->pluck('carrier_id')->unique()->count(),
                'months' => (int) $months,
                'fired' => $mine->filter(fn (Employee $e) => $e->termination_type === TerminationType::FIRED)->count(),
                'employer_rating' => $rated->isNotEmpty() ? round((float) $rated->avg('rating'), 1) : null,
                'employer_reviews' => $rated->count(),
                'employed_now' => $mine->contains(fn (Employee $e) => $e->status?->value === 'active' && ! $e->trashed()),
            ];
        }

        return $out;
    }
}
