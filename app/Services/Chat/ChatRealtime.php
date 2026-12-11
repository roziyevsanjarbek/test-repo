<?php

namespace App\Services\Chat;

use App\Contracts\Admins\AdminDesk;
use App\Contracts\ChatNotifiable;
use App\Contracts\Drivers\DriverNotifier;
use App\Contracts\Events\IntegrationEvent;
use App\Contracts\Events\IntegrationEventPublisher;
use App\Contracts\HasDisplayName;
use App\Domain\Carrier\Access\AdminProfile;
use App\Domain\Carrier\Admin\CarrierAdmin;
use App\Events\ChatMessageReceived;
use App\Events\UnreadCountUpdated;
use App\Models\Admin;
use App\Models\Conversation;
use App\Models\Message;
use App\Support\Chat\ChatOwnership;
use App\Support\Split\Standalone;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Where the chat's real-time events, pushes and admin alerts go
 * (internal-api.md §3.2).
 *
 * The driver app and the admin panel listen only to IziDriver (its Reverb,
 * its pushes, its admins' Telegram). So for a conversation IziCarrier keeps,
 * whatever a driver or an admin should hear is relayed to IziDriver as a
 * `chat.broadcast` event (RelayChatBroadcast puts it on IziDriver's channels),
 * a driver's push goes through DriverNotifier and an admin's alert through
 * AdminDesk, which also says who the support admins are.
 *
 * The badge (`total_unread`) counts both projects: each side adds what the
 * other one last reported.
 *
 * In the monolith (no event delivery) everything happens here, as before.
 */
class ChatRealtime
{
    public const EVENT = 'chat.broadcast';

    /** Users of IziDriver's channels: they hear IziCarrier's chats through it. */
    private const IZIDRIVER_USERS = ['driver', 'admin'];

    public function __construct(
        private readonly IntegrationEventPublisher $publisher,
        private readonly DriverNotifier $driverNotifier,
        private readonly AdminDesk $adminDesk,
    ) {}

    /** IziCarrier's last unread total for a driver or admin, as relayed to IziDriver. */
    public static function carrierUnreadKey(string $type, int $id): string
    {
        return "chat:carrier-unread:{$type}:{$id}";
    }

    /** IziCarrier's conversation while the projects are apart: drivers and admins hear it through IziDriver. */
    public function relays(Conversation $conversation): bool
    {
        return $this->publisher->enabled() && ChatOwnership::of($conversation) === ChatOwnership::IZICARRIER;
    }

    /** One of IziDriver's own conversations while the projects are apart. */
    private function izidriverSideApart(Conversation $conversation): bool
    {
        return config('internal.carrier_gateway', 'inline') !== 'inline' && ChatOwnership::of($conversation) === ChatOwnership::IZIDRIVER;
    }

    /** Whose conversations a user's unread count covers here (null: all, the monolith). */
    public function unreadScope(Conversation $conversation, Model $recipient): ?string
    {
        return self::onIziDriver($recipient) && ($this->relays($conversation) || $this->izidriverSideApart($conversation))
            ? ChatOwnership::of($conversation)
            : null;
    }

    /** The user's unread messages in IziCarrier, as last reported, for IziDriver's own badges. */
    public function unreadElsewhere(Conversation $conversation, Model $recipient): int
    {
        return self::onIziDriver($recipient) && $this->izidriverSideApart($conversation)
            ? (int) Cache::get(self::carrierUnreadKey($recipient->getMorphClass(), (int) $recipient->getKey()), 0)
            : 0;
    }

    /** The admins every new support ticket goes to, until one of them answers. */
    public function staffAdmins(Conversation $conversation): Collection
    {
        return match (true) {
            // Standalone the support desk is IziCarrier's own (the class exists only there).
            Standalone::active() => CarrierAdmin::query()->supportStaff()->get(),
            $this->relays($conversation) => collect($this->adminDesk->staffIds())->map(fn (int $id) => AdminProfile::ofId($id)),
            default => Admin::query()->staff()->get(),
        };
    }

    /** A conversation's channel (support.{id}): here, and to IziDriver when its users may listen. */
    public function toConversation(Conversation $conversation, ShouldBroadcast $event): void
    {
        broadcast($event)->toOthers();

        $heardOnIziDriver = $conversation->isSupport()
            || $conversation->participants()->whereIn('participant_type', self::IZIDRIVER_USERS)->exists();

        if ($this->relays($conversation) && $heardOnIziDriver) {
            $this->relay('support.'.$conversation->getKey(), $event, ['socket' => request()?->header('X-Socket-ID')]);
        }
    }

    /** A user's badge (chat.unread.updated on {type}.{id}); a driver's or admin's goes to IziDriver. */
    public function unread(UnreadCountUpdated $event, Conversation $conversation, Model $recipient, int $totalHere): void
    {
        if (self::onIziDriver($recipient) && $this->relays($conversation)) {
            $this->relay($recipient->getMorphClass().'.'.$recipient->getKey(), $event, [
                'recipient' => ['type' => $recipient->getMorphClass(), 'id' => (int) $recipient->getKey()],
                'carrier_unread_total' => $totalHere,
            ]);

            return;
        }

        broadcast($event);
    }

    /** A web user's "new message" (chat.message.received on recipient.{type}.{id}). */
    public function received(ChatMessageReceived $event, Conversation $conversation, Model $recipient): void
    {
        if (self::onIziDriver($recipient) && $this->relays($conversation)) {
            $this->relay('recipient.'.$recipient->getMorphClass().'.'.$recipient->getKey(), $event, []);

            return;
        }

        broadcast($event);
    }

    /** A push to a driver, an alert to an admin, the usual way for everyone else. */
    public function notifyRecipient(Conversation $conversation, Message $message, Model $recipient): void
    {
        if ($this->relays($conversation) && $recipient->getMorphClass() === 'driver') {
            $sender = $message->sender;
            $this->driverNotifier->chatMessage(
                (int) $recipient->getKey(),
                (int) $conversation->getKey(),
                $sender instanceof HasDisplayName ? $sender->getDisplayName() : '',
                (string) ($message->preview ?? ''),
            );

            return;
        }

        if ($this->relays($conversation) && $recipient->getMorphClass() === 'admin') {
            $this->adminDesk->chatMessage((int) $recipient->getKey(), self::adminAlert($conversation, $message));

            return;
        }

        if ($recipient instanceof ChatNotifiable) {
            $recipient->notifyNewChatMessage($conversation, $message);
        }
    }

    /** The admin's Telegram text, as Admin::notifyNewChatMessage writes it. */
    private static function adminAlert(Conversation $conversation, Message $message): string
    {
        $driver = $conversation->participants()->where('participant_type', 'driver')->first()?->participant;

        return "📩 Yangi chat xabari!\n\n"
            .($driver ? "Haydovchi: {$driver->fio}\nTelefon: {$driver->phone_number}\n" : '')
            .'Xabar: '.($message->message ?? 'Fayl yuborildi');
    }

    private function relay(string $channel, ShouldBroadcast $event, array $extra): void
    {
        $this->publisher->publish(IntegrationEvent::make(self::EVENT, [
            'channel' => $channel,
            'event' => method_exists($event, 'broadcastAs') ? $event->broadcastAs() : $event::class,
            'data' => json_decode(json_encode($event->broadcastWith()), true),
            ...$extra,
        ]));
    }

    private static function onIziDriver(Model $user): bool
    {
        return in_array($user->getMorphClass(), self::IZIDRIVER_USERS, true);
    }
}
