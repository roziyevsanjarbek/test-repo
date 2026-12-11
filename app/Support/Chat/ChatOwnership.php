<?php

namespace App\Support\Chat;

use App\Models\Conversation;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which project keeps a conversation after the split (internal-api.md §3.2):
 *
 *   izicarrier — a carrier takes part in it or opened it: driver ↔ carrier
 *                chats, carrier ↔ admin support, groups with a carrier;
 *   izidriver  — everything else: driver ↔ admin support, driver ↔ driver,
 *                driver ↔ admin.
 *
 * In the monolith both live in one table; the driver chat gateway uses this
 * to send a driver's request to the project that will hold the conversation.
 * After the split each database simply holds its own conversations, and new
 * IziDriver ones start at FIRST_IZIDRIVER_ID so the ids never collide.
 */
final class ChatOwnership
{
    public const IZIDRIVER = 'izidriver';

    public const IZICARRIER = 'izicarrier';

    /** AUTO_INCREMENT of IziDriver's conversations table after the split (phase 8). */
    public const FIRST_IZIDRIVER_ID = 1_000_000_000;

    /** Request attribute naming the project whose conversations a chat request may see (ScopeChatToOwner). */
    public const REQUEST_ATTRIBUTE = 'chat.owner';

    private const CARRIER = 'carrier';

    public static function of(Conversation $conversation): string
    {
        if ($conversation->creator_type === self::CARRIER) {
            return self::IZICARRIER;
        }

        $hasCarrier = $conversation->relationLoaded('participants')
            ? $conversation->participants->contains('participant_type', self::CARRIER)
            : $conversation->participants()->where('participant_type', self::CARRIER)->exists();

        return $hasCarrier ? self::IZICARRIER : self::IZIDRIVER;
    }

    /**
     * Owner of a conversation about to be created with these participant
     * types (morph aliases, the creator's included).
     *
     * @param  iterable<string>  $participantTypes
     */
    public static function forParticipants(iterable $participantTypes): string
    {
        foreach ($participantTypes as $type) {
            if ($type === self::CARRIER) {
                return self::IZICARRIER;
            }
        }

        return self::IZIDRIVER;
    }

    /** Limits a conversations query to one project's conversations. */
    public static function scope(Builder $query, string $owner): Builder
    {
        $carrierSide = fn (Builder $q) => $q
            ->where('conversations.creator_type', self::CARRIER)
            ->orWhereHas('participants', fn (Builder $p) => $p->where('participant_type', self::CARRIER));

        return $owner === self::IZICARRIER
            ? $query->where($carrierSide)
            : $query->whereNot($carrierSide);
    }
}
