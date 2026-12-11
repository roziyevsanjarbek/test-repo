<?php

namespace App\Domain\Carrier\Actions;

use App\Enums\QueueRecordStatus;
use App\Models\Checkpoint;
use App\Models\QueueRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Border queue numbers for the carrier's "Checkpoints" page: every
 * checkpoint with today's queue (map pins + table rows), a week of queue
 * history per checkpoint, and an hour-by-hour / two-week breakdown for one.
 *
 * Queue records are scraped per day and hour slot; `in_queue` is a truck
 * still waiting, `passed` one that has crossed. When no `date` is asked
 * for, the latest day that has records is used, so the page is never
 * empty just because the scraper hasn't run yet today.
 */
class GetCheckpointStatisticsAction
{
    private const WEEK = 7;

    private const HISTORY_DAYS = 14;

    private const STATUSES = ['in_queue', 'passed', 'canceled'];

    /** @param  array<int, string>  $plates  the carrier's vehicles: id => plate number */
    public function overview(?string $date, array $plates = []): array
    {
        $day = $this->resolveDay($date);
        $counts = $this->countsByCheckpoint($day);
        $week = $this->queueByDay($day->copy()->subDays(self::WEEK - 1), $day);

        $rows = Checkpoint::query()
            ->get(['id', 'name', 'latitude', 'longitude', 'country_code'])
            ->map(fn (Checkpoint $checkpoint) => [
                ...$this->checkpoint($checkpoint, $counts->get($checkpoint->id)),
                'week' => $this->days($day, self::WEEK, $week->get($checkpoint->id, collect()))->pluck('in_queue')->all(),
            ])
            ->sortBy([['in_queue', 'desc'], ['passed', 'desc'], ['name', 'asc']])
            ->values();

        $busiest = $rows->first(fn ($row) => $row['in_queue'] > 0);

        return [
            'date' => $day->toDateString(),
            'dates' => $this->dates(),
            'updated_at' => $rows->max('updated_at'),
            'summary' => [
                'checkpoints' => $rows->count(),
                'with_queue' => $rows->where('in_queue', '>', 0)->count(),
                'in_queue' => $rows->sum('in_queue'),
                'passed' => $rows->sum('passed'),
                'canceled' => $rows->sum('canceled'),
                'busiest' => $busiest ? ['id' => $busiest['id'], 'name' => $busiest['name'], 'in_queue' => $busiest['in_queue']] : null,
            ],
            'checkpoints' => $rows,
            'my_vehicles' => $this->myVehicles($plates, $day),
        ];
    }

    public function detail(Checkpoint $checkpoint, ?string $date): array
    {
        $day = $this->resolveDay($date);
        $from = $day->copy()->subDays(self::HISTORY_DAYS - 1);

        $hours = QueueRecord::query()
            ->where('checkpoint_id', $checkpoint->id)
            ->whereDate('record_date', $day->toDateString())
            ->selectRaw('HOUR(time_slot_start) as hour, status, COUNT(*) as total')
            ->groupBy('hour', 'status')
            ->get()
            ->groupBy('hour');

        $history = QueueRecord::query()
            ->where('checkpoint_id', $checkpoint->id)
            ->whereBetween('record_date', [$from->toDateString(), $day->toDateString()])
            ->selectRaw('DATE(record_date) as day, status, COUNT(*) as total')
            ->groupBy('day', 'status')
            ->get()
            ->groupBy('day');

        return [
            'date' => $day->toDateString(),
            'checkpoint' => $this->checkpoint($checkpoint, $this->countsByCheckpoint($day, $checkpoint->id)->get($checkpoint->id)),
            'hours' => collect(range(0, 23))
                ->map(fn (int $hour) => ['hour' => $hour, ...$this->statusTotals($hours->get($hour, collect()))])
                ->all(),
            'days' => collect(range(self::HISTORY_DAYS - 1, 0))
                ->map(function (int $back) use ($day, $history) {
                    $date = $day->copy()->subDays($back)->toDateString();

                    return ['date' => $date, ...$this->statusTotals($history->get($date, collect()))];
                })
                ->all(),
        ];
    }

    /** One checkpoint with its queue on the latest day that has records (the driver's "nearby" card). */
    public function current(Checkpoint $checkpoint): array
    {
        $day = $this->resolveDay(null);

        return [
            ...$this->checkpoint($checkpoint, $this->countsByCheckpoint($day, $checkpoint->id)->get($checkpoint->id)),
            'date' => $day->toDateString(),
        ];
    }

    /** Asked-for day, else the latest day with records (never later than today), else today. */
    private function resolveDay(?string $date): Carbon
    {
        if ($date) {
            return Carbon::parse($date)->startOfDay();
        }

        $latest = QueueRecord::query()->whereDate('record_date', '<=', today())->max('record_date');

        return $latest ? Carbon::parse($latest)->startOfDay() : today();
    }

    /** The most recent days that have records, newest first — the date picker marks them. */
    private function dates(): array
    {
        return QueueRecord::query()
            ->selectRaw('DATE(record_date) as day')
            ->distinct()
            ->orderByDesc('day')
            ->limit(31)
            ->pluck('day')
            ->map(fn ($day) => Carbon::parse($day)->toDateString())
            ->all();
    }

    /** checkpoint_id => [status => count, updated_at] for one day. */
    private function countsByCheckpoint(Carbon $day, ?int $checkpointId = null): Collection
    {
        return QueueRecord::query()
            ->whereDate('record_date', $day->toDateString())
            ->when($checkpointId, fn ($query) => $query->where('checkpoint_id', $checkpointId))
            ->select('checkpoint_id', 'status', DB::raw('COUNT(*) as total'), DB::raw('MAX(scraped_at) as updated_at'))
            ->groupBy('checkpoint_id', 'status')
            ->get()
            ->groupBy('checkpoint_id')
            ->map(fn (Collection $rows) => [
                ...$this->statusTotals($rows),
                'updated_at' => $rows->max('updated_at'),
            ]);
    }

    /** checkpoint_id => date => trucks still in queue that day. */
    private function queueByDay(Carbon $from, Carbon $to): Collection
    {
        return QueueRecord::query()
            ->whereBetween('record_date', [$from->toDateString(), $to->toDateString()])
            ->where('status', QueueRecordStatus::InQueue->value)
            ->selectRaw('checkpoint_id, DATE(record_date) as day, COUNT(*) as total')
            ->groupBy('checkpoint_id', 'day')
            ->get()
            ->groupBy('checkpoint_id')
            ->map(fn (Collection $rows) => $rows->pluck('total', 'day'));
    }

    /** `$count` days ending on `$day`, oldest first, zero where nothing was recorded. */
    private function days(Carbon $day, int $count, Collection $totals): Collection
    {
        return collect(range($count - 1, 0))->map(function (int $back) use ($day, $totals) {
            $date = $day->copy()->subDays($back)->toDateString();

            return ['date' => $date, 'in_queue' => (int) $totals->get($date, 0)];
        });
    }

    private function statusTotals(Collection $rows): array
    {
        $byStatus = $rows->mapWithKeys(fn ($row) => [
            $row->status instanceof QueueRecordStatus ? $row->status->value : $row->status => (int) $row->total,
        ]);

        return collect(self::STATUSES)->mapWithKeys(fn ($status) => [$status => (int) $byStatus->get($status, 0)])->all();
    }

    private function checkpoint(Checkpoint $checkpoint, ?array $counts): array
    {
        return [
            'id' => $checkpoint->id,
            'name' => $checkpoint->name,
            'country' => $checkpoint->country_code ? [
                'code' => $checkpoint->country_code,
                'name' => $checkpoint->country_name,
                'flag' => $checkpoint->country_flag,
            ] : null,
            'latitude' => $checkpoint->latitude,
            'longitude' => $checkpoint->longitude,
            'in_queue' => $counts['in_queue'] ?? 0,
            'passed' => $counts['passed'] ?? 0,
            'canceled' => $counts['canceled'] ?? 0,
            'updated_at' => isset($counts['updated_at']) ? Carbon::parse($counts['updated_at'])->toIso8601String() : null,
        ];
    }

    /**
     * The carrier's own trucks found in that day's queues. Plates are compared
     * without spaces or dashes and case-insensitively, since the border site
     * and our vehicle form write them differently.
     *
     * @param  array<int, string>  $vehicles  id => plate number
     */
    private function myVehicles(array $vehicles, Carbon $day): array
    {
        $plates = collect($vehicles)
            ->mapWithKeys(fn ($plate, $id) => [$this->normalizePlate((string) $plate) => ['id' => $id, 'plate_number' => $plate]])
            ->filter(fn ($vehicle, $plate) => $plate !== '');

        if ($plates->isEmpty()) {
            return [];
        }

        return QueueRecord::query()
            ->whereDate('record_date', $day->toDateString())
            ->whereIn(DB::raw("UPPER(REPLACE(REPLACE(plate_number, ' ', ''), '-', ''))"), $plates->keys())
            ->with('checkpoint:id,name')
            ->orderBy('time_slot_start')
            ->get()
            ->map(fn (QueueRecord $record) => [
                'vehicle_id' => $plates[$this->normalizePlate($record->plate_number)]['id'],
                'plate_number' => $plates[$this->normalizePlate($record->plate_number)]['plate_number'],
                'checkpoint' => ['id' => $record->checkpoint_id, 'name' => $record->checkpoint?->name],
                'status' => $record->status->value,
                'time_slot_start' => substr((string) $record->time_slot_start, 0, 5),
                'time_slot_end' => $record->time_slot_end ? substr((string) $record->time_slot_end, 0, 5) : null,
            ])
            ->all();
    }

    private function normalizePlate(string $plate): string
    {
        return strtoupper(str_replace([' ', '-'], '', $plate));
    }
}
