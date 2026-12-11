<?php

namespace App\Contracts\Events;

/** Sends an event to the other project, through a queue, retrying on failure. */
interface IntegrationEventPublisher
{
    /** False when nothing is sent (the monolith), so callers can skip building payloads. */
    public function enabled(): bool;

    public function publish(IntegrationEvent $event): void;
}
