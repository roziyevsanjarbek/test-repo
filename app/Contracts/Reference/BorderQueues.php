<?php

namespace App\Contracts\Reference;

use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Border checkpoints and their queues (D10), for the carrier's "Checkpoints"
 * page. IziDriver scrapes the queues; IziCarrier reads them here, or syncs its
 * own copy in standalone mode.
 */
interface BorderQueues
{
    /**
     * Every checkpoint with its queue on $date (Y-m-d; null = the latest day
     * with data), the week before it, and `my_vehicles`: which of $plates were
     * in that day's queues.
     *
     * @param  array<int, string>  $plates  vehicle id => plate number
     */
    public function overview(?string $date, array $plates): array;

    /**
     * One checkpoint: the day hour by hour and the two weeks before it.
     *
     * @throws ModelNotFoundException for an unknown checkpoint
     */
    public function detail(int $checkpointId, ?string $date): array;
}
