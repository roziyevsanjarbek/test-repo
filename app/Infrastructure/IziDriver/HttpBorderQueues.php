<?php

namespace App\Infrastructure\IziDriver;

use App\Contracts\Reference\BorderQueues;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** BorderQueues over IziDriver's internal API (D10): IziDriver collects the queues. */
class HttpBorderQueues implements BorderQueues
{
    public function __construct(private readonly IziDriverClient $izidriver) {}

    public function overview(?string $date, array $plates): array
    {
        return (array) $this->izidriver->post('reference/checkpoints/overview', ['date' => $date, 'plates' => (object) $plates]);
    }

    public function detail(int $checkpointId, ?string $date): array
    {
        $data = $this->izidriver->get("reference/checkpoints/{$checkpointId}", array_filter(['date' => $date]));

        if (! is_array($data)) {
            throw (new ModelNotFoundException)->setModel('Checkpoint', [$checkpointId]);
        }

        return $data;
    }
}
