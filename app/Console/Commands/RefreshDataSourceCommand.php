<?php

namespace App\Console\Commands;

use App\Domain\Carrier\Admin\DataSources\DataSource;
use App\Domain\Carrier\Admin\DataSources\DataSourceRun;
use App\Domain\Carrier\Admin\DataSources\RefreshDataSource;
use Illuminate\Console\Command;

/**
 * Standalone IziCarrier refreshes its outside data on schedule through this
 * (routes/console.php): the run is written to data_source_runs like a manual
 * one from the admin panel, so the panel shows when it ran and how it went.
 */
class RefreshDataSourceCommand extends Command
{
    protected $signature = 'data-sources:refresh {source : border_queues, transpark, fuel_stations or egs_loads}';

    protected $description = 'Refresh one outside data source and record the run for the admin panel';

    public function handle(): int
    {
        $source = DataSource::tryFrom((string) $this->argument('source'));
        if ($source === null) {
            $this->error('Unknown source. One of: '.implode(', ', array_column(DataSource::cases(), 'value')));

            return self::INVALID;
        }
        if (! $source->available()) {
            $this->error("{$source->value} is not set up in this copy.");

            return self::FAILURE;
        }
        if (DataSourceRun::isRunning($source)) {
            $this->warn("{$source->value} is already refreshing; skipped.");

            return self::SUCCESS;
        }

        $run = DataSourceRun::query()->create(['source' => $source->value, 'status' => DataSourceRun::RUNNING, 'started_at' => now()]);
        RefreshDataSource::dispatchSync($run->id);
        $run->refresh();

        if ($run->status !== DataSourceRun::SUCCEEDED) {
            $this->error("{$source->value} failed: {$run->message}");

            return self::FAILURE;
        }
        $this->info("{$source->value} refreshed.");

        return self::SUCCESS;
    }
}
