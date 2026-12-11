<?php

namespace App\Http\Controllers\Chat;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Chat\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\Chat\ChatService;
use App\Support\Chat\ChatOwnership;
use App\Support\Split\Standalone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function __construct(private ChatService $chatService) {}

    /**
     * @throws ApiException
     */
    protected function currentSender(): Model
    {
        // carrier_admin: IziCarrier's own admins, answering support when standalone.
        foreach (['driver', 'admin', 'carrier', 'carrier_admin'] as $guard) {
            if (Auth::guard($guard)->check()) {
                $user = Auth::guard($guard)->user();

                if ($user instanceof Model) {
                    return $user;
                }
            }
        }

        throw new ApiException('response.chat.unauthenticated', [], 401);
    }

    /**
     * @throws ApiException
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        $sender = $this->currentSender();

        $perPage = (int) $request->query('per_page', 20);
        $type = $request->query('type');
        $owner = $this->owner($request);
        $conversations = $this->chatService->getConversationsFor($sender, $perPage, $type, $owner);
        $conversations->getCollection()->load('lastMessage');
        $unread = $this->chatService->getUnreadStats($sender, $owner)['unread_by_conversation'];

        return response()->json([
            'data' => $conversations->getCollection()->map(function (Conversation $c) use ($sender, $unread) {

                $myParticipation = $c->participants
                    ->firstWhere(fn ($p) => $p->participant_id === $sender->id &&
                        $p->participant_type === $sender->getMorphClass()
                    );

                $otherParticipant = $c->otherParticipants->first();

                $avatar = $c->type === 'group'
                    ? $c->avatar?->url()
                    : $otherParticipant?->participant?->avatar?->url();

                return [
                    'id' => $c->id,
                    'type' => $c->type,
                    'name' => $this->chatService->resolveConversationName($c, $sender),
                    'avatar' => $avatar,
                    'status' => $c->status,
                    // The other side of a private chat (null for groups), so the
                    // client can open their profile.
                    'participant' => $c->type === 'group' || ! $otherParticipant
                        ? null
                        : MessageResource::card($otherParticipant->participant, $otherParticipant->participant_type, $otherParticipant->participant_id),
                    'last_message' => $c->lastMessage?->preview,
                    'last_message_at' => $c->lastMessage?->created_at,
                    'last_message_mine' => $c->lastMessage
                        && (int) $c->lastMessage->sender_id === (int) $sender->id
                        && $c->lastMessage->sender_type === $sender->getMorphClass(),
                    'unread_count' => (int) ($unread[$c->id] ?? 0),
                    // Admin view of support: no admin has answered yet, so any of them may take it.
                    'is_unclaimed_support' => $c->type === 'support' && ChatService::isAdmin($sender) && ! $myParticipation,
                    'is_muted' => (bool) $myParticipation?->is_muted,
                    'muted_until' => $myParticipation?->muted_until,
                    'is_pinned' => $myParticipation?->pinned_at !== null,
                    'pinned_at' => $myParticipation?->pinned_at,
                ];
            }),
            'meta' => [
                'current_page' => $conversations->currentPage(),
                'last_page' => $conversations->lastPage(),
                'per_page' => $conversations->perPage(),
                'total' => $conversations->total(),
            ],
        ]);
    }

    /**
     * @throws ApiException
     */
    public function show(Conversation $conversation): \Illuminate\Http\JsonResponse
    {
        $sender = $this->currentSender();

        if (! $this->chatService->canAccessConversation($conversation, $sender)) {
            throw new ApiException('response.chat.not_a_participant', [], 403);
        }

        $conversation->loadMissing([
            'otherParticipants' => fn ($q) => $q
                ->with('participant.avatar')
                ->where(function ($sub) use ($sender) {
                    $sub->where('participant_id', '!=', $sender->id)
                        ->orWhere('participant_type', '!=', $sender->getMorphClass());
                }),
            'avatar',
        ]);

        $otherParticipant = $conversation->otherParticipants->first();

        $conversationInfo = [
            'id' => $conversation->id,
            'type' => $conversation->type,
            'name' => $this->chatService->resolveConversationName($conversation, $sender),
            'avatar' => $conversation->type === 'group'
                ? $conversation->avatar?->url()
                : $otherParticipant?->participant?->avatar?->url(),
            'status' => $conversation->status,
            'participant' => $conversation->type === 'group' || ! $otherParticipant
                ? null
                : MessageResource::card($otherParticipant->participant, $otherParticipant->participant_type, $otherParticipant->participant_id),
        ];

        $messages = $conversation->messages()
            ->with(['sender.avatar', 'replyTo.sender'])
            ->withCount('reads')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(30);

        $messages->setCollection(
            $messages->getCollection()->reverse()->values()
        );
        $messages = $this->publicMessages($messages);

        return response()->json([
            'conversation' => $conversationInfo,
            'data' => $messages,
        ]);
    }

    /**
     * @throws ApiException
     */
    /**
     * The caller's support chat with the admins (driver or carrier):
     * opened (created on first use) and returned exactly like show(). The
     * user then writes with POST conversations/{id}/messages as in any other
     * conversation. Admins answer support, they never open one.
     */
    public function support(): \Illuminate\Http\JsonResponse
    {
        $sender = $this->currentSender();

        if (ChatService::isAdmin($sender)) {
            throw new ApiException('response.chat.support_not_for_admins', [], 403);
        }

        return $this->show($this->chatService->getOrCreateSupportConversation($sender));
    }

    public function storePrivate(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'participant_id' => ['required', 'integer'],
            'participant_type' => ['required', 'string', 'in:driver,admin,carrier'],
        ]);

        $this->refuseDriversWhenStandalone([$data['participant_type']]);
        $sender = $this->currentSender();

        $otherModelClass = Relation::getMorphedModel($data['participant_type'])
            ?? throw new ApiException('response.chat.invalid_participant_type', [], 422);

        $other = $otherModelClass::findOrFail($data['participant_id']);

        if ($other->is($sender) && $other->getMorphClass() === $sender->getMorphClass()) {
            throw new ApiException('response.chat.cannot_chat_with_yourself', [], 422);
        }

        $conversation = $this->chatService->getOrCreatePrivateConversation($sender, $other);

        return response()->json(['data' => $conversation]);
    }

    /**
     * @throws ApiException
     */
    public function storeGroup(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'participants' => ['required', 'array', 'min:1'],
            'participants.*.id' => ['required', 'integer'],
            'participants.*.type' => ['required', 'string', 'in:driver,admin,carrier'],
        ]);

        $this->refuseDriversWhenStandalone(array_column($data['participants'], 'type'));
        $sender = $this->currentSender();

        $participants = collect($data['participants'])->map(function ($p) {
            $modelClass = \Illuminate\Database\Eloquent\Relations\Relation::getMorphedModel($p['type']);

            return $modelClass::findOrFail($p['id']);
        })->all();

        $conversation = $this->chatService->createGroupConversation($sender, $participants, $data['name'] ?? null);

        return response()->json(['data' => $conversation]);
    }

    /**
     * @throws ApiException
     */
    public function sendMessage(Request $request, Conversation $conversation): \Illuminate\Http\JsonResponse
    {
        $fileRules = ['file', 'max:20480']; // 20 MB

        if ($request->input('type') === 'image') {
            $fileRules[] = 'required';
            $fileRules[] = 'mimes:jpg,jpeg,png,gif,webp';
        } elseif ($request->input('type') === 'audio') {
            $fileRules[] = 'required';
            $fileRules[] = 'mimes:mp3,wav,m4a,ogg,aac,webm,mp4';
        } else {
            $fileRules = ['prohibited'];
        }

        // `system` messages are written by the server only (e.g. "X joined").
        $data = $request->validate([
            'message' => ['nullable', 'required_if:type,text', 'string', 'max:5000'],
            'type' => ['required', 'in:text,image,location,audio'],
            'file' => $fileRules,
            'latitude' => ['nullable', 'required_if:type,location', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_if:type,location', 'numeric', 'between:-180,180'],
            'reply_to_id' => ['nullable', 'integer'],
        ]);
        if (isset($data['message'])) {
            $data['message'] = trim($data['message']);
        }

        $sender = $this->currentSender();

        // Before anything touches the disk: a stranger's upload is never stored.
        if (! $this->chatService->canAccessConversation($conversation, $sender)) {
            throw new ApiException('response.chat.not_a_participant', [], 403);
        }

        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('chat', 'public');

            if ($data['type'] === 'audio') {
                $data['audio_path'] = $path;
            } else {
                $data['file_path'] = $path;
            }
        }

        $message = $this->chatService->sendMessage($conversation, $sender, $data);
        $message->load(['sender.avatar', 'replyTo.sender'])->loadCount('reads');

        return response()->json(['data' => MessageResource::make($message)->resolve($request)], 201);
    }

    /**
     * @throws ApiException
     */
    public function updateMessage(Request $request, Message $message): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $sender = $this->currentSender();

        $message = $this->chatService->editMessage($message, $sender, $data['message']);
        $message->load(['sender.avatar', 'replyTo.sender'])->loadCount('reads');

        return response()->json(['data' => MessageResource::make($message)->resolve($request)]);
    }

    /**
     * @throws ApiException
     */
    public function destroyMessage(Message $message): \Illuminate\Http\JsonResponse
    {
        $sender = $this->currentSender();

        $this->chatService->deleteMessage($message, $sender);

        return response()->json(['status' => 'ok']);
    }

    /**
     * @throws ApiException
     */
    public function searchInConversation(Request $request, Conversation $conversation): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:255'],
        ]);

        $sender = $this->currentSender();

        $messages = $this->chatService->searchInConversation($conversation, $sender, $data['q']);

        return response()->json(['data' => $this->publicMessages($messages)]);
    }

    /**
     * @throws ApiException
     */
    public function globalSearch(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $sender = $this->currentSender();

        $results = $this->chatService->globalSearch($sender, $data['q'], (int) ($data['per_page'] ?? 30), $this->owner($request));

        return response()->json([
            'data' => [
                'conversations' => $results['conversations'],
                'messages' => $this->publicMessages($results['messages']),
            ],
        ]);
    }

    /**
     * @throws ApiException
     */
    public function mute(Request $request, Conversation $conversation): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'until' => ['nullable', 'date', 'after:now'],
        ]);

        $sender = $this->currentSender();

        if (! $this->chatService->isParticipant($conversation, $sender)) {
            throw new ApiException('response.chat.not_a_participant', [], 403);
        }

        $this->chatService->muteConversation(
            $conversation,
            $sender,
            isset($data['until']) ? \Carbon\Carbon::parse($data['until']) : null
        );

        return response()->json(['status' => 'ok']);
    }

    /**
     * @throws ApiException
     */
    public function unmute(Conversation $conversation): \Illuminate\Http\JsonResponse
    {
        $sender = $this->currentSender();

        $this->chatService->unmuteConversation($conversation, $sender);

        return response()->json(['status' => 'ok']);
    }

    /**
     * @throws ApiException
     */
    public function pin(Conversation $conversation): \Illuminate\Http\JsonResponse
    {
        $sender = $this->currentSender();

        $this->chatService->pinConversation($conversation, $sender);

        return response()->json(['status' => 'ok']);
    }

    /**
     * @throws ApiException
     */
    public function unpin(Conversation $conversation): \Illuminate\Http\JsonResponse
    {
        $sender = $this->currentSender();

        $this->chatService->unpinConversation($conversation, $sender);

        return response()->json(['status' => 'ok']);
    }

    /**
     * @throws ApiException
     */
    public function markAsRead(Conversation $conversation): \Illuminate\Http\JsonResponse
    {
        $sender = $this->currentSender();

        if (! $this->chatService->canAccessConversation($conversation, $sender)) {
            throw new ApiException('response.chat.not_a_participant', [], 403);
        }
        $this->chatService->markAsRead($conversation, $sender);

        return response()->json(['status' => 'ok']);
    }

    /**
     * @throws ApiException
     */
    public function unreadStats(Request $request): \Illuminate\Http\JsonResponse
    {
        $sender = $this->currentSender();

        return response()->json(['data' => $this->chatService->getUnreadStats($sender, $this->owner($request))]);
    }

    /**
     * @throws ApiException
     */
    public function addParticipant(Request $request, Conversation $conversation): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'participant_id' => ['required', 'integer'],
            'participant_type' => ['required', 'string', 'in:driver,admin,carrier'],
        ]);

        $sender = $this->currentSender();

        $modelClass = \Illuminate\Database\Eloquent\Relations\Relation::getMorphedModel($data['participant_type'])
            ?? throw new ApiException('response.chat.invalid_participant_type', [], 422);

        $newParticipant = $modelClass::findOrFail($data['participant_id']);

        $this->chatService->addParticipantToGroup($conversation, $sender, $newParticipant);

        return response()->json(['status' => 'ok']);
    }

    /**
     * @throws ApiException
     */
    public function removeParticipant(Request $request, Conversation $conversation): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'participant_id' => ['required', 'integer'],
            'participant_type' => ['required', 'string', 'in:driver,admin,carrier'],
        ]);

        $sender = $this->currentSender();

        if (! $this->chatService->isParticipant($conversation, $sender)) {
            throw new ApiException('response.chat.not_a_participant', [], 403);
        }

        $modelClass = \Illuminate\Database\Eloquent\Relations\Relation::getMorphedModel($data['participant_type'])
            ?? throw new ApiException('response.chat.invalid_participant_type', [], 422);
        $target = $modelClass::findOrFail($data['participant_id']);

        $this->chatService->removeParticipant($conversation, $sender, $target);

        return response()->json(['status' => 'ok']);
    }

    /**
     * Set on the driver chat gateway's requests: the lists show only this
     * project's conversations (ChatOwnership). Null in the monolith: all.
     */
    private function owner(Request $request): ?string
    {
        return $request->attributes->get(ChatOwnership::REQUEST_ATTRIBUTE);
    }

    /** A page of messages with every sender reduced to its public card (same pagination shape as before). */
    private function publicMessages(LengthAwarePaginator $messages): LengthAwarePaginator
    {
        return $messages->through(fn (Message $m) => MessageResource::make($m)->resolve(request()));
    }

    /** A standalone IziCarrier has no driver app: no new chat with a driver (old ones stay readable). */
    private function refuseDriversWhenStandalone(array $types): void
    {
        if (Standalone::active() && in_array('driver', $types, true)) {
            throw new ApiException('response.chat.invalid_participant_type', [], 422);
        }
    }
}
