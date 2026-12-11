<?php
// app/Jobs/NotifyMatchingSavedSearchesJob.php

namespace App\Jobs;

use App\Models\SavedSearch;
use App\Models\TransportOffer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyMatchingSavedSearchesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    public function __construct(
        protected string $type,
        protected int $modelId,
    ) {}

    public function handle(): void
    {
        // Only transport offers are posted on the platform now; a job queued
        // for anything else has nothing to match.
        $model = $this->type === 'transport_offer' ? TransportOffer::find($this->modelId) : null;

        if (!$model) {
            return;
        }

        SavedSearch::active()
            ->where('search_type', $this->type)
            ->chunkById(200, function ($searches) use ($model) {
                foreach ($searches as $search) {
                    if ($search->matchesTransportOffer($model)) {
                        SendSavedSearchMatchNotificationJob::dispatch($search->id, $this->type, $model->id)
                            ->onQueue('notifications');
                    }
                }
            });
    }
}
