<?php

namespace App\Domain\Carrier\Drivers;

use App\Contracts\Events\IntegrationEvent;
use App\Contracts\Events\IntegrationEventHandler;

/**
 * driver.updated / driver.deleted from IziDriver → driver_profiles.
 * While DriverProfile still reads the drivers table (DRIVER_PROFILES=drivers,
 * the monolith) there is no copy to keep, and the event is dropped.
 */
class SyncDriverProfile implements IntegrationEventHandler
{
    public function __construct(private readonly DriverProfileStore $store) {}

    public function handle(IntegrationEvent $event): void
    {
        if (! DriverProfile::usesSnapshot()) {
            return;
        }

        match ($event->type) {
            'driver.updated' => $this->store->put($event->payload, $event->occurredAt),
            'driver.deleted' => $this->store->markDeleted((int) ($event->payload['id'] ?? 0), $event->payload['deleted_at'] ?? null, $event->occurredAt),
            default => null,
        };
    }
}
