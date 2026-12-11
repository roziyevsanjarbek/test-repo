<?php

namespace App\Domain\Driver\Support;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Enums\ServiceType;
use App\Domain\Driver\Enums\VehicleStatus;
use App\Domain\Driver\Models\Vehicle;
use App\Domain\Driver\Models\VehicleServiceRecord;
use Illuminate\Support\Collection;

/**
 * Where each vehicle stands: the latest oil change, tire change and
 * inspection with how far the next one is, and whether it is in repair.
 *
 * "Due" uses the record's own next_due_km / next_due_date, whichever comes
 * first. Kilometres left are counted from the vehicle's current mileage,
 * which the carrier keeps up by hand (or a newer service record raises).
 */
class VehicleServiceSummary
{
    public const SOON_KM = 500;

    public const SOON_DAYS = 14;

    private const RECURRING = [ServiceType::OIL_CHANGE, ServiceType::TIRE_CHANGE, ServiceType::INSPECTION];

    /**
     * @param  Collection<int, Vehicle>  $vehicles
     * @return array<int, array> vehicle id => summary
     */
    public function forVehicles(Collection $vehicles): array
    {
        if ($vehicles->isEmpty()) {
            return [];
        }

        $records = VehicleServiceRecord::query()
            ->whereIn('vehicle_id', $vehicles->pluck('id'))
            ->whereIn('type', [...self::RECURRING, ServiceType::REPAIR])
            ->orderByDesc('performed_at')
            ->orderByDesc('id')
            ->get(['id', 'vehicle_id', 'type', 'performed_at', 'completed_at', 'mileage_km', 'next_due_km', 'next_due_date', 'service_place'])
            ->groupBy('vehicle_id');

        return $vehicles
            ->mapWithKeys(fn (Vehicle $vehicle) => [$vehicle->id => $this->summarize($vehicle, $records->get($vehicle->id, collect()))])
            ->all();
    }

    public function forVehicle(Vehicle $vehicle): array
    {
        return $this->forVehicles(collect([$vehicle]))[$vehicle->id];
    }

    /**
     * Every overdue or soon-due job across the carrier's working fleet,
     * worst first, plus the vehicles in repair right now.
     *
     * @return array{due: list<array>, in_repair: list<array>}
     */
    public function attention(Carrier $carrier): array
    {
        $vehicles = Vehicle::query()
            ->where('carrier_id', $carrier->getKey())
            ->where('status', '!=', VehicleStatus::SOLD)
            ->get(['id', 'plate_number', 'brand', 'model', 'mileage', 'status']);

        $due = [];
        $inRepair = [];
        foreach ($this->forVehicles($vehicles) as $id => $summary) {
            $vehicle = $vehicles->firstWhere('id', $id);
            $card = ['id' => $vehicle->id, 'plate_number' => $vehicle->plate_number, 'brand' => $vehicle->brand, 'model' => $vehicle->model];

            foreach (self::RECURRING as $type) {
                $entry = $summary[$type->value];
                if ($entry && in_array($entry['due'], ['overdue', 'soon'], true)) {
                    $due[] = ['vehicle' => $card, 'type' => $type->value, ...$entry];
                }
            }
            if ($summary['repair']['open']) {
                $inRepair[] = ['vehicle' => $card, ...$summary['repair']['open']];
            }
        }

        usort($due, fn ($a, $b) => [$a['due'] === 'overdue' ? 0 : 1, $a['days_left'] ?? PHP_INT_MAX, $a['km_left'] ?? PHP_INT_MAX]
            <=> [$b['due'] === 'overdue' ? 0 : 1, $b['days_left'] ?? PHP_INT_MAX, $b['km_left'] ?? PHP_INT_MAX]);
        usort($inRepair, fn ($a, $b) => $b['days'] <=> $a['days']);

        return ['due' => $due, 'in_repair' => $inRepair];
    }

    private function summarize(Vehicle $vehicle, Collection $records): array
    {
        $summary = [];
        foreach (self::RECURRING as $type) {
            $latest = $records->first(fn (VehicleServiceRecord $r) => $r->type === $type);
            $summary[$type->value] = $latest ? $this->entry($latest, $vehicle) : null;
        }

        $open = $records->first(fn (VehicleServiceRecord $r) => $r->isOpenRepair());
        $last = $records->first(fn (VehicleServiceRecord $r) => $r->type === ServiceType::REPAIR && $r->completed_at !== null);
        $summary['repair'] = [
            'open' => $open ? [
                'id' => $open->id,
                'performed_at' => $open->performed_at->toDateString(),
                'days' => (int) $open->performed_at->diffInDays(today()),
                'service_place' => $open->service_place,
            ] : null,
            'last' => $last ? [
                'id' => $last->id,
                'performed_at' => $last->performed_at->toDateString(),
                'completed_at' => $last->completed_at->toDateString(),
            ] : null,
        ];

        $statuses = collect(self::RECURRING)->map(fn ($t) => $summary[$t->value]['due'] ?? null);
        $summary['attention'] = $statuses->contains('overdue') ? 'overdue' : ($statuses->contains('soon') ? 'soon' : null);

        return $summary;
    }

    private function entry(VehicleServiceRecord $record, Vehicle $vehicle): array
    {
        $mileage = $vehicle->mileage !== null ? (int) $vehicle->mileage : null;
        $kmLeft = $record->next_due_km !== null && $mileage !== null ? $record->next_due_km - $mileage : null;
        $daysLeft = $record->next_due_date !== null ? (int) today()->diffInDays($record->next_due_date, false) : null;

        return [
            'id' => $record->id,
            'performed_at' => $record->performed_at->toDateString(),
            'days_ago' => (int) $record->performed_at->diffInDays(today()),
            'mileage_km' => $record->mileage_km,
            'km_since' => $record->mileage_km !== null && $mileage !== null ? max(0, $mileage - $record->mileage_km) : null,
            'next_due_km' => $record->next_due_km,
            'next_due_date' => $record->next_due_date?->toDateString(),
            'km_left' => $kmLeft,
            'days_left' => $daysLeft,
            'due' => $this->due($record, $kmLeft, $daysLeft),
        ];
    }

    /** overdue | soon | ok, or null when the record sets no next date or mileage. */
    private function due(VehicleServiceRecord $record, ?int $kmLeft, ?int $daysLeft): ?string
    {
        if ($record->next_due_km === null && $record->next_due_date === null) {
            return null;
        }
        if (($kmLeft !== null && $kmLeft <= 0) || ($daysLeft !== null && $daysLeft < 0)) {
            return 'overdue';
        }
        if (($kmLeft !== null && $kmLeft <= self::SOON_KM) || ($daysLeft !== null && $daysLeft <= self::SOON_DAYS)) {
            return 'soon';
        }

        return 'ok';
    }
}
