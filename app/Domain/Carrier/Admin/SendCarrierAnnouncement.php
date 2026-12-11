<?php

namespace App\Domain\Carrier\Admin;

use App\Domain\Carrier\Models\Carrier;
use App\Models\Notification;
use App\Services\Shared\BroadcastService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Section 6: a message from an admin to carriers (IziCarrier's own, or connected
 * IziDriver's through the admin gateway). Each carrier gets
 * it in the panel's notification list (type `announcement`) and its unread
 * badge moves; the text is the admin's own, not a translation key.
 */
class SendCarrierAnnouncement implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const TYPE = 'announcement';

    public int $tries = 1;

    /**
     * @param  array{audience: string, status?: string|null, carrier_ids?: list<int>|null}  $audience
     */
    public function __construct(
        public readonly int $adminId,
        public readonly string $title,
        public readonly string $message,
        public readonly array $audience,
        public readonly string $adminType = 'carrier_admin',
    ) {
        $this->afterCommit();
    }

    /**
     * @param  array{audience: string, status?: string|null, carrier_ids?: list<int>|null}  $audience
     */
    public static function recipients(array $audience): Builder
    {
        return Carrier::query()
            ->when($audience['audience'] === 'status', fn ($q) => $q->where('status', $audience['status']))
            ->when($audience['audience'] === 'carriers', fn ($q) => $q->whereKey($audience['carrier_ids'] ?? []));
    }

    public function handle(BroadcastService $broadcast): void
    {
        self::recipients($this->audience)->select('id')->chunkById(200, function ($carriers) use ($broadcast) {
            foreach ($carriers as $carrier) {
                Notification::query()->create([
                    'recipient_type' => $carrier->getMorphClass(),
                    'recipient_id' => $carrier->id,
                    'title' => $this->title,
                    'message' => $this->message,
                    'type' => self::TYPE,
                    'notifiable_type' => $this->adminType,
                    'notifiable_id' => $this->adminId,
                    'is_read' => false,
                ]);

                try {
                    $broadcast->recipientStatusUpdated($carrier, $this->adminType, $this->adminId, self::TYPE);
                } catch (Throwable $e) {
                    // The notification is stored; only the live badge update failed.
                    Log::warning('Carrier announcement broadcast failed', ['carrier_id' => $carrier->id, 'message' => $e->getMessage()]);
                }
            }
        });
    }
}
