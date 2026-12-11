<?php

namespace App\Domain\Carrier\Admin\DataSources;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/**
 * A refresh an admin asked for: runs in the queue (a sync can take minutes)
 * and writes its outcome to the run the panel already shows as "running".
 */
class RefreshDataSource implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 1800;

    public function __construct(public readonly int $runId)
    {
        $this->afterCommit();
    }

    public function handle(): void
    {
        $run = DataSourceRun::query()->find($this->runId);
        if (! $run || $run->status !== DataSourceRun::RUNNING) {
            return;
        }

        try {
            $stats = DataSource::from($run->source)->refresh();
            $run->update(['status' => DataSourceRun::SUCCEEDED, 'stats' => $stats, 'finished_at' => now()]);
        } catch (Throwable $e) {
            $run->update(['status' => DataSourceRun::FAILED, 'message' => mb_substr($e->getMessage(), 0, 2000), 'finished_at' => now()]);
        }
    }

    public function failed(?Throwable $e): void
    {
        DataSourceRun::query()->whereKey($this->runId)->where('status', DataSourceRun::RUNNING)
            ->update(['status' => DataSourceRun::FAILED, 'message' => mb_substr((string) $e?->getMessage(), 0, 2000), 'finished_at' => now()]);
    }
}
