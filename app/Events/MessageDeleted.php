<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/** A message was deleted — the other participants drop it from the open conversation. */
class MessageDeleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public int $conversationId,
        public int $messageId,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('support.'.$this->conversationId);
    }

    public function broadcastAs(): string
    {
        return 'support.message.deleted';
    }

    public function broadcastWith(): array
    {
        return ['id' => $this->messageId, 'conversation_id' => $this->conversationId];
    }
}
