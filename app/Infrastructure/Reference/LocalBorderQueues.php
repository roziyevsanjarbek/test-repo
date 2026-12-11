<?php

namespace App\Infrastructure\Reference;

use App\Contracts\Reference\BorderQueues;
use App\Domain\Carrier\Actions\GetCheckpointStatisticsAction;
use App\Models\Checkpoint;

/** BorderQueues over the scraped queue tables of this database (the monolith). */
class LocalBorderQueues implements BorderQueues
{
    public function __construct(private readonly GetCheckpointStatisticsAction $statistics) {}

    public function overview(?string $date, array $plates): array
    {
        return $this->statistics->overview($date, $plates);
    }

    public function detail(int $checkpointId, ?string $date): array
    {
        return $this->statistics->detail(Checkpoint::query()->findOrFail($checkpointId), $date);
    }
}
