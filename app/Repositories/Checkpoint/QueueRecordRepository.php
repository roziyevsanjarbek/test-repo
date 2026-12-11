<?php

namespace App\Repositories\Checkpoint;

use App\Models\Checkpoint;
use App\Models\QueueRecord;
use App\Repositories\Contracts\Checkpoint\QueueRecordRepositoryInterface;
use App\Support\Transliteration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

readonly class QueueRecordRepository implements QueueRecordRepositoryInterface
{
    public function __construct(
        private QueueRecord $model,
        private Checkpoint $checkpointModel,
    ) {}

    public function countGroupedByCheckpoint(
        ?string $status = null,
        ?string $date = null,
        ?string $country = null,
        ?string $name = null,
    ): Collection {
        return $this->model->newQuery()
            ->select('checkpoint_id', DB::raw('COUNT(*) as total'), DB::raw('MAX(scraped_at) as updated_at'))
            ->when($status, fn ($query, $value) => $query->where('status', $value))
            ->when($date, fn ($query, $value) => $query->whereDate('record_date', $value))
            ->when($country, fn ($query, $value) => $query->whereHas(
                'checkpoint',
                fn ($checkpointQuery) => $checkpointQuery->where('country_code', $value)
            ))
            ->when($name, fn ($query, $value) => $query->whereIn('checkpoint_id', $this->matchingCheckpointIds($value)))
            ->groupBy('checkpoint_id')
            ->with('checkpoint:id,name,latitude,longitude,country_code')
            ->orderByDesc('total')
            ->get();
    }

    public function statusCountsByCheckpoint(array $checkpointIds, string $date): Collection
    {
        if ($checkpointIds === []) {
            return collect();
        }

        return $this->model->newQuery()
            ->select('checkpoint_id', 'status', DB::raw('COUNT(*) as total'))
            ->whereIn('checkpoint_id', $checkpointIds)
            ->whereDate('record_date', $date)
            ->groupBy('checkpoint_id', 'status')
            ->get()
            ->groupBy('checkpoint_id')
            ->map(fn (Collection $rows) => $rows->mapWithKeys(fn ($row) => [
                ($row->status instanceof \BackedEnum ? $row->status->value : (string) $row->status) => (int) $row->total,
            ])->all());
    }

    public function upsertMany(array $records): int
    {
        $checkpointIds = [];
        $written = 0;

        foreach ($records as $record) {
            $externalId = $record['checkpoint_external_id'] ?? null;
            $name = $record['checkpoint'] ?? null;
            $cacheKey = $externalId ?? $name;

            if (!isset($checkpointIds[$cacheKey])) {
                $checkpointIds[$cacheKey] = $this->resolveCheckpointId($externalId, $name);
            }

            $this->model->newQuery()->updateOrCreate(
                [
                    'checkpoint_id'   => $checkpointIds[$cacheKey],
                    'plate_number'    => $record['plate_number'],
                    'record_date'     => $record['record_date'],
                    'time_slot_start' => $record['time_slot_start'],
                ],
                [
                    'time_slot_end' => $record['time_slot_end'] ?? null,
                    'status'        => $record['status'],
                    'scraped_at'    => $record['scraped_at'],
                ]
            );

            $written++;
        }

        return $written;
    }

    /**
     * Case-insensitive substring match on checkpoint names that also matches
     * across script: names are stored in Cyrillic (see CheckpointSeeder), but
     * a driver may search in Latin, so each candidate is checked against both
     * its original (lowercased) form and its Latin transliteration.
     */
    private function matchingCheckpointIds(string $name): Collection
    {
        $needle = mb_strtolower($name, 'UTF-8');
        $needleLatin = Transliteration::normalizeLatinSpelling($needle);

        return $this->checkpointModel->newQuery()
            ->pluck('name', 'id')
            ->filter(function ($checkpointName) use ($needle, $needleLatin) {
                $lower = mb_strtolower($checkpointName, 'UTF-8');
                $latin = Transliteration::normalizeLatinSpelling(Transliteration::cyrillicToLatin($lower));

                return str_contains($lower, $needle) || str_contains($latin, $needleLatin);
            })
            ->keys();
    }

    private function resolveCheckpointId(?string $externalId, ?string $name): int
    {
        if (!$externalId) {
            return $this->checkpointModel->newQuery()->firstOrCreate(['name' => $name])->id;
        }

        $checkpoint = $this->checkpointModel->newQuery()->where('external_id', $externalId)->first();

        if (!$checkpoint && $name) {
            $checkpoint = $this->checkpointModel->newQuery()->where('name', $name)->first();
        }

        if (!$checkpoint) {
            return $this->checkpointModel->create(['external_id' => $externalId, 'name' => $name ?? $externalId])->id;
        }

        if (!$checkpoint->external_id) {
            $checkpoint->update(['external_id' => $externalId]);
        }

        return $checkpoint->id;
    }
}
