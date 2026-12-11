<?php

namespace App\Domain\Carrier\Admin;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Carrier\Models\CarrierAccessLog;
use App\Domain\Carrier\Models\CarrierPackage;
use App\Domain\Driver\Models\Vehicle;
use App\Domain\Employee\Models\Employee;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * What a carrier has, for the admin's carrier sheet: its drivers, its trucks
 * and one timeline. Read-only; built from the tables the actions already
 * write, nothing is stored for it. Works the same in IziDriver and in
 * IziCarrier (employees point at DriverProfile, which reads either table).
 */
final class CarrierActivity
{
    /** How many events the timeline holds at most (newest first). */
    public const TIMELINE_LIMIT = 200;

    /** Everyone the carrier employs or employed: working first, then newest. */
    public function employees(Carrier $carrier): array
    {
        return Employee::query()
            ->where('carrier_id', $carrier->id)
            ->with('driver')
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByRaw('started_at IS NULL, started_at DESC')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Employee $e) => [
                'id' => $e->id,
                'driver' => $e->driver ? [
                    'id' => $e->driver->id,
                    'name' => $e->driver->getDisplayName(),
                    'phone' => $e->driver->phone_number,
                ] : null,
                'employee_number' => $e->employee_number,
                'position' => $e->position,
                'employment_type' => $this->value($e->employment_type),
                'status' => $this->value($e->status),
                'source' => $this->value($e->source),
                'started_at' => $this->date($e->started_at),
                'ended_at' => $this->date($e->ended_at),
                'termination_type' => $this->value($e->termination_type),
                'termination_reason' => $e->termination_reason,
            ])
            ->all();
    }

    /** The carrier's trucks and who drives each one now. */
    public function vehicles(Carrier $carrier): array
    {
        return Vehicle::query()
            ->where('carrier_id', $carrier->id)
            ->with(['transportType:id,name', 'activeRental.driver'])
            ->orderBy('plate_number')
            ->get()
            ->map(fn (Vehicle $v) => [
                'id' => $v->id,
                'plate_number' => $v->plate_number,
                'brand' => $v->brand,
                'model' => $v->model,
                'year' => $v->year,
                'type' => $v->transportType?->name,
                'status' => $this->value($v->status),
                'is_available' => (bool) $v->is_available,
                'driver' => $v->activeRental?->driver ? [
                    'id' => $v->activeRental->driver->id,
                    'name' => $v->activeRental->driver->getDisplayName(),
                ] : null,
                'created_at' => $this->time($v->created_at),
            ])
            ->all();
    }

    /**
     * What happened to the carrier, newest first: sign-up, approval, page
     * access changes, drivers hired and gone, trucks added.
     *
     * @return list<array{at: string, type: string}>
     */
    public function timeline(Carrier $carrier): array
    {
        $events = collect();
        $add = function (mixed $at, string $type, array $data = []) use ($events) {
            if ($time = $this->time($at)) {
                $events->push(['at' => $time, 'type' => $type, ...$data]);
            }
        };

        $add($carrier->created_at, 'registered');
        if ($carrier->verified_at) {
            $add($carrier->verified_at, 'approved');
        }

        $this->accessEvents($carrier)->each(fn (array $e) => $add($e['at'], 'access_changed', $e['data']));

        Employee::query()
            ->where('carrier_id', $carrier->id)
            ->with('driver')
            ->latest('id')
            ->limit(self::TIMELINE_LIMIT)
            ->get()
            ->each(function (Employee $e) use ($add) {
                $driver = $e->driver?->getDisplayName();
                $add($e->started_at ?? $e->created_at, 'employee_hired', ['driver' => $driver, 'position' => $e->position]);
                if ($e->ended_at) {
                    $add($e->ended_at, 'employee_left', [
                        'driver' => $driver,
                        'termination_type' => $this->value($e->termination_type),
                        'note' => $e->termination_reason,
                    ]);
                }
            });

        Vehicle::query()
            ->where('carrier_id', $carrier->id)
            ->latest('id')
            ->limit(self::TIMELINE_LIMIT)
            ->get(['id', 'plate_number', 'brand', 'model', 'created_at'])
            ->each(fn (Vehicle $v) => $add($v->created_at, 'vehicle_added', [
                'plate' => $v->plate_number,
                'title' => trim($v->brand.' '.$v->model) ?: null,
            ]));

        return $events->sortByDesc('at')->take(self::TIMELINE_LIMIT)->values()->all();
    }

    /** Page access changes, with package names instead of ids. */
    private function accessEvents(Carrier $carrier): Collection
    {
        $logs = $carrier->accessLogs()->latest('id')->limit(self::TIMELINE_LIMIT)->get();
        $ids = $logs->flatMap(fn (CarrierAccessLog $l) => [$l->before['package_id'] ?? null, $l->after['package_id'] ?? null])
            ->filter()->unique()->values();
        $names = $ids->isEmpty() ? [] : CarrierPackage::query()->whereIn('id', $ids)->pluck('name', 'id')->all();

        return $logs->map(function (CarrierAccessLog $l) use ($names) {
            $before = $l->before ?? [];
            $after = $l->after ?? [];
            $packageChanged = ($before['package_id'] ?? null) !== ($after['package_id'] ?? null);

            return [
                'at' => $l->created_at,
                'data' => [
                    'by' => $l->admin_name,
                    'package' => $packageChanged ? ($names[$after['package_id'] ?? 0] ?? null) : null,
                    'added' => array_values(array_diff($after['features'] ?? [], $before['features'] ?? [])),
                    'removed' => array_values(array_diff($before['features'] ?? [], $after['features'] ?? [])),
                ],
            ];
        });
    }

    private function value(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }

    private function date(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        return ($value instanceof DateTimeInterface ? Carbon::instance($value) : Carbon::parse($value))->format('Y-m-d');
    }

    private function time(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        return ($value instanceof DateTimeInterface ? Carbon::instance($value) : Carbon::parse($value))->toAtomString();
    }
}
