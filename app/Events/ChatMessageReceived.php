<?php

namespace App\Events;

use App\Contracts\HasDisplayName;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * "You have a new chat message" for the web-only guards — Carrier,
 * Admin — on the same `recipient.{type}.{id}` channel their other
 * notifications arrive on. Real-time only: nothing is stored, the chat
 * keeps its own unread counts (see UnreadCountUpdated).
 */
class ChatMessageReceived implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public string $recipientType,
        public int $recipientId,
        public Conversation $conversation,
        public Message $message,
    ) {
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("recipient.{$this->recipientType}.{$this->recipientId}");
    }

    public function broadcastAs(): string
    {
        return 'chat.message.received';
    }

    public function broadcastWith(): array
    {
        $sender = $this->message->sender;

        return [
            'conversation_id' => $this->conversation->id,
            'message_id' => $this->message->id,
            'sender' => [
                'type' => $this->message->sender_type,
                'id' => $this->message->sender_id,
                'name' => $sender instanceof HasDisplayName ? $sender->getDisplayName() : null,
            ],
            'preview' => $this->message->preview,
            'created_at' => $this->message->created_at,
        ];
    }
}
