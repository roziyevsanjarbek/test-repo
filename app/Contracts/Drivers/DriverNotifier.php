<?php

namespace App\Contracts\Drivers;

/**
 * D9: tells a driver something. Storing the notification and the push stay
 * with IziDriver. A failure is logged, never thrown: what the driver is told
 * about has already happened.
 */
interface DriverNotifier
{
    public function notify(int $driverId, DriverMessage $message): void;

    /**
     * D9: a push for a new chat message in one of IziCarrier's conversations
     * (the app opens the chat from `conversation_id`). Not stored; skipped
     * when the driver has no device or turned chat pushes off.
     */
    public function chatMessage(int $driverId, int $conversationId, string $title, string $preview): void;
}
