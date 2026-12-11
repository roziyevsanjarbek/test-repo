<?php

namespace App\Domain\Driver\Actions;

use App\Domain\Driver\Enums\ServiceType;
use App\Domain\Driver\Enums\VehicleStatus;
use App\Domain\Driver\Models\Vehicle;
use App\Domain\Driver\Models\VehicleServiceRecord;
use App\Exceptions\ApiException;
use App\Infrastructure\Storage\FileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Writes the service log and keeps the vehicle in step with it:
 * - an open repair (no `completed_at`) puts the vehicle in `repair`, which
 *   blocks giving it to a driver or a trip; closing or deleting the last
 *   open repair puts it back to `active`;
 * - a record with a higher mileage than the vehicle's raises the vehicle's.
 * A sold vehicle can't go into repair, and one vehicle has at most one
 * open repair at a time.
 */
class VehicleServiceRecordAction
{
    private const FILES_DIR = 'vehicle-service';

    public function __construct(private readonly FileStorage $storage) {}

    /** @param list<UploadedFile> $files */
    public function create(Vehicle $vehicle, array $data, array $files = []): VehicleServiceRecord
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($vehicle, $data, $files, &$stored) {
                $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($vehicle->getKey());

                $record = new VehicleServiceRecord([
                    ...$this->attributes($data),
                    'vehicle_id' => $vehicle->id,
                    'carrier_id' => $vehicle->carrier_id,
                    'type' => $data['type'],
                ]);
                $this->guardRepair($vehicle, $record);
                $record->save();

                $this->saveItems($record, $data['items'] ?? []);
                foreach ($files as $file) {
                    $stored[] = $this->attach($record, $file);
                }
                $this->syncVehicle($vehicle, $record);

                return $record;
            });
        } catch (\Throwable $e) {
            // Nothing was saved, so files written before the failure are orphans.
            foreach ($stored as $path) {
                $this->storage->delete($path);
            }
            throw $e;
        }
    }

    public function update(VehicleServiceRecord $record, array $data): VehicleServiceRecord
    {
        return DB::transaction(function () use ($record, $data) {
            $vehicle = Vehicle::withTrashed()->lockForUpdate()->findOrFail($record->vehicle_id);

            $record->fill($this->attributes($data));
            $this->guardRepair($vehicle, $record);
            $record->save();

            $record->items()->delete();
            $this->saveItems($record, $data['items'] ?? []);
            $this->syncVehicle($vehicle, $record);

            return $record;
        });
    }

    public function delete(VehicleServiceRecord $record): void
    {
        $paths = $record->attachments()->get(['path', 'disk']);

        DB::transaction(function () use ($record) {
            $vehicle = Vehicle::withTrashed()->lockForUpdate()->findOrFail($record->vehicle_id);
            $record->attachments()->delete();
            $record->delete();

            if ($record->type === ServiceType::REPAIR) {
                $this->releaseIfNoOpenRepair($vehicle);
            }
        });

        foreach ($paths as $file) {
            $this->storage->delete($file->path, $file->disk);
        }
    }

    /** @param list<UploadedFile> $files */
    public function addFiles(VehicleServiceRecord $record, array $files): void
    {
        foreach ($files as $file) {
            $this->attach($record, $file);
        }
    }

    public function deleteFile(VehicleServiceRecord $record, int $attachmentId): void
    {
        $attachment = $record->attachments()->findOrFail($attachmentId);
        $attachment->delete();
        $this->storage->delete($attachment->path, $attachment->disk);
    }

    private function attributes(array $data): array
    {
        $type = ServiceType::from($data['type']);
        $details = $type === ServiceType::OIL_CHANGE ? array_filter($data['details'] ?? [], fn ($v) => $v !== null && $v !== []) : null;

        return [
            'performed_at' => $data['performed_at'],
            'completed_at' => $type === ServiceType::REPAIR ? ($data['completed_at'] ?? null) : null,
            'mileage_km' => $data['mileage_km'] ?? null,
            'service_place' => $data['service_place'] ?? null,
            'cost' => $data['cost'] ?? null,
            'currency_id' => isset($data['cost']) ? ($data['currency_id'] ?? null) : null,
            'next_due_km' => $type->recurs() ? ($data['next_due_km'] ?? null) : null,
            'next_due_date' => $type->recurs() ? ($data['next_due_date'] ?? null) : null,
            'details' => $details ?: null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    private function saveItems(VehicleServiceRecord $record, array $items): void
    {
        $fields = $record->type === ServiceType::REPAIR
            ? ['component', 'action', 'part_name', 'cost', 'quantity']
            : ['axle', 'side', 'place', 'tire_brand', 'tire_size', 'is_new'];

        foreach ($items as $item) {
            $record->items()->create(array_filter(
                array_intersect_key($item, array_flip($fields)),
                fn ($v) => $v !== null
            ));
        }
    }

    private function guardRepair(Vehicle $vehicle, VehicleServiceRecord $record): void
    {
        if (! $record->isOpenRepair()) {
            return;
        }
        if ($vehicle->status === VehicleStatus::SOLD) {
            throw new ApiException('response.vehicle_service.sold', [], 422);
        }
        $anotherOpen = $vehicle->serviceRecords()
            ->openRepairs()
            ->when($record->exists, fn ($q) => $q->whereKeyNot($record->getKey()))
            ->exists();
        if ($anotherOpen) {
            throw new ApiException('response.vehicle_service.repair_open', [], 422);
        }
    }

    private function syncVehicle(Vehicle $vehicle, VehicleServiceRecord $record): void
    {
        $changes = [];
        if ($record->mileage_km !== null && ($vehicle->mileage === null || $record->mileage_km > (float) $vehicle->mileage)) {
            $changes['mileage'] = $record->mileage_km;
        }
        if ($record->isOpenRepair() && $vehicle->status !== VehicleStatus::REPAIR) {
            $changes['status'] = VehicleStatus::REPAIR;
        }
        if ($changes) {
            $vehicle->update($changes);
        }

        if ($record->type === ServiceType::REPAIR && ! $record->isOpenRepair()) {
            $this->releaseIfNoOpenRepair($vehicle);
        }
    }

    /** Back to work once the last open repair is closed or removed. */
    private function releaseIfNoOpenRepair(Vehicle $vehicle): void
    {
        if ($vehicle->status === VehicleStatus::REPAIR && ! $vehicle->serviceRecords()->openRepairs()->exists()) {
            $vehicle->update(['status' => VehicleStatus::ACTIVE]);
        }
    }

    private function attach(VehicleServiceRecord $record, UploadedFile $file): string
    {
        $saved = $this->storage->store($file, self::FILES_DIR.'/'.$record->vehicle_id);
        $record->attachments()->create([
            'name' => mb_substr($saved['name'], 0, 255),
            'path' => $saved['path'],
            'disk' => $saved['disk'],
            'mime_type' => $saved['mime_type'],
            'size' => $saved['size'],
        ]);

        return $saved['path'];
    }
}
