<?php

namespace App\Events;

use App\Models\Conversation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * O'qilmagan xabarlar soni o'zgarganda (yangi xabar keldi yoki o'qilgan deb belgilandi)
 * qabul qiluvchining shaxsiy kanaliga real-time push qilinadi.
 */
class UnreadCountUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $recipientType,
        public int $recipientId,
        public Conversation $conversation,
        public int $conversationUnreadCount,
        public int $totalUnreadCount,
    ) {
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel($this->recipientType . '.' . $this->recipientId);
    }

    public function broadcastAs(): string
    {
        return 'chat.unread.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'conversation' => [
                'id'           => $this->conversation->id,
                'unread_count' => $this->conversationUnreadCount,
                'last_message' => $this->conversation->lastMessage?->preview,
                'created_at'   => $this->conversation->lastMessage?->created_at,
            ],
            'total_unread' => $this->totalUnreadCount,
        ];
    }
}
