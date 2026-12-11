<?php

namespace App\Infrastructure\IziDriver;

use App\Contracts\Drivers\DriverMessage;
use App\Contracts\Drivers\DriverNotifier;
use App\Support\Internal\DriverWire;

/**
 * DriverNotifier over IziDriver's internal API (D9): IziDriver stores the
 * notification and sends the push. Queued and retried, so a carrier action
 * never waits on, or fails because of, IziDriver.
 */
class HttpDriverNotifier implements DriverNotifier
{
    public function notify(int $driverId, DriverMessage $message): void
    {
        SendToIziDriver::dispatch("drivers/{$driverId}/notify", DriverWire::message($message));
    }

    public function chatMessage(int $driverId, int $conversationId, string $title, string $preview): void
    {
        SendToIziDriver::dispatch("drivers/{$driverId}/chat-push", [
            'conversation_id' => $conversationId,
            'title' => $title,
            'preview' => $preview,
        ]);
    }
}
