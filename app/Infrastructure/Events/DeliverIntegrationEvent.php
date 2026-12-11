<?php

namespace App\Infrastructure\Events;

use App\Support\Internal\InternalClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Delivers one integration event to the other project's /internal/v1/events,
 * retrying 1m, 5m, 30m, 2h, 12h (internal-api.md §4). A 4xx other than
 * 401/408/429 is a bad event, not a passing failure, and is not retried.
 */
class DeliverIntegrationEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 6;

    public function __construct(public readonly array $event) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 1800, 7200, 43200];
    }

    public function handle(InternalClient $client): void
    {
        $answer = $client->send(
            (string) config('internal.event_delivery'),
            (string) config('internal.event_target_url'),
            'POST',
            '/internal/v1/events',
            $this->event,
        );

        $status = $answer['status'];
        if ($status >= 200 && $status < 300) {
            return;
        }

        if ($status >= 400 && $status < 500 && ! in_array($status, [401, 408, 429], true)) {
            Log::error('Integration event refused', ['event' => $this->event, 'status' => $status, 'body' => mb_substr($answer['body'], 0, 500)]);
            $this->fail(new RuntimeException("Integration event refused with {$status}"));

            return;
        }

        throw new RuntimeException("Integration event not delivered ({$status})");
    }
}
