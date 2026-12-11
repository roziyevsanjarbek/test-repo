<?php
// app/Jobs/SendSavedSearchMatchNotificationJob.php

namespace App\Jobs;

use App\Models\SavedSearch;
use App\Models\TransportOffer;
use App\Services\Shared\RecipientNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendSavedSearchMatchNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        protected int $searchId,
        protected string $type,
        protected int $modelId,
    ) {}

    public function handle(RecipientNotificationService $notificationService): void
    {
        $search = SavedSearch::find($this->searchId);

        if (!$search || !$search->is_active) {
            return;
        }

        $model = $this->type === 'transport_offer'
            ? TransportOffer::with(['fromCity', 'toCity'])->find($this->modelId)
            : null;

        if (!$model) {
            return;
        }

        $notificationService->notifyInLocale(
            model: $model,
            recipient: $search->postable,
            titleKey: 'response.natification.saved_search_match_title',
            messageKey: 'response.natification.saved_search_match_transport_offer_message',
            params: ['route' => "{$model->fromCity?->name} - {$model->toCity?->name}"],
            type: 'saved_search_match',
        );

        $search->increment('matches_count');
        $search->update(['last_notified_at' => now()]);
    }
}
