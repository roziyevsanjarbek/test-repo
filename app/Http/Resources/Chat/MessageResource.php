<?php

namespace App\Http\Resources\Chat;

use App\Contracts\HasDisplayName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A chat message as any participant sees it. Same top-level fields as the
 * old raw model, but `sender` / `reply_to.sender` are reduced to a public
 * card — the raw Driver/Carrier row used to leak phone_number, fcm_token,
 * telegram_chat_id, email, tin to everyone in the conversation.
 *
 * `is_read` (someone other than the sender has read it) is only present
 * when the query loaded `reads_count`.
 */
class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'type' => $this->type,
            'message' => $this->message,
            'file_path' => $this->file_path,
            'file_url' => $this->file_url,
            'audio_path' => $this->audio_path,
            'audio_url' => $this->audio_url,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'reply_to_id' => $this->reply_to_id,
            'reply_to' => $this->whenLoaded('replyTo', fn () => $this->replyTo ? [
                'id' => $this->replyTo->id,
                'type' => $this->replyTo->type,
                'preview' => $this->replyTo->trashed() ? null : $this->replyTo->preview,
                'is_deleted' => $this->replyTo->trashed(),
                'sender' => self::card($this->replyTo->relationLoaded('sender') ? $this->replyTo->sender : null, $this->replyTo->sender_type, $this->replyTo->sender_id),
            ] : null),
            'sender_type' => $this->sender_type,
            'sender_id' => $this->sender_id,
            'sender' => self::card($this->relationLoaded('sender') ? $this->sender : null, $this->sender_type, $this->sender_id),
            'is_read' => $this->when(isset($this->reads_count), fn () => $this->reads_count > 0),
            'edited_at' => $this->edited_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /** The public face of a chat participant: who, never how to reach them. */
    public static function card(?Model $who, ?string $type, $id): array
    {
        $avatar = $who && method_exists($who, 'avatar') ? $who->avatar : null;

        return [
            'id' => $id !== null ? (int) $id : null,
            'type' => $type,
            'name' => $who instanceof HasDisplayName ? $who->getDisplayName() : null,
            'avatar' => $avatar ? ['id' => $avatar->id, 'url' => $avatar->url()] : null,
        ];
    }
}
