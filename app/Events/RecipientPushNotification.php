<?php
// app/Events/RecipientPushNotification.php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RecipientPushNotification implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $recipientType,
        public int $recipientId,
        public array $notifications,
        public int $unreadCount,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("recipient.{$this->recipientType}.{$this->recipientId}"),
        ];
    }

    public function broadcastAs()
    {
        return 'recipient.push.notification';
    }

    public function broadcastWith()
    {
        return [
            'data' => $this->notifications,
            'unread_count' => $this->unreadCount,
        ];
    }
}
