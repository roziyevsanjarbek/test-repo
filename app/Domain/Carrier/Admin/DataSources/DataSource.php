<?php

namespace App\Domain\Carrier\Admin\DataSources;

use App\Repositories\Load\LoadRepository;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * The outside data standalone IziCarrier keeps itself (admin panel section 9;
 * connected to IziDriver, IziDriver keeps it). Each says whether this copy can
 * refresh it, when its data last changed, and how to refresh it by hand.
 */
enum DataSource: string
{
    case BorderQueues = 'border_queues';
    case TransPark = 'transpark';
    case FuelStations = 'fuel_stations';
    case EgsLoads = 'egs_loads';

    /** The artisan command that syncs it, if a command does. */
    public function command(): ?string
    {
        return match ($this) {
            self::TransPark => 'transpark:sync',
            self::FuelStations => 'fuel-stations:sync',
            default => null,
        };
    }

    /** Whether this copy can refresh it: the scraper is configured, the sync command or the CRM client is here. */
    public function available(): bool
    {
        return match ($this) {
            self::BorderQueues => filled(config('services.checkpoint_scraper.base_url')),
            self::EgsLoads => class_exists(LoadRepository::class),
            default => array_key_exists($this->command(), app(Kernel::class)->all()),
        };
    }

    /** When its data last changed, whoever ran the sync (null: the source keeps no such time). */
    public function lastDataAt(): ?string
    {
        // The border scraper posts queue records whenever it has scraped (its own
        // schedule); the newest row by id, as the table is large and scraped_at has no index.
        if ($this === self::BorderQueues) {
            $at = Schema::hasTable('queue_records') ? DB::table('queue_records')->orderByDesc('id')->value('scraped_at') : null;

            return $at ? (string) $at : null;
        }

        [$table, $column] = match ($this) {
            self::TransPark => ['truck_parkings', 'last_synced_at'],
            self::FuelStations => ['fuel_stations', 'last_synced_at'],
            default => [null, null],
        };

        if ($table === null || ! Schema::hasTable($table)) {
            return null;
        }

        $at = DB::table($table)->max($column);

        return $at ? (string) $at : null;
    }

    /**
     * Refreshes it now; throws with the reason when it fails.
     *
     * @return array<string, mixed> what it reports (counts and the like)
     */
    public function refresh(): array
    {
        return match ($this) {
            self::BorderQueues => $this->askScraper(),
            self::EgsLoads => ['loads' => app(LoadRepository::class)->paginateLoads(1, null, 1)->total()],
            default => $this->runCommand(),
        };
    }

    /** The border scraper is a separate service: it is asked to scrape every checkpoint and does so on its own time. */
    private function askScraper(): array
    {
        $base = rtrim((string) config('services.checkpoint_scraper.base_url'), '/');
        $response = Http::timeout(10)->post("{$base}/api/checkpoints/scrape-all");
        if ($response->failed()) {
            throw new RuntimeException("Scraper answered {$response->status()}: ".mb_substr($response->body(), 0, 500));
        }

        return ['accepted' => true];
    }

    private function runCommand(): array
    {
        $kernel = app(Kernel::class);
        $code = $kernel->call($this->command());
        $output = trim($kernel->output());
        if ($code !== 0) {
            throw new RuntimeException(mb_substr($output !== '' ? $output : "Exit code {$code}", -2000));
        }

        return ['output' => mb_substr($output, -2000)];
    }
}
