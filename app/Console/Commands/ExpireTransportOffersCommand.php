<?php

namespace App\Console\Commands;

use App\Models\TransportOffer;
use App\Models\TransportOfferRequest;
use Illuminate\Console\Command;

class ExpireTransportOffersCommand extends Command
{
    protected $signature = 'transport-offer:expire';

    protected $description = 'Mark active transport offers past their available_date as expired, and expire their pending requests';

    public function handle(): int
    {
        $expiredOfferIds = TransportOffer::query()
            ->where('status', 'active')
            ->where('available_date', '<', now()->startOfDay())
            ->pluck('id');

        if ($expiredOfferIds->isNotEmpty()) {
            TransportOffer::query()
                ->whereIn('id', $expiredOfferIds)
                ->update(['status' => 'expired']);

            TransportOfferRequest::query()
                ->whereIn('transport_offer_id', $expiredOfferIds)
                ->where('status', 'pending')
                ->update([
                    'status' => 'expired',
                    'responded_at' => now(),
                ]);
        }

        $this->info("Expired {$expiredOfferIds->count()} transport offer(s).");

        return self::SUCCESS;
    }
}
