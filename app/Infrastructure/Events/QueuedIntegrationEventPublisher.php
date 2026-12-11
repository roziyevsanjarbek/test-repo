<?php

namespace App\Infrastructure\Events;

use App\Contracts\Events\IntegrationEvent;
use App\Contracts\Events\IntegrationEventPublisher;

/**
 * Queues each event for delivery once the database transaction that caused it
 * commits. With internal.event_delivery = none (the monolith: one database,
 * nothing to keep in step) nothing is sent.
 */
class QueuedIntegrationEventPublisher implements IntegrationEventPublisher
{
    public function enabled(): bool
    {
        return in_array(config('internal.event_delivery', 'none'), ['loopback', 'http'], true);
    }

    public function publish(IntegrationEvent $event): void
    {
        if (! $this->enabled()) {
            return;
        }

        DeliverIntegrationEvent::dispatch($event->toArray())->afterCommit();
    }
}
