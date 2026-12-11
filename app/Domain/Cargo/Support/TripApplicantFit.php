<?php

namespace App\Domain\Cargo\Support;

use App\Contracts\Drivers\DriverDirectory;
use App\Domain\Cargo\Enums\CargoAssignmentStatus;
use App\Domain\Cargo\Models\CargoAssignment;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Cargo\Models\Location;
use App\Support\Geo;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * How well each applicant fits one trip, so the carrier picks a driver
 * without opening every profile:
 *
 *   transport   — can they drive this kind of truck (their resume's
 *                 transport types); null when the trip or the resume
 *                 does not say;
 *   busy        — another active trip whose dates overlap this one; only
 *                 the dates and whether it is the carrier's own trip, never
 *                 another carrier's route;
 *   distance_km — from their last reported position to the loading point;
 *                 null without a fresh position or without coordinates.
 *
 * Unknown stays null: the carrier sees "not stated", never a guess.
 */
class TripApplicantFit
{
    /** A position older than this says nothing about where the driver is now. */
    public const POSITION_MAX_AGE_DAYS = 3;

    /** A trip without an unloading date is taken to last this long. */
    public const DEFAULT_TRIP_HOURS = 24;

    /** Each position is a call to IziDriver: locate at most this many applicants per list. */
    public const MAX_POSITIONS = 30;

    private const ACTIVE = [CargoAssignmentStatus::ASSIGNED, CargoAssignmentStatus::ACCEPTED, CargoAssignmentStatus::STARTED];

    public function __construct(private readonly DriverDirectory $drivers) {}

    /**
     * @param  int[]  $driverIds  everyone on the page
     * @param  int[]  $locate  the ones worth a position lookup (the waiting applicants)
     * @return array<int, array{transport: ?bool, busy: ?array{own: bool, loading_at: ?string, unloading_at: ?string}, distance_km: ?int, position_at: ?string}>
     */
    public function forJob(CargoTripJob $job, array $driverIds, array $locate = []): array
    {
        $driverIds = array_values(array_unique(array_map('intval', $driverIds)));
        if ($driverIds === []) {
            return [];
        }

        $transport = $this->transport($job, $driverIds);
        $busy = $this->busy($job, $driverIds);
        $distance = $this->distance($job, array_slice(array_values(array_intersect(array_map('intval', $locate), $driverIds)), 0, self::MAX_POSITIONS));

        $out = [];
        foreach ($driverIds as $id) {
            $out[$id] = [
                'transport' => $transport[$id] ?? null,
                'busy' => $busy[$id] ?? null,
                'distance_km' => $distance[$id]['km'] ?? null,
                'position_at' => $distance[$id]['at'] ?? null,
            ];
        }

        return $out;
    }

    /** @return array<int, bool> */
    private function transport(CargoTripJob $job, array $driverIds): array
    {
        if (! $job->transport_type_id) {
            return [];
        }

        try {
            $resumes = $this->drivers->resumes($driverIds);
        } catch (Throwable $e) {
            Log::warning('Trip applicant fit: resumes unavailable', ['trip_job_id' => $job->id, 'error' => $e->getMessage()]);

            return [];
        }

        $out = [];
        foreach ($resumes as $driverId => $resume) {
            $types = array_map('intval', array_column((array) ($resume->rendered['transport_types'] ?? []), 'id'));
            if ($types !== []) {
                $out[(int) $driverId] = in_array((int) $job->transport_type_id, $types, true);
            }
        }

        return $out;
    }

    /** @return array<int, array{own: bool, loading_at: ?string, unloading_at: ?string}> */
    private function busy(CargoTripJob $job, array $driverIds): array
    {
        $window = self::window($job->loading_at, $job->unloading_at);

        $assignments = CargoAssignment::query()
            ->whereIn('driver_id', $driverIds)
            ->whereIn('status', array_map(fn (CargoAssignmentStatus $s) => $s->value, self::ACTIVE))
            ->where(fn ($q) => $q->whereNull('cargo_trip_job_id')->orWhere('cargo_trip_job_id', '!=', $job->id))
            ->with('tripJob:id,loading_at,unloading_at')
            ->get(['id', 'driver_id', 'carrier_id', 'cargo_trip_job_id', 'status']);

        $out = [];
        foreach ($assignments as $assignment) {
            $other = $assignment->tripJob;
            $otherWindow = self::window($other?->loading_at, $other?->unloading_at, $assignment->status === CargoAssignmentStatus::STARTED);
            if (! self::overlaps($window, $otherWindow)) {
                continue;
            }
            $out[(int) $assignment->driver_id] ??= [
                'own' => (string) $assignment->carrier_id === (string) $job->carrier_id,
                'loading_at' => $other?->loading_at?->toIso8601String(),
                'unloading_at' => $other?->unloading_at?->toIso8601String(),
            ];
        }

        return $out;
    }

    /** @return array<int, array{km: int, at: ?string}> */
    private function distance(CargoTripJob $job, array $driverIds): array
    {
        $origin = self::coordinates($job->fromLocation);
        if ($origin === null || $driverIds === []) {
            return [];
        }

        $out = [];
        foreach ($driverIds as $driverId) {
            try {
                $position = $this->drivers->latestPosition($driverId);
            } catch (Throwable $e) {
                Log::warning('Trip applicant fit: positions unavailable', ['trip_job_id' => $job->id, 'error' => $e->getMessage()]);

                break; // IziDriver is down: don't wait for it once per applicant
            }
            if ($position === null || ! self::fresh($position->recordedAt)) {
                continue;
            }
            $out[$driverId] = [
                'km' => (int) round(Geo::distanceKm($position->latitude, $position->longitude, $origin[0], $origin[1])),
                'at' => $position->recordedAt?->toIso8601String(),
            ];
        }

        return $out;
    }

    /**
     * The time a trip takes up. Without a loading date it is open-ended (null
     * bounds): an undated trip may clash with anything. A started trip lasts
     * at least until now, even past its planned unloading.
     *
     * @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable}
     */
    public static function window(?CarbonInterface $loading, ?CarbonInterface $unloading, bool $started = false): array
    {
        if ($loading === null) {
            return [null, null];
        }
        $from = CarbonImmutable::instance($loading);
        $to = $unloading ? CarbonImmutable::instance($unloading) : $from->addHours(self::DEFAULT_TRIP_HOURS);
        if ($to->lessThan($from)) {
            $to = $from->addHours(self::DEFAULT_TRIP_HOURS);
        }
        if ($started && $to->isPast()) {
            $to = CarbonImmutable::now();
        }

        return [$from, $to];
    }

    /** @param  array{0: ?CarbonImmutable, 1: ?CarbonImmutable}  $a */
    public static function overlaps(array $a, array $b): bool
    {
        if ($a[0] === null || $b[0] === null) {
            return true;
        }

        return $a[0]->lessThanOrEqualTo($b[1]) && $b[0]->lessThanOrEqualTo($a[1]);
    }

    public static function fresh(?CarbonInterface $recordedAt): bool
    {
        return $recordedAt !== null && $recordedAt->greaterThanOrEqualTo(now()->subDays(self::POSITION_MAX_AGE_DAYS));
    }

    /** @return array{0: float, 1: float}|null the point itself, else its city */
    private static function coordinates(?Location $location): ?array
    {
        if ($location === null) {
            return null;
        }
        if ($location->latitude !== null && $location->longitude !== null) {
            return [(float) $location->latitude, (float) $location->longitude];
        }
        $city = $location->city;
        if ($city !== null && $city->latitude !== null && $city->longitude !== null) {
            return [(float) $city->latitude, (float) $city->longitude];
        }

        return null;
    }
}
