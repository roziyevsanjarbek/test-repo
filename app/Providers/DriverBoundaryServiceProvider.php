<?php

namespace App\Providers;

use App\Contracts\Admins\AdminDesk;
use App\Contracts\Drivers\DriverDirectory;
use App\Contracts\Drivers\DriverFiles;
use App\Contracts\Drivers\DriverNotifier;
use App\Contracts\Events\IntegrationEventPublisher;
use App\Contracts\Reference\BorderQueues;
use App\Contracts\Reference\FuelStations;
use App\Contracts\Reference\TruckParkings;
use App\Infrastructure\Admins\LocalAdminDesk;
use App\Infrastructure\Drivers\LocalDriverDirectory;
use App\Infrastructure\Drivers\LocalDriverFiles;
use App\Infrastructure\Drivers\LocalDriverNotifier;
use App\Infrastructure\Events\QueuedIntegrationEventPublisher;
use App\Infrastructure\IziDriver\HttpAdminDesk;
use App\Infrastructure\IziDriver\HttpBorderQueues;
use App\Infrastructure\IziDriver\HttpDriverDirectory;
use App\Infrastructure\IziDriver\HttpDriverFiles;
use App\Infrastructure\IziDriver\HttpDriverNotifier;
use App\Infrastructure\IziDriver\HttpFuelStations;
use App\Infrastructure\IziDriver\HttpTruckParkings;
use App\Infrastructure\Reference\LocalBorderQueues;
use App\Infrastructure\Reference\LocalFuelStations;
use App\Infrastructure\Reference\LocalTruckParkings;
use App\Infrastructure\Standalone\StandaloneAdminDesk;
use App\Infrastructure\Standalone\StandaloneDriverDirectory;
use App\Infrastructure\Standalone\StandaloneDriverFiles;
use App\Infrastructure\Standalone\StandaloneDriverNotifier;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

/**
 * How IziCarrier code reaches drivers (App\Contracts\Drivers), IziDriver's
 * admins (App\Contracts\Admins) and the reference data IziDriver collects
 * (App\Contracts\Reference), by internal.driver_provider (DRIVER_PROVIDER):
 * `local` — straight to the tables (the monolith), `izidriver` — HTTP clients
 * of IziDriver's internal API, `none` — a standalone IziCarrier: its own
 * hand-added drivers, and the reference data it syncs itself (its own tables,
 * so the local classes). Chosen when first used, so a test can switch.
 */
class DriverBoundaryServiceProvider extends ServiceProvider
{
    /** contract => [local, izidriver, none] */
    public const PROVIDERS = [
        DriverDirectory::class => [LocalDriverDirectory::class, HttpDriverDirectory::class, StandaloneDriverDirectory::class],
        DriverFiles::class => [LocalDriverFiles::class, HttpDriverFiles::class, StandaloneDriverFiles::class],
        DriverNotifier::class => [LocalDriverNotifier::class, HttpDriverNotifier::class, StandaloneDriverNotifier::class],
        AdminDesk::class => [LocalAdminDesk::class, HttpAdminDesk::class, StandaloneAdminDesk::class],
        BorderQueues::class => [LocalBorderQueues::class, HttpBorderQueues::class, LocalBorderQueues::class],
        FuelStations::class => [LocalFuelStations::class, HttpFuelStations::class, LocalFuelStations::class],
        TruckParkings::class => [LocalTruckParkings::class, HttpTruckParkings::class, LocalTruckParkings::class],
    ];

    public array $singletons = [
        IntegrationEventPublisher::class => QueuedIntegrationEventPublisher::class,
    ];

    public function register(): void
    {
        foreach (self::PROVIDERS as $contract => [$local, $izidriver, $none]) {
            $this->app->singleton($contract, fn (Application $app) => $app->make(match ($provider = (string) config('internal.driver_provider', 'local')) {
                'local' => $local,
                'izidriver' => $izidriver,
                'none' => $none,
                default => throw new InvalidArgumentException("Unknown DRIVER_PROVIDER [{$provider}]"),
            }));
        }
    }
}
