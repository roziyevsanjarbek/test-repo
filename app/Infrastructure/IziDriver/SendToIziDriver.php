<?php

namespace App\Infrastructure\IziDriver;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * A fire-and-forget write to IziDriver (a notification, a Telegram message to
 * an admin), queued after the commit and retried; every retry carries the same
 * idempotency key, so IziDriver acts on it once.
 */
class SendToIziDriver implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public readonly string $idempotencyKey;

    public function __construct(public readonly string $path, public readonly array $data)
    {
        $this->idempotencyKey = (string) Str::uuid();
        $this->afterCommit();
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 1800, 7200];
    }

    public function handle(IziDriverClient $client): void
    {
        try {
            $client->post($this->path, $this->data, $this->idempotencyKey);
        } catch (IziDriverUnavailable $e) {
            $status = $e->status;
            if ($status !== null && $status >= 400 && $status < 500 && ! in_array($status, [401, 408, 429], true)) {
                Log::error('IziDriver refused a write', ['path' => $this->path, 'status' => $status]);
                $this->fail($e);

                return;
            }

            throw $e;
        }
    }
}
