<?php

namespace App\Observers;

use App\Jobs\NotifyMatchingSavedSearchesJob;
use App\Models\TransportOffer;

class TransportOfferObserver
{
    /**
     * Handle the TransportOffer "created" event.
     */
    public function created(TransportOffer $transportOffer): void
    {
        NotifyMatchingSavedSearchesJob::dispatch('transport_offer', $transportOffer->id)
            ->onQueue('notifications');
    }

    /**
     * Handle the TransportOffer "updated" event.
     */
    public function updated(TransportOffer $transportOffer): void
    {
        //
    }

    /**
     * Handle the TransportOffer "deleted" event.
     */
    public function deleted(TransportOffer $transportOffer): void
    {
        //
    }

    /**
     * Handle the TransportOffer "restored" event.
     */
    public function restored(TransportOffer $transportOffer): void
    {
        //
    }

    /**
     * Handle the TransportOffer "force deleted" event.
     */
    public function forceDeleted(TransportOffer $transportOffer): void
    {
        //
    }
}
