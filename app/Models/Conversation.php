<?php

namespace App\Models;

use App\Domain\Attachments\Models\Attachment;
use App\Support\Chat\ChatOwnership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    /**
     * Who answers support: IziDriver's admins, or IziCarrier's own admins
     * when it runs standalone (morph aliases).
     */
    public const ADMIN_TYPES = ['admin', 'carrier_admin'];

    protected $table = 'conversations';

    protected $fillable = ['id', 'type', 'creator_id', 'creator_type', 'status', 'name'];

    public function participants()
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class)->orderBy('created_at', 'desc');
    }

    public function avatar()
    {
        return $this->morphOne(Attachment::class, 'attachable');
    }

    public function lastMessage()
    {
        return $this->hasOne(Message::class)->latest();
    }

    public function creator(): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->morphTo();
    }

    public function notifications()
    {
        return $this->morphMany(Notification::class, 'notifiable');
    }

    public function otherParticipants()
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    /**
     * A driver's support chat no admin has answered yet — every admin may
     * see and claim it. Only `support` conversations ever qualify: a
     * driver's private chat with a carrier is theirs alone.
     */
    public function scopeUnclaimedSupport(Builder $query): Builder
    {
        return $query
            ->where('conversations.type', 'support')
            ->whereDoesntHave('participants', fn ($p) => $p->whereIn('participant_type', self::ADMIN_TYPES));
    }

    /** Only one project's conversations (izidriver | izicarrier), see ChatOwnership. */
    public function scopeOwnedBy(Builder $query, string $owner): Builder
    {
        return ChatOwnership::scope($query, $owner);
    }

    public function owner(): string
    {
        return ChatOwnership::of($this);
    }

    public function isSupport(): bool
    {
        return $this->type === 'support';
    }
}
