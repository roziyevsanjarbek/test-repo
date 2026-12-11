<?php
// app/Events/RecipientModelStatusUpdated.php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RecipientModelStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $recipientType,
        public int $recipientId,
        public string $modelType,
        public int $modelId,
        public string $status,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("recipient.{$this->recipientType}.{$this->recipientId}"),
        ];
    }

    public function broadcastAs()
    {
        return 'model.status.updated';
    }

    public function broadcastWith()
    {
        return [
            'model_type' => $this->modelType,
            'model_id' => $this->modelId,
            'status' => $this->status,
        ];
    }
}
