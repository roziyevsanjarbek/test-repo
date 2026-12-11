<?php

namespace App\Contracts\Events;

/**
 * Handles one type of event the other project sent. Registered in
 * config internal.event_handlers. Must be safe to run twice for the same
 * event and must ignore an event older than what it already holds.
 */
interface IntegrationEventHandler
{
    public function handle(IntegrationEvent $event): void;
}
