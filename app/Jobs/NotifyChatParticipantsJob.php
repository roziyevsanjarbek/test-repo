<?php

namespace App\Jobs;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\Chat\ChatService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyChatParticipantsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        protected int $conversationId,
        protected int $messageId,
        protected string $senderType,
        protected int $senderId,
    ) {
    }

    public function handle(ChatService $chatService): void
    {
        $conversation = Conversation::find($this->conversationId);
        $message = Message::find($this->messageId);
        $senderClass = Relation::getMorphedModel($this->senderType);
        $sender = $senderClass ? $senderClass::find($this->senderId) : null;

        if (! $conversation || ! $message || ! $sender) {
            return;
        }

        $chatService->notifyOtherParticipants($conversation, $message, $sender);
    }
}
