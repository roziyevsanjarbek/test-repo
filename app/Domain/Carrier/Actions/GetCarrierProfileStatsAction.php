<?php

namespace App\Domain\Carrier\Actions;

use App\Domain\Cargo\Enums\CargoAssignmentStatus;
use App\Domain\Cargo\Models\CargoAssignment;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Enums\VehicleStatus;
use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Job\Enums\VacancyStatus;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Database\Query\Builder;

/**
 * The all-time numbers on the carrier's profile page. "Finished" trips use
 * the dashboard's rule: not cancelled, and completed or past `delivered`.
 */
class GetCarrierProfileStatsAction
{
    public function __construct(private readonly ReviewRepositoryInterface $reviews) {}

    public function execute(Carrier $carrier): array
    {
        $rating = $this->reviews->computeSummaryForReviewee($carrier);

        return [
            'vehicles' => $carrier->vehicles()->where('status', '!=', VehicleStatus::SOLD)->count(),
            'drivers' => $carrier->employees()->where('status', EmployeeStatus::ACTIVE)->count(),
            'trips_finished' => CargoAssignment::query()
                ->where('carrier_id', $carrier->getKey())
                ->where('status', '!=', CargoAssignmentStatus::CANCELLED)
                ->where(fn ($q) => $q
                    ->where('status', CargoAssignmentStatus::COMPLETED)
                    ->orWhereExists(fn (Builder $log) => $log->selectRaw('1')
                        ->from('cargo_status_logs as l')
                        ->whereColumn('l.cargo_assignment_id', 'cargo_assignments.id')
                        ->whereIn('l.status', ['delivered', 'completed'])))
                ->count(),
            'vacancies_published' => $carrier->vacancies()->where('status', VacancyStatus::STATUS_PUBLISHED)->count(),
            'rating' => $rating['average'],
            'reviews' => $rating['count'],
            'member_since' => $carrier->created_at?->toDateString(),
        ];
    }
}
