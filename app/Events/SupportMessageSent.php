<?php

namespace App\Events;

use App\Contracts\HasDisplayName;
use App\Models\Message;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;

class SupportMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Message $message;

    public function __construct(Message $message)
    {
        $this->message = $message->load('sender.avatar');
    }

    public function broadcastOn(): PrivateChannel
    {
        \Log::info('Broadcasting to conversation:', [
            'conversation_id' => $this->message->conversation_id
        ]);

        return new PrivateChannel(
            'support.' . $this->message->conversation_id
        );
    }

    public function broadcastAs(): string
    {
        return 'support.message.sent';
    }

    public function broadcastWith(): array
    {
        $sender = $this->message->sender;

        return [
            'id' => $this->message->id,
            'type' => $this->message->type,
            'message' => $this->message->message,
            'file_url' => $this->message->file_url,
            'audio_url' => $this->message->audio_url,
            'latitude' => $this->message->latitude,
            'longitude' => $this->message->longitude,
            'reply_to_id' => $this->message->reply_to_id,
            'sender_type' => $this->message->sender_type,
            'sender_id' => $this->message->sender_id,
            'sender_name' => $sender instanceof HasDisplayName
                ? $sender->getDisplayName()
                : null,
            'sender_avatar' => $sender?->avatar?->url(),
            'created_at' => $this->message->created_at,
        ];
    }
}
