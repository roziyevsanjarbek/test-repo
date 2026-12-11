<?php

namespace App\Console\Commands;

use App\Contracts\Drivers\DriverDirectory;
use App\Domain\Carrier\Drivers\DriverProfileStore;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Fills IziCarrier's driver_profiles copy from IziDriver (DriverDirectory D2),
 * once before DRIVER_PROFILES=snapshot and whenever the copy is in doubt.
 * Safe to run again: a row only moves forward (DriverProfileStore), so it
 * never undoes a newer driver.updated event.
 */
class SyncDriverProfilesCommand extends Command
{
    protected $signature = 'driver-profiles:sync {--chunk=500 : drivers asked for at once} {--from=0 : start after this driver id}';

    protected $description = 'Copies every driver IziCarrier may show into driver_profiles';

    public function handle(DriverDirectory $directory, DriverProfileStore $store): int
    {
        if (! Schema::hasTable('driver_profiles')) {
            $this->error('driver_profiles table is missing: run php artisan migrate first.');

            return self::FAILURE;
        }

        $chunk = max(1, min((int) $this->option('chunk'), 1000));
        $afterId = max(0, (int) $this->option('from'));
        $seen = $changed = 0;

        do {
            // Taken before asking: anything IziDriver answers is at least this new.
            $version = CarbonImmutable::now();
            $profiles = $directory->profiles($afterId, $chunk);

            foreach ($profiles as $profile) {
                $seen++;
                $changed += $store->put($profile, $version) ? 1 : 0;
                $afterId = max($afterId, (int) $profile['id']);
            }
        } while (count($profiles) === $chunk);

        $this->info("Drivers: {$seen}, written: {$changed}, last id: {$afterId}.");

        return self::SUCCESS;
    }
}
