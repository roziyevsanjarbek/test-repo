<?php

namespace App\Repositories\Contracts\Checkpoint;

use Illuminate\Support\Collection;

interface QueueRecordRepositoryInterface
{
    /**
     * checkpoint_id => [status => count] for one day (Y-m-d), all statuses.
     *
     * @param  list<int>  $checkpointIds
     * @return Collection<int, array<string, int>>
     */
    public function statusCountsByCheckpoint(array $checkpointIds, string $date): Collection;

    /**
     * Count queue records per checkpoint, optionally filtered by status, date,
     * the checkpoint's country code and a partial match on its name.
     */
    public function countGroupedByCheckpoint(
        ?string $status = null,
        ?string $date = null,
        ?string $country = null,
        ?string $name = null,
    ): Collection;

    /**
     * Create or update queue records from scraped data. Each record must contain
     * a 'checkpoint' name; the checkpoint is created on first use.
     *
     * @return int number of records written
     */
    public function upsertMany(array $records): int;
}
