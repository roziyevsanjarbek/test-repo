<?php

namespace App\Repositories\Chat;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageRead;
use App\Repositories\Contracts\Chat\ChatRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection as SupportCollection;

class ChatRepository implements ChatRepositoryInterface
{
    /*
    |--------------------------------------------------------------------------
    | Conversations
    |--------------------------------------------------------------------------
    */

    public function createConversation(array $data): Conversation
    {
        return Conversation::create($data);
    }

    public function findPrivateConversationBetween(Model $a, Model $b): ?Conversation
    {
        return Conversation::query()
            ->where('type', 'private')
            ->whereHas('participants', fn ($q) => $q
                ->where('participant_id', $a->id)
                ->where('participant_type', $a->getMorphClass()))
            ->whereHas('participants', fn ($q) => $q
                ->where('participant_id', $b->id)
                ->where('participant_type', $b->getMorphClass()))
            ->first();
    }

    public function findSupportConversationFor(Model $owner): ?Conversation
    {
        return Conversation::query()
            ->where('type', 'support')
            ->where('creator_id', $owner->id)
            ->where('creator_type', $owner->getMorphClass())
            ->first();
    }

    public function findWithParticipants(int $conversationId): Conversation
    {
        return Conversation::with('participants.participant')->findOrFail($conversationId);
    }

    public function paginateConversationsFor(
        Model $participant,
        int $perPage,
        ?string $type,
        bool $includeUnclaimedSupportTickets,
        ?string $owner = null,
    ): LengthAwarePaginator {
        $morphClass = $participant->getMorphClass();

        $query = Conversation::query()
            ->select('conversations.*')
            ->when($owner, fn ($query) => $query->ownedBy($owner))
            ->when($type, function ($query) use ($type) {
                $query->where('type', $type);
            })
            ->leftJoin('conversation_participants as my_participation', function ($join) use ($participant, $morphClass) {
                $join->on('my_participation.conversation_id', '=', 'conversations.id')
                    ->where('my_participation.participant_id', $participant->id)
                    ->where('my_participation.participant_type', $morphClass);
            });

        if ($includeUnclaimedSupportTickets) {
            $query->where(function ($q) {
                $q->whereNotNull('my_participation.id')
                    ->orWhere(fn ($support) => $support->unclaimedSupport());
            });
        } else {
            $query->whereNotNull('my_participation.id');
        }

        return $query
            ->with([
                'creator',
                'participants' => fn ($q) => $q
                    ->where('participant_id', $participant->id)
                    ->where('participant_type', $morphClass),
                'otherParticipants' => fn ($q) => $q
                    ->with('participant.avatar')
                    ->where(function ($sub) use ($participant, $morphClass) {
                        $sub->where('participant_id', '!=', $participant->id)
                            ->orWhere('participant_type', '!=', $morphClass);
                    }),
            ])
            ->withMax('messages', 'created_at')
            ->orderByRaw('my_participation.pinned_at IS NULL')
            ->orderByDesc('my_participation.pinned_at')
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('conversations.id') // a stable order, so two lists can be merged
            ->paginate($perPage);
    }

    public function conversationsForNameSearch(Model $searcher, bool $includeUnclaimedSupportTickets = false, ?string $owner = null): Collection
    {
        $morphClass = $searcher->getMorphClass();

        return Conversation::query()
            ->when($owner, fn ($query) => $query->ownedBy($owner))
            ->where(function ($q) use ($searcher, $morphClass, $includeUnclaimedSupportTickets) {
                $q->whereHas('participants', fn ($p) => $p
                    ->where('participant_id', $searcher->id)
                    ->where('participant_type', $morphClass));

                if ($includeUnclaimedSupportTickets) {
                    $q->orWhere(fn ($support) => $support->unclaimedSupport());
                }
            })
            ->with([
                'creator',
                'otherParticipants' => fn ($q) => $q
                    ->with('participant.avatar')
                    ->where(function ($sub) use ($searcher, $morphClass) {
                        $sub->where('participant_id', '!=', $searcher->id)
                            ->orWhere('participant_type', '!=', $morphClass);
                    }),
                'avatar',
            ])
            ->orderBy('conversations.id')
            ->get();
    }

    public function updateConversation(Conversation $conversation, array $data): bool
    {
        return $conversation->update($data);
    }

    /*
    |--------------------------------------------------------------------------
    | Participants
    |--------------------------------------------------------------------------
    */

    public function addParticipant(Conversation $conversation, Model $participant): void
    {
        try {
            $conversation->participants()->firstOrCreate([
                'participant_id' => $participant->id,
                'participant_type' => $participant->getMorphClass(),
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            // Another request already added this participant concurrently.
        }
    }

    public function removeParticipant(Conversation $conversation, Model $participant): void
    {
        $conversation->participants()
            ->where('participant_id', $participant->id)
            ->where('participant_type', $participant->getMorphClass())
            ->delete();
    }

    public function isParticipant(Conversation $conversation, Model $participant): bool
    {
        return $conversation->participants()
            ->where('participant_id', $participant->id)
            ->where('participant_type', $participant->getMorphClass())
            ->exists();
    }

    /** @param  string|list<string>  $participantType */
    public function hasParticipantOfType(Conversation $conversation, string|array $participantType): bool
    {
        return $conversation->participants()
            ->whereIn('participant_type', (array) $participantType)
            ->exists();
    }

    public function otherParticipantRows(Conversation $conversation, Model $exclude): Collection
    {
        return $conversation->participants()
            ->where(function ($q) use ($exclude) {
                $q->where('participant_id', '!=', $exclude->id)
                    ->orWhere('participant_type', '!=', $exclude->getMorphClass());
            })
            ->get();
    }

    public function updateParticipant(Conversation $conversation, Model $participant, array $data): void
    {
        $conversation->participants()
            ->where('participant_id', $participant->id)
            ->where('participant_type', $participant->getMorphClass())
            ->update($data);
    }

    /*
    |--------------------------------------------------------------------------
    | Messages
    |--------------------------------------------------------------------------
    */

    public function createMessage(Conversation $conversation, array $data): Message
    {
        return $conversation->messages()->create($data);
    }

    public function updateMessage(Message $message, array $data): bool
    {
        return $message->update($data);
    }

    public function deleteMessage(Message $message): bool
    {
        return $message->delete(); // soft delete
    }

    public function messageExistsInConversation(Conversation $conversation, int $messageId): bool
    {
        return $conversation->messages()->whereKey($messageId)->exists();
    }

    public function searchMessagesInConversation(Conversation $conversation, string $query, int $perPage): LengthAwarePaginator
    {
        return $conversation->messages()
            ->where(fn ($q) => $this->applySearch($q, $query))
            ->with(['sender', 'replyTo.sender'])
            ->latest()
            ->paginate($perPage);
    }

    public function conversationIdsForParticipant(Model $participant, bool $includeUnclaimedSupportTickets = false, ?string $owner = null): SupportCollection
    {
        return Conversation::query()
            ->when($owner, fn ($query) => $query->ownedBy($owner))
            ->where(function ($q) use ($participant, $includeUnclaimedSupportTickets) {
                $q->whereHas('participants', fn ($p) => $p
                    ->where('participant_id', $participant->id)
                    ->where('participant_type', $participant->getMorphClass()));

                if ($includeUnclaimedSupportTickets) {
                    $q->orWhere(fn ($support) => $support->unclaimedSupport());
                }
            })
            ->pluck('id');
    }

    public function searchMessagesGlobally(SupportCollection $conversationIds, string $query, int $perPage): LengthAwarePaginator
    {
        return Message::query()
            ->whereIn('conversation_id', $conversationIds)
            ->where(fn ($q) => $this->applySearch($q, $query))
            ->with(['sender', 'conversation'])
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    protected function applySearch($query, string $term): void
    {
        $term = trim($term);
        $escaped = str_replace(['%', '_'], ['\%', '\_'], $term);
        $query->where('message', 'like', "%{$escaped}%");
    }

    /*
    |--------------------------------------------------------------------------
    | Reads
    |--------------------------------------------------------------------------
    */

    public function unreadMessageIds(Conversation $conversation, Model $reader): SupportCollection
    {
        return $conversation->messages()
            ->where(function ($q) use ($reader) {
                $q->where('sender_id', '!=', $reader->id)
                    ->orWhere('sender_type', '!=', $reader->getMorphClass());
            })
            ->whereDoesntHave('reads', fn ($q) => $q
                ->where('reader_id', $reader->id)
                ->where('reader_type', $reader->getMorphClass()))
            ->pluck('id');
    }

    public function insertMessageReads(array $rows): void
    {
        MessageRead::insert($rows);
    }

    public function unreadMessagesFor(Model $reader, ?string $owner = null): Collection
    {
        // An admin's unread count includes the support queue — tickets no
        // admin has answered yet — so a new ticket shows up on the badge.
        $conversationIds = $this->conversationIdsForParticipant($reader, in_array($reader->getMorphClass(), Conversation::ADMIN_TYPES, true), $owner);

        return Message::query()
            ->whereIn('conversation_id', $conversationIds)
            ->where(function ($q) use ($reader) {
                $q->where('sender_id', '!=', $reader->id)
                    ->orWhere('sender_type', '!=', $reader->getMorphClass());
            })
            ->whereDoesntHave('reads', fn ($q) => $q
                ->where('reader_id', $reader->id)
                ->where('reader_type', $reader->getMorphClass()))
            ->get(['id', 'conversation_id']);
    }

    public function readersOf(Message $message): Collection
    {
        return $message->reads()->with('reader')->get();
    }
}
