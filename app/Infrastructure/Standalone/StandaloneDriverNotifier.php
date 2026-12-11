<?php

namespace App\Infrastructure\Standalone;

use App\Contracts\Drivers\DriverMessage;
use App\Contracts\Drivers\DriverNotifier;

/** DriverNotifier of a standalone IziCarrier: its drivers have no app to tell. */
class StandaloneDriverNotifier implements DriverNotifier
{
    public function notify(int $driverId, DriverMessage $message): void {}

    public function chatMessage(int $driverId, int $conversationId, string $title, string $preview): void {}
}
