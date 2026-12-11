<?php

namespace App\Console\Commands;

use App\Contracts\FuelStation\FuelStationProviderInterface;
use App\Repositories\Contracts\FuelStation\FuelStationRepositoryInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncFuelStations extends Command
{
    /**
     * Countries currently relevant to our trucking routes.
     */
    private const COUNTRIES = ['RU', 'UZ', 'KZ', 'KG', 'TJ', 'TM', 'TR', 'CN', 'SG', 'LT', 'BY'];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fuel-stations:sync {country?* : ISO 3166-1 alpha-2 code(s) to sync (default: all supported countries)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync fuel station locations from OpenStreetMap (Overpass API) into the local database';

    public function __construct(
        private readonly FuelStationProviderInterface $provider,
        private readonly FuelStationRepositoryInterface $repository,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $countries = $this->argument('country')
            ? array_map('strtoupper', $this->argument('country'))
            : self::COUNTRIES;

        foreach ($countries as $index => $country) {
            $this->info("Syncing {$country}...");

            try {
                $stations = $this->provider->fetch($country);

                if (empty($stations)) {
                    $this->warn("  {$country}: 0 stations returned (either genuinely empty or the request failed — check the log).");
                } else {
                    $written = $this->repository->upsertMany($stations);
                    $this->info("  {$country}: {$written} stations written.");
                }
            } catch (\Throwable $e) {
                $this->error("  {$country} failed: {$e->getMessage()}");
                Log::error('Fuel station sync failed', ['country' => $country, 'message' => $e->getMessage()]);
            }

            if ($index < count($countries) - 1) {
                sleep(10);
            }
        }

        return self::SUCCESS;
    }
}
