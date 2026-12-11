<?php

use App\Console\Commands\ExpireTransportOffersCommand;
use App\Console\Commands\PruneServiceUploadsCommand;
use App\Console\Commands\RefreshDataSourceCommand;
use App\Console\Commands\RemindVehicleServiceCommand;
use App\Console\Commands\SyncTransParkParkings;
use App\Support\Split\Standalone;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// After the split each project keeps only its own commands (tools/split):
// a command whose class is not in this copy is not scheduled.
$schedule = fn (string $command, array $parameters = []) => class_exists($command) ? Schedule::command($command, $parameters) : null;

$schedule(ExpireTransportOffersCommand::class)?->hourly()->withoutOverlapping();
$schedule(PruneServiceUploadsCommand::class)?->hourly()->withoutOverlapping();
$schedule(RemindVehicleServiceCommand::class)?->dailyAt('09:00')->withoutOverlapping();

// Reference data (truck parkings) is synced by the copy that keeps it: the
// monolith and IziDriver — and IziCarrier only standalone; connected, it reads
// IziDriver's (project-split-plan.md §12). Standalone runs go through
// data-sources:refresh, so its admin panel lists them next to the manual ones.
// Border queues need no entry: the scraper service posts them on its own schedule.
// IziCarrier standalone: truck parkings and fuel stations once a week, on
// Monday night (they change slowly; TransPark and Overpass are rate-limited).
if (Standalone::active()) {
    $schedule(RefreshDataSourceCommand::class, ['transpark'])
        ?->weeklyOn(1, '01:00')
        ->withoutOverlapping()
        ->sendOutputTo(storage_path('logs/transpark_sync.log'));
    $schedule(RefreshDataSourceCommand::class, ['fuel_stations'])
        ?->weeklyOn(1, '03:00')
        ->withoutOverlapping()
        ->sendOutputTo(storage_path('logs/fuel_stations_sync.log'));
} elseif (config('internal.driver_provider') !== 'izidriver') {
    $schedule(SyncTransParkParkings::class)
        ?->dailyAt('01:00')
        ->withoutOverlapping()
        ->sendOutputTo(storage_path('logs/transpark_sync.log'));
}
