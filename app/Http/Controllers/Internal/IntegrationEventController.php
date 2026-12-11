<?php

namespace App\Http\Controllers\Internal;

use App\Contracts\Events\IntegrationEvent;
use App\Contracts\Events\IntegrationEventHandler;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * POST /internal/v1/events — the other project's events (internal-api.md §4).
 *
 *   200  handled, or seen before (the same event_id is handled once)
 *   202  no handler here for this type: accepted and dropped
 *   422  not an event: the sender must not retry
 *   500  the handler failed: the sender retries later
 */
class IntegrationEventController extends Controller
{
    private const SEEN_FOR = 7 * 24 * 3600;

    public function __invoke(Request $request): JsonResponse
    {
        try {
            $event = IntegrationEvent::fromArray($request->json()->all());
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        // Event types have dots (driver.updated), so no dot-notation lookup here.
        $handler = config('internal.event_handlers', [])[$event->type] ?? null;
        if ($handler === null) {
            return $this->answer(202, 'ignored');
        }

        $seen = 'integration-event:'.$event->id;
        if (! Cache::add($seen, 1, self::SEEN_FOR)) {
            return $this->answer(200, 'duplicate');
        }

        try {
            /** @var IntegrationEventHandler $instance */
            $instance = app($handler);
            $instance->handle($event);
        } catch (Throwable $e) {
            Cache::forget($seen);
            Log::error('Integration event handler failed', ['event' => $event->toArray(), 'error' => $e->getMessage()]);

            return response()->json(['success' => false, 'message' => 'Event not handled'], 500);
        }

        return $this->answer(200, 'handled');
    }

    private function answer(int $status, string $result): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $result], $status);
    }
}
