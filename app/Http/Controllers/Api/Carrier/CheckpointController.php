<?php

namespace App\Http\Controllers\Api\Carrier;

use App\Contracts\Reference\BorderQueues;
use App\Domain\Driver\Models\Vehicle;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckpointController extends Controller
{
    public function __construct(private readonly BorderQueues $queues) {}

    /** Every border checkpoint with its queue for ?date=Y-m-d (default: the latest day with data). */
    public function index(Request $request): JsonResponse
    {
        $plates = Vehicle::query()
            ->where('carrier_id', $request->user('carrier')->id)
            ->pluck('plate_number', 'id')
            ->map(fn ($plate) => (string) $plate)
            ->all();

        return $this->success(
            $this->queues->overview($this->date($request), $plates),
            'Checkpoints loaded successfully.'
        );
    }

    /** One checkpoint: the day hour by hour and the two weeks before it. */
    public function show(Request $request, int $checkpoint): JsonResponse
    {
        return $this->success(
            $this->queues->detail($checkpoint, $this->date($request)),
            'Checkpoint loaded successfully.'
        );
    }

    private function date(Request $request): ?string
    {
        return $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date'] ?? null;
    }
}
