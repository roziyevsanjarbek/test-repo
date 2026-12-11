<?php

namespace App\Http\Middleware;

use App\Models\Conversation;
use App\Models\Message;
use App\Support\Chat\ChatOwnership;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `chat.owner:izicarrier` on the chat endpoints IziCarrier serves to the
 * driver gateway: the lists show only IziCarrier's conversations, and a
 * conversation or message of the other project is not found — as it will
 * not be, in IziCarrier's own database, after the split.
 *
 * Runs after the route bindings.
 */
class ScopeChatToOwner
{
    public const ALIAS = 'chat.owner';

    public function handle(Request $request, Closure $next, string $owner): Response
    {
        $request->attributes->set(ChatOwnership::REQUEST_ATTRIBUTE, $owner);

        $conversation = $request->route('conversation');
        if ($conversation instanceof Conversation && $conversation->owner() !== $owner) {
            throw (new ModelNotFoundException)->setModel(Conversation::class, [$conversation->getKey()]);
        }

        $message = $request->route('message');
        if ($message instanceof Message && $message->conversation?->owner() !== $owner) {
            throw (new ModelNotFoundException)->setModel(Message::class, [$message->getKey()]);
        }

        return $next($request);
    }
}
