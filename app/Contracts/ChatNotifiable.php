<?php

namespace App\Contracts;

use App\Models\Conversation;
use App\Models\Message;


interface ChatNotifiable
{

    public function notifyNewChatMessage(Conversation $conversation, Message $message): void;

    /**
     * Chat ro'yxatida/UI'da ko'rsatiladigan qisqa ism (masalan bildirishnoma matni uchun).
     */
    public function chatDisplayName(): string;
}
