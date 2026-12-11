<?php

namespace App\Console\Commands;

use App\Domain\Parking\Actions\SyncTransParkParkingsAction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncTransParkParkings extends Command
{
    /**
     * Same countries as fuel-stations:sync — our trucking routes. RU goes
     * last: it has most of the parkings and would eat the details budget.
     */
    private const COUNTRIES = ['UZ', 'KZ', 'KG', 'TJ', 'TM', 'TR', 'CN', 'LT', 'BY', 'RU'];

    protected $signature = 'transpark:sync
        {country?* : ISO 3166-1 alpha-2 code(s) to sync (default: all supported countries)}
        {--no-details : Only the map data, skip the DETAILS pages}
        {--details-limit=1000 : At most this many DETAILS pages per run, all countries together (~8 s each)}
        {--details-days=90 : Re-read DETAILS of parkings synced longer ago than this}';

    protected $description = 'Sync truck parkings from IRU TRANSPark into the local database';

    public function handle(SyncTransParkParkingsAction $sync): int
    {
        $countries = $this->argument('country')
            ? array_map('strtoupper', $this->argument('country'))
            : self::COUNTRIES;
        $detailsBudget = $this->option('no-details') ? 0 : max(0, (int) $this->option('details-limit'));
        $failed = false;

        foreach ($countries as $country) {
            $this->info("Syncing {$country}...");

            try {
                $stats = $sync(
                    $country,
                    $detailsBudget,
                    (int) $this->option('details-days'),
                    function (int $done, int $total) use ($country) {
                        if ($done % 50 === 0 || $done === $total) {
                            $this->line("  {$country}: details {$done}/{$total}");
                        }
                    },
                );

                $detailsBudget -= $stats['details'] + $stats['details_failed'];

                $this->info(sprintf(
                    '  %s: %d found, %d new, %d updated, %d details (%d failed), %d removed.',
                    $country, $stats['found'], $stats['created'], $stats['updated'],
                    $stats['details'], $stats['details_failed'], $stats['removed'],
                ));
            } catch (\Throwable $e) {
                $failed = true;
                $this->error("  {$country} failed: {$e->getMessage()}");
                Log::error('TRANSPark sync failed', ['country' => $country, 'message' => $e->getMessage()]);
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
