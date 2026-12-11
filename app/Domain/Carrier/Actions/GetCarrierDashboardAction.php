<?php

namespace App\Domain\Carrier\Actions;

use App\Domain\Cargo\Enums\CargoAssignmentStatus;
use App\Domain\Cargo\Enums\CargoOperationalStatus;
use App\Domain\Cargo\Enums\CargoTripApplicationStatus;
use App\Domain\Cargo\Enums\CargoTripJobStatus;
use App\Domain\Cargo\Models\CargoAssignment;
use App\Domain\Cargo\Models\CargoStatusHistory;
use App\Domain\Cargo\Models\CargoTripApplication;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Cargo\Models\Location;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Enums\VehicleStatus;
use App\Domain\Driver\Models\Vehicle;
use App\Domain\Driver\Support\VehicleServiceSummary;
use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\Vacancy;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\TruckMarket\Enums\ListingStatus;
use App\Models\TransportOffer;
use App\Models\TransportOfferRequest;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Everything the carrier's home page shows, in one round trip: trips and
 * fleet and drivers, hiring, own market listings and the things
 * waiting on the carrier.
 *
 * "Finished" trip = not cancelled and either `completed` or past the
 * `delivered` tracking step. Many trips stop at `delivered` and never get
 * the extra `completed` step, so counting only `completed` would hide them.
 */
class GetCarrierDashboardAction
{
    public const PERIODS = [7, 30, 90];

    private const TREND_WEEKS = 12;

    private const ACTIVE = [
        CargoAssignmentStatus::ASSIGNED,
        CargoAssignmentStatus::ACCEPTED,
        CargoAssignmentStatus::STARTED,
    ];

    /** Tracking steps folded into the five stages the dashboard draws. */
    private const STAGES = [
        'assigned' => 0, 'going_to_pickup' => 0, 'arrived_at_pickup' => 0, 'documents_collected' => 0,
        'loaded' => 1,
        'departed' => 2, 'border_waiting' => 2, 'border_control' => 2, 'border_crossed' => 2,
        'arrived_at_destination' => 3, 'unloading' => 3,
        'delivered' => 4, 'completed' => 4,
    ];

    public function __construct(
        private readonly ReviewRepositoryInterface $reviews,
        private readonly VehicleServiceSummary $service,
    ) {}

    public function execute(Carrier $carrier, int $days = 30): array
    {
        $now = now();
        $since = $now->copy()->subDays($days);
        $prevSince = $since->copy()->subDays($days);
        $trendSince = $now->copy()->startOfWeek()->subWeeks(self::TREND_WEEKS - 1);

        $finished = $this->finishedTrips($carrier, $prevSince->lt($trendSince) ? $prevSince : $trendSince);
        $current = $finished->filter(fn (array $t) => $t['finished_at']->gte($since));
        $previous = $finished->filter(fn (array $t) => $t['finished_at']->gte($prevSince) && $t['finished_at']->lt($since));

        $active = $this->onTheRoad($carrier)->get(['id', 'status', 'driver_id', 'vehicle_id']);

        $rating = $this->reviews->computeSummaryForReviewee($carrier);
        $unanswered = $this->reviews->unansweredCountForReviewee($carrier);
        $hiring = $this->hiring($carrier, $since);
        $market = $this->market($carrier);
        $service = $this->service->attention($carrier);

        return [
            'period' => ['days' => $days, 'from' => $since->toDateString(), 'to' => $now->toDateString()],
            'trips' => [
                'active' => $active->count(),
                'in_transit' => $active->where('status', CargoAssignmentStatus::STARTED)->count(),
                'awaiting_confirmation' => $active->where('status', CargoAssignmentStatus::ASSIGNED)->count(),
                'needs_driver' => $active->whereNull('driver_id')->count(),
                'finished' => $current->count(),
                'finished_prev' => $previous->count(),
            ],
            'rating' => [...$rating, 'unanswered' => $unanswered],
            'trend' => $this->trend($finished, $trendSince),
            'active_trips' => $this->activeTrips($carrier),
            'fleet' => $this->fleet($carrier, $active),
            'hiring' => $hiring,
            'market' => $market,
            'attention' => [
                'trips_to_confirm' => $active->where('status', CargoAssignmentStatus::ASSIGNED)->count(),
                'trips_without_driver' => $active->whereNull('driver_id')->count(),
                'new_applications' => $hiring['new'],
                'late_applications' => $hiring['late'],
                'trip_applications' => $market['trip_applications_pending'],
                'transport_requests' => $market['transport_requests_pending'],
                'reviews_unanswered' => $unanswered,
                // Service log: jobs past their next date/mileage, jobs within 500 km / 14 days, vehicles in the workshop.
                'service_overdue' => collect($service['due'])->where('due', 'overdue')->count(),
                'service_soon' => collect($service['due'])->where('due', 'soon')->count(),
                'vehicles_in_repair' => count($service['in_repair']),
            ],
        ];
    }

    /** Active trips not yet handed over — once `delivered`, a trip counts as finished instead. */
    private function onTheRoad(Carrier $carrier): Builder
    {
        return CargoAssignment::query()
            ->where('carrier_id', $carrier->getKey())
            ->whereIn('status', self::ACTIVE)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('cargo_status_logs as l')
                ->whereColumn('l.cargo_assignment_id', 'cargo_assignments.id')
                ->whereIn('l.status', [CargoOperationalStatus::DELIVERED->value, CargoOperationalStatus::COMPLETED->value]));
    }

    /**
     * @return Collection<int, array{finished_at: Carbon}>
     */
    private function finishedTrips(Carrier $carrier, Carbon $since): Collection
    {
        $finishedAt = 'COALESCE(cargo_assignments.completed_at, (SELECT MAX(l.occurred_at) FROM cargo_status_logs l'
            ." WHERE l.cargo_assignment_id = cargo_assignments.id AND l.status IN ('delivered', 'completed')))";

        return CargoAssignment::query()
            ->where('carrier_id', $carrier->getKey())
            ->where('status', '!=', CargoAssignmentStatus::CANCELLED)
            ->whereRaw("$finishedAt >= ?", [$since])
            ->select(['cargo_assignments.id'])
            ->selectRaw("$finishedAt as finished_at")
            ->get()
            ->map(fn (CargoAssignment $a) => ['finished_at' => Carbon::parse($a->getAttribute('finished_at'))]);
    }

    /** Twelve weeks of finished trips, oldest first. */
    private function trend(Collection $finished, Carbon $since): array
    {
        $week = fn (?Carbon $at) => $at?->copy()->startOfWeek()->toDateString();

        return [
            'weeks' => collect(range(0, self::TREND_WEEKS - 1))->map(function (int $i) use ($since, $finished, $week) {
                $start = $since->copy()->addWeeks($i)->toDateString();

                return [
                    'week' => $start,
                    'trips' => $finished->filter(fn (array $t) => $week($t['finished_at']) === $start)->count(),
                ];
            })->all(),
        ];
    }

    /** The trips on the road right now, most recently moved first. */
    private function activeTrips(Carrier $carrier): array
    {
        $place = ['country', 'city', 'state'];
        $trips = $this->onTheRoad($carrier)
            ->with([
                'driver', 'vehicle', 'tripJob.payCurrency',
                ...array_map(fn ($r) => "tripJob.fromLocation.$r", $place),
                ...array_map(fn ($r) => "tripJob.toLocation.$r", $place),
            ])
            ->latest('updated_at')
            ->limit(6)
            ->get();

        $steps = CargoStatusHistory::query()
            ->whereIn('cargo_assignment_id', $trips->pluck('id'))
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get(['cargo_assignment_id', 'status', 'occurred_at'])
            ->keyBy('cargo_assignment_id');

        return $trips->map(function (CargoAssignment $a) use ($steps) {
            $step = $steps[$a->id] ?? null;
            $status = $step?->status->value ?? CargoOperationalStatus::ASSIGNED->value;
            $price = $a->tripJob ? ['amount' => (float) $a->tripJob->pay_amount, 'currency' => $a->tripJob->payCurrency?->code] : null;

            return [
                'id' => $a->id,
                'status' => $a->status->value,
                'step' => $status,
                'stage' => self::STAGES[$status] ?? 0,
                'step_at' => $step?->occurred_at?->format('Y-m-d H:i:s'),
                'from' => $this->place($a->routeFrom()),
                'to' => $this->place($a->routeTo()),
                'loading_at' => $a->tripJob?->loading_at?->format('Y-m-d'),
                'unloading_at' => $a->tripJob?->unloading_at?->format('Y-m-d'),
                'driver' => $a->driver ? ['id' => $a->driver->id, 'name' => $a->driver->fio] : null,
                'plate_number' => $a->vehicle?->plate_number,
                'price' => $price,
            ];
        })->values()->all();
    }

    private function place(?Location $l): ?array
    {
        return $l ? [
            'city' => $l->city?->name ?? $l->state?->name,
            'country' => $l->country?->name,
        ] : null;
    }

    private function fleet(Carrier $carrier, Collection $active): array
    {
        $vehicles = Vehicle::query()->where('carrier_id', $carrier->getKey())
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $employees = Employee::query()->where('carrier_id', $carrier->getKey())
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $busyDrivers = $active->pluck('driver_id')->filter()->unique();

        return [
            'vehicles' => [
                ...collect(VehicleStatus::cases())->mapWithKeys(fn (VehicleStatus $s) => [$s->value => (int) ($vehicles[$s->value] ?? 0)]),
                'total' => (int) $vehicles->sum(),
                'on_trip' => $active->pluck('vehicle_id')->filter()->unique()->count(),
            ],
            'drivers' => [
                ...collect(EmployeeStatus::cases())->mapWithKeys(fn (EmployeeStatus $s) => [$s->value => (int) ($employees[$s->value] ?? 0)]),
                'on_trip' => $busyDrivers->isEmpty() ? 0 : Employee::query()
                    ->where('carrier_id', $carrier->getKey())
                    ->where('status', EmployeeStatus::ACTIVE)
                    ->whereIn('driver_id', $busyDrivers)
                    ->distinct()
                    ->count('driver_id'),
            ],
        ];
    }

    private function hiring(Carrier $carrier, Carbon $since): array
    {
        $applications = fn () => VacancyApplication::query()
            ->whereHas('vacancy', fn (Builder $q) => $q->where('carrier_id', $carrier->getKey()));

        $byStatus = $applications()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'vacancies_published' => Vacancy::query()->where('carrier_id', $carrier->getKey())->where('status', Vacancy::STATUS_PUBLISHED)->count(),
            'new' => (int) ($byStatus[VacancyApplicationStatus::PENDING->value] ?? 0),
            'late' => $applications()->late()->count(),
            'received' => $applications()->whereRaw('COALESCE(applied_at, created_at) >= ?', [$since])->count(),
            'hired' => $applications()->where('status', VacancyApplicationStatus::HIRED)->where('status_changed_at', '>=', $since)->count(),
            'funnel' => collect(VacancyApplicationStatus::pipeline())
                ->map(fn (VacancyApplicationStatus $s) => ['status' => $s->value, 'count' => (int) ($byStatus[$s->value] ?? 0)])
                ->all(),
        ];
    }

    private function market(Carrier $carrier): array
    {
        $transportOffers = TransportOffer::query()
            ->where('postable_type', $carrier->getMorphClass())
            ->where('postable_id', $carrier->getKey());

        return [
            'transport_offers_active' => (clone $transportOffers)->where('status', 'active')->count(),
            'transport_requests_pending' => TransportOfferRequest::query()
                ->whereIn('transport_offer_id', (clone $transportOffers)->select('id'))
                ->where('status', 'pending')
                ->count(),
            'truck_listings_active' => $carrier->truckListings()->where('status', ListingStatus::ACTIVE)->count(),
            'trip_jobs_published' => CargoTripJob::query()->where('carrier_id', $carrier->getKey())->where('status', CargoTripJobStatus::PUBLISHED)->count(),
            'trip_applications_pending' => CargoTripApplication::query()
                ->whereHas('job', fn (Builder $q) => $q->where('carrier_id', $carrier->getKey()))
                ->where('status', CargoTripApplicationStatus::PENDING)
                ->count(),
        ];
    }
}
