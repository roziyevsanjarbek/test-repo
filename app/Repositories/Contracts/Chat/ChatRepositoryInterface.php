<?php

namespace App\Repositories\Contracts\Chat;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface ChatRepositoryInterface
{
    /*
    |--------------------------------------------------------------------------
    | Conversations
    |--------------------------------------------------------------------------
    */

    public function createConversation(array $data): Conversation;

    public function findPrivateConversationBetween(Model $a, Model $b): ?Conversation;

    /** The owner's own support conversation with the admins, if they have one. */
    public function findSupportConversationFor(Model $owner): ?Conversation;

    public function findWithParticipants(int $conversationId): Conversation;

    public function paginateConversationsFor(
        Model $participant,
        int $perPage,
        ?string $type,
        bool $includeUnclaimedSupportTickets,
        ?string $owner = null,
    ): LengthAwarePaginator;

    public function conversationsForNameSearch(Model $searcher, bool $includeUnclaimedSupportTickets = false, ?string $owner = null): Collection;

    public function updateConversation(Conversation $conversation, array $data): bool;

    /*
    |--------------------------------------------------------------------------
    | Participants
    |--------------------------------------------------------------------------
    */

    public function addParticipant(Conversation $conversation, Model $participant): void;

    public function removeParticipant(Conversation $conversation, Model $participant): void;

    public function isParticipant(Conversation $conversation, Model $participant): bool;

    /** @param  string|list<string>  $participantType */
    public function hasParticipantOfType(Conversation $conversation, string|array $participantType): bool;

    public function otherParticipantRows(Conversation $conversation, Model $exclude): Collection;

    public function updateParticipant(Conversation $conversation, Model $participant, array $data): void;

    /*
    |--------------------------------------------------------------------------
    | Messages
    |--------------------------------------------------------------------------
    */

    public function createMessage(Conversation $conversation, array $data): Message;

    public function updateMessage(Message $message, array $data): bool;

    public function deleteMessage(Message $message): bool;

    public function messageExistsInConversation(Conversation $conversation, int $messageId): bool;

    public function searchMessagesInConversation(Conversation $conversation, string $query, int $perPage): LengthAwarePaginator;

    public function conversationIdsForParticipant(Model $participant, bool $includeUnclaimedSupportTickets = false, ?string $owner = null): \Illuminate\Support\Collection;

    public function searchMessagesGlobally(\Illuminate\Support\Collection $conversationIds, string $query, int $perPage): LengthAwarePaginator;

    /*
    |--------------------------------------------------------------------------
    | Reads
    |--------------------------------------------------------------------------
    */

    public function unreadMessageIds(Conversation $conversation, Model $reader): \Illuminate\Support\Collection;

    public function insertMessageReads(array $rows): void;

    public function unreadMessagesFor(Model $reader, ?string $owner = null): Collection;

    public function readersOf(Message $message): Collection;
}
