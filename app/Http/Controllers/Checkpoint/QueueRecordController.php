<?php

namespace App\Http\Controllers\Checkpoint;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkpoint\StoreQueueRecordsRequest;
use App\Repositories\Contracts\Checkpoint\QueueRecordRepositoryInterface;

class QueueRecordController extends Controller
{
    public function __construct(
        private readonly QueueRecordRepositoryInterface $queueRecordRepository,
    ) {}

    public function store(StoreQueueRecordsRequest $request)
    {
        $written = $this->queueRecordRepository->upsertMany($request->validated('records'));

        return response()->json([
            'success' => true,
            'written' => $written,
        ]);
    }
}
