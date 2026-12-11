<?php

namespace App\Services\Chat;

use App\Contracts\HasDisplayName;
use App\Events\ChatMessageReceived;
use App\Events\MessageDeleted;
use App\Events\MessageEdited;
use App\Events\MessageRead as MessageReadEvent;
use App\Events\SupportMessageSent;
use App\Events\UnreadCountUpdated;
use App\Exceptions\ApiException;
use App\Jobs\NotifyChatParticipantsJob;
use App\Models\Conversation;
use App\Models\Message;
use App\Repositories\Contracts\Chat\ChatRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

class ChatService
{
    public const SUPPORT_CONVERSATION_NAME = 'Qo‘llab-quvvatlash xizmati';

    public function __construct(
        private ChatRepositoryInterface $chatRepository,
        private ChatRealtime $realtime,
    ) {}

    /**
     * @throws Throwable
     */
    public function getOrCreatePrivateConversation(Model $a, Model $b): Conversation
    {
        $conversation = $this->chatRepository->findPrivateConversationBetween($a, $b);

        if ($conversation) {
            return $conversation;
        }

        return DB::transaction(function () use ($a, $b) {
            $conversation = $this->chatRepository->createConversation([
                'type' => 'private',
                'creator_id' => $a->id,
                'creator_type' => $a->getMorphClass(),
            ]);

            $this->chatRepository->addParticipant($conversation, $a);
            $this->chatRepository->addParticipant($conversation, $b);

            return $conversation;
        });
    }

    /**
     * A user's one support conversation with the admins — drivers and carriers
     * each get their own, created on first use with the user as
     * its only participant. Until an admin answers it is an unclaimed ticket
     * every admin can see; the first admin to reply joins it and it is
     * theirs from then on.
     *
     * @throws Throwable
     */
    public function getOrCreateSupportConversation(Model $owner): Conversation
    {
        return DB::transaction(function () use ($owner) {
            // Two taps at once must not open two tickets.
            $owner->newQuery()->whereKey($owner->getKey())->lockForUpdate()->first();

            if ($existing = $this->chatRepository->findSupportConversationFor($owner)) {
                return $existing;
            }

            $conversation = $this->chatRepository->createConversation([
                'type' => 'support',
                'status' => 'open',
                'name' => self::SUPPORT_CONVERSATION_NAME,
                'creator_id' => $owner->getKey(),
                'creator_type' => $owner->getMorphClass(),
            ]);

            $this->chatRepository->addParticipant($conversation, $owner);

            return $conversation;
        });
    }

    /**
     * @throws Throwable
     */
    public function createGroupConversation(Model $creator, array $participants, ?string $name = null): Conversation
    {
        return DB::transaction(function () use ($creator, $participants, $name) {
            $conversation = $this->chatRepository->createConversation([
                'type' => 'group',
                'name' => $name,
                'creator_id' => $creator->id,
                'creator_type' => $creator->getMorphClass(),
            ]);

            $this->chatRepository->addParticipant($conversation, $creator);

            foreach ($participants as $participant) {
                $this->chatRepository->addParticipant($conversation, $participant);
            }

            return $conversation;
        });
    }

    /**
     * @throws Throwable
     */
    public function getConversationById(int $conversationId): Conversation
    {
        return $this->chatRepository->findWithParticipants($conversationId);
    }

    /**
     * @throws Throwable
     */
    public function getConversationsFor(Model $participant, int $perPage = 20, ?string $type = null, ?string $owner = null)
    {
        $includeUnclaimedSupportTickets = self::isAdmin($participant);

        return $this->chatRepository->paginateConversationsFor(
            $participant,
            $perPage,
            $type,
            $includeUnclaimedSupportTickets,
            $owner,
        );
    }

    /**
     * @throws Throwable
     */
    public function addParticipant(Conversation $conversation, Model $participant): void
    {
        $this->chatRepository->addParticipant($conversation, $participant);
    }

    /**
     * @throws Throwable
     */
    public function removeParticipant(Conversation $conversation, Model $actor, Model $target): void
    {
        if ($conversation->type !== 'group') {
            throw new ApiException('response.chat.only_group_conversations', [], 422);
        }

        $actorIsSelf = $actor->id === $target->id && $actor->getMorphClass() === $target->getMorphClass();
        $actorIsCreator = $conversation->creator_id === $actor->id && $conversation->creator_type === $actor->getMorphClass();

        if (! $actorIsSelf && ! $actorIsCreator) {
            throw new ApiException('response.chat.not_group_owner', [], 403);
        }

        if (! $this->isParticipant($conversation, $target)) {
            throw new ApiException('response.chat.not_a_participant', [], 422);
        }

        $this->chatRepository->removeParticipant($conversation, $target);
    }

    /**
     * @throws Throwable
     */
    public function isParticipant(Conversation $conversation, Model $participant): bool
    {
        return $this->chatRepository->isParticipant($conversation, $participant);
    }

    /**
     * @throws Throwable
     */
    public function canAccessConversation(Conversation $conversation, Model $viewer): bool
    {
        if ($this->isParticipant($conversation, $viewer)) {
            return true;
        }

        // An unclaimed support ticket: any admin may open and claim it. Once an
        // admin has joined it is theirs alone, and a driver's private chat with
        // a carrier is never an admin's to open.
        return self::isAdmin($viewer)
            && $conversation->isSupport()
            && ! $this->chatRepository->hasParticipantOfType($conversation, Conversation::ADMIN_TYPES);
    }

    /**
     * @throws Throwable
     */
    public function sendMessage(Conversation $conversation, Model $sender, array $data): Message
    {
        $message = DB::transaction(function () use ($conversation, $sender, $data) {

            $this->ensureConversationOpen($conversation);

            if (! $this->canAccessConversation($conversation, $sender)) {
                throw new ApiException('response.chat.not_a_participant', [], 403);
            }

            if (! $this->isParticipant($conversation, $sender)) {
                $this->chatRepository->addParticipant($conversation, $sender);
            }

            if (! empty($data['reply_to_id'])) {
                $this->assertReplyBelongsToConversation($conversation, $data['reply_to_id']);
            }

            return $this->chatRepository->createMessage($conversation, [
                'sender_id' => $sender->id,
                'sender_type' => $sender->getMorphClass(),
                'message' => $data['message'] ?? null,
                'type' => $data['type'] ?? 'text',
                'reply_to_id' => $data['reply_to_id'] ?? null,
                'file_path' => $data['file_path'] ?? null,
                'audio_path' => $data['audio_path'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ])->load('sender.avatar');
        });

        $this->realtime->toConversation($conversation, new SupportMessageSent($message));

        NotifyChatParticipantsJob::dispatch(
            $conversation->id,
            $message->id,
            $sender->getMorphClass(),
            $sender->id,
        );

        return $message;
    }

    /**
     * @throws ApiException
     */
    public function editMessage(Message $message, Model $editor, string $newText): Message
    {
        $this->assertOwner($message, $editor);
        $this->assertEditable($message);
        $this->ensureConversationOpen($message->conversation);

        $this->chatRepository->updateMessage($message, [
            'message' => $newText,
            'edited_at' => now(),
        ]);

        $this->realtime->toConversation($message->conversation, new MessageEdited($message));

        return $message->fresh(['sender', 'replyTo.sender']);
    }

    /**
     * @throws ApiException
     */
    public function deleteMessage(Message $message, Model $actor): void
    {
        $this->assertOwner($message, $actor);

        $this->chatRepository->deleteMessage($message);

        $this->realtime->toConversation($message->conversation, new MessageDeleted($message->conversation_id, $message->id));
    }

    /**
     * @throws ApiException
     */
    public function searchInConversation(Conversation $conversation, Model $searcher, string $query, int $perPage = 30)
    {
        $this->assertParticipant($conversation, $searcher);

        return $this->chatRepository->searchMessagesInConversation($conversation, $query, $perPage);
    }

    /** $owner: only one project's conversations (ChatOwnership), for the driver chat gateway. */
    public function globalSearch(Model $searcher, string $query, int $perPage = 30, ?string $owner = null): array
    {
        $includeUnclaimedSupportTickets = self::isAdmin($searcher);

        $conversationIds = $this->chatRepository->conversationIdsForParticipant($searcher, $includeUnclaimedSupportTickets, $owner);

        $messages = $this->chatRepository->searchMessagesGlobally($conversationIds, $query, $perPage);

        return [
            'conversations' => $this->searchConversations($searcher, $query, owner: $owner),
            'messages' => $messages,
        ];
    }

    public function searchConversations(Model $searcher, string $query, int $limit = 20, ?string $owner = null)
    {
        $term = mb_strtolower(trim($query));

        if ($term === '') {
            return collect();
        }

        return $this->chatRepository->conversationsForNameSearch($searcher, self::isAdmin($searcher), $owner)
            ->map(function (Conversation $c) use ($searcher) {
                $other = $c->otherParticipants->first()?->participant;

                return [
                    'id' => $c->id,
                    'type' => $c->type,
                    'name' => $this->resolveConversationName($c, $searcher),
                    'avatar' => $c->type === 'group'
                        ? $c->avatar?->url()
                        : $other?->avatar?->url(),
                    'status' => $c->status,
                ];
            })
            ->filter(fn ($row) => $row['name'] && str_contains(mb_strtolower($row['name']), $term))
            ->take($limit)
            ->values();
    }

    /**
     * A support chat reads "Qo‘llab-quvvatlash xizmati" to the driver who
     * opened it and carries that driver's name for the admins, so an admin
     * can tell tickets apart at a glance.
     */
    public function resolveConversationName(Conversation $c, ?Model $viewer = null): ?string
    {
        if ($c->isSupport()) {
            $isOwner = $viewer === null
                || ((string) $viewer->getKey() === (string) $c->creator_id && $viewer->getMorphClass() === $c->creator_type);

            $creator = $isOwner ? null : $c->creator;

            return $creator instanceof HasDisplayName ? $creator->getDisplayName() : $c->name;
        }

        if ($c->type !== 'private') {
            return $c->name;
        }

        $other = $c->otherParticipants->first()?->participant;

        return $other instanceof HasDisplayName
            ? $other->getDisplayName()
            : null;
    }

    public function markAsRead(Conversation $conversation, Model $reader): void
    {
        $unreadIds = $this->chatRepository->unreadMessageIds($conversation, $reader);

        if ($unreadIds->isEmpty()) {
            return;
        }

        $now = now();

        $this->chatRepository->insertMessageReads(
            $unreadIds->map(fn ($id) => [
                'message_id' => $id,
                'reader_id' => $reader->id,
                'reader_type' => $reader->getMorphClass(),
                'read_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ])->toArray()
        );

        $this->chatRepository->updateParticipant($conversation, $reader, ['last_read_at' => $now]);

        $this->realtime->toConversation($conversation, new MessageReadEvent($conversation->id));

        $this->broadcastUnreadUpdate($conversation, $reader);
    }

    protected function broadcastUnreadUpdate(Conversation $conversation, Model $recipient): void
    {
        // Apart, a driver's count here covers this project's conversations;
        // the badge adds the other project's (ChatRealtime).
        $stats = $this->getUnreadStats($recipient, $this->realtime->unreadScope($conversation, $recipient));

        $this->realtime->unread(new UnreadCountUpdated(
            recipientType: $recipient->getMorphClass(),
            recipientId: $recipient->id,
            conversation: $conversation->loadMissing('lastMessage'),
            conversationUnreadCount: (int) ($stats['unread_by_conversation'][$conversation->id] ?? 0),
            totalUnreadCount: $stats['total'] + $this->realtime->unreadElsewhere($conversation, $recipient),
        ), $conversation, $recipient, $stats['total']);
    }

    public function muteConversation(Conversation $conversation, Model $participant, ?\Carbon\Carbon $until = null): void
    {
        // No `until` = muted until unmuted. (It used to store now(), which
        // isMuted() saw as already expired, so a plain mute never held.)
        $this->chatRepository->updateParticipant($conversation, $participant, [
            'is_muted' => true,
            'muted_until' => $until,
        ]);
    }

    public function unmuteConversation(Conversation $conversation, Model $participant): void
    {
        $this->chatRepository->updateParticipant($conversation, $participant, [
            'is_muted' => false,
            'muted_until' => null,
        ]);
    }

    public function pinConversation(Conversation $conversation, Model $participant): void
    {
        $this->assertParticipant($conversation, $participant);

        $this->chatRepository->updateParticipant($conversation, $participant, ['pinned_at' => now()]);
    }

    public function unpinConversation(Conversation $conversation, Model $participant): void
    {
        $this->chatRepository->updateParticipant($conversation, $participant, ['pinned_at' => null]);
    }

    public function readBy(Message $message)
    {
        return $this->chatRepository->readersOf($message)->map(fn ($r) => $r->reader);
    }

    public function closeConversation(Conversation $conversation): Conversation
    {
        $this->chatRepository->updateConversation($conversation, ['status' => 'closed']);

        return $conversation;
    }

    public function getUnreadStats(Model $reader, ?string $owner = null): array
    {
        $messages = $this->chatRepository->unreadMessagesFor($reader, $owner);

        $grouped = $messages->groupBy('conversation_id');

        return [
            'total' => $messages->count(),
            'unread_by_conversation' => $grouped->map->count(),
        ];
    }

    public function addParticipantToGroup(Conversation $conversation, Model $actor, Model $newParticipant): void
    {
        if ($conversation->type !== 'group') {
            throw new ApiException('response.chat.only_group_conversations', [], 422);
        }

        if (! $this->isParticipant($conversation, $actor)) {
            throw new ApiException('response.chat.not_a_participant', [], 403);
        }

        if ($this->isParticipant($conversation, $newParticipant)) {
            throw new ApiException('response.chat.already_a_participant', [], 422);
        }

        $this->chatRepository->addParticipant($conversation, $newParticipant);

        $this->chatRepository->createMessage($conversation, [
            'sender_id' => $actor->id,
            'sender_type' => $actor->getMorphClass(),
            'type' => 'system',
            'message' => $this->buildSystemMessage($actor, $newParticipant),
        ]);
    }

    protected function buildSystemMessage(Model $actor, Model $newParticipant): string
    {
        $actorName = $actor instanceof HasDisplayName ? $actor->getDisplayName() : 'User';
        $newName = $newParticipant instanceof HasDisplayName ? $newParticipant->getDisplayName() : 'User';

        return "{$actorName} guruhga {$newName}ni qo'shdi";
    }

    /**
     * An admin who answers support — App\Models\Admin here, IziDriver's admin
     * as IziCarrier knows one (AdminProfile, same morph alias), or standalone
     * one of IziCarrier's own admins.
     */
    public static function isAdmin(Model $user): bool
    {
        return in_array($user->getMorphClass(), Conversation::ADMIN_TYPES, true);
    }

    /*
    |--------------------------------------------------------------------------
    | Guard
    |--------------------------------------------------------------------------
    */

    protected function ensureConversationOpen(Conversation $conversation): void
    {
        if ($conversation->status === 'closed') {
            throw new ApiException('response.chat.conversation_closed', [], 403);
        }
    }

    public function notifyOtherParticipants(Conversation $conversation, Message $message, Model $sender): void
    {
        // No admin has taken this support ticket yet, so there is nobody on
        // it to tell — every admin hears it instead, until one answers.
        if ($conversation->isSupport() && ! $this->chatRepository->hasParticipantOfType($conversation, Conversation::ADMIN_TYPES)) {
            foreach ($this->realtime->staffAdmins($conversation) as $admin) {
                $this->broadcastUnreadUpdate($conversation, $admin);
                $this->realtime->received(new ChatMessageReceived($admin->getMorphClass(), $admin->id, $conversation, $message), $conversation, $admin);
                $this->realtime->notifyRecipient($conversation, $message, $admin);
            }
        }

        $others = $this->chatRepository->otherParticipantRows($conversation, $sender);

        foreach ($others as $row) {
            $recipient = $row->participant; // morphTo

            if (! $recipient) {
                continue;
            }

            $this->broadcastUnreadUpdate($conversation, $recipient);

            if ($this->isMuted($row)) {
                continue;
            }

            // The Driver has the app and gets a push; everyone else is on the
            // web and hears it in real time.
            if ($recipient->getMorphClass() !== 'driver') {
                $this->realtime->received(new ChatMessageReceived($recipient->getMorphClass(), $recipient->id, $conversation, $message), $conversation, $recipient);
            }

            $this->realtime->notifyRecipient($conversation, $message, $recipient);
        }
    }

    protected function assertReplyBelongsToConversation(Conversation $conversation, int $replyToId): void
    {
        if (! $this->chatRepository->messageExistsInConversation($conversation, $replyToId)) {
            throw new ApiException('response.chat.reply_not_in_conversation', [], 422);
        }
    }

    /**
     * @throws ApiException
     */
    protected function assertOwner(Message $message, Model $actor): void
    {
        if ($message->sender_id !== $actor->id || $message->sender_type !== $actor->getMorphClass()) {
            throw new ApiException('response.chat.not_message_owner', [], 403);
        }
    }

    /**
     * @throws ApiException
     */
    protected function assertEditable(Message $message): void
    {
        if ($message->type !== 'text') {
            throw new ApiException('response.chat.only_text_messages_editable', [], 422);
        }
    }

    protected function isMuted($row): bool
    {
        if (! $row->is_muted) {
            return false;
        }

        if ($row->muted_until && $row->muted_until->isPast()) {
            $row->update([
                'is_muted' => false,
                'muted_until' => null,
            ]);

            return false;
        }

        return true;
    }

    /**
     * @throws Throwable
     * @throws ApiException
     */
    protected function assertParticipant(Conversation $conversation, Model $participant): void
    {
        if (! $this->isParticipant($conversation, $participant)) {
            throw new ApiException('response.chat.not_a_participant', [], 403);
        }
    }
}
