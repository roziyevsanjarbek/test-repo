<?php

namespace App\Domain\Carrier\Actions\Admin;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Carrier\Access\AdminActor;
use Illuminate\Support\Facades\DB;

class RejectCarrierAction
{
    public function execute(Carrier $carrier, AdminActor $approver, ?string $reason = null): Carrier
    {
        return DB::transaction(function () use ($carrier, $approver, $reason) {
            $carrier->update([
                'status' => 'rejected',
                'verified_at' => null,
                'verified_by' => $approver->id,
                'rejection_reason' => $reason,
            ]);

            return $carrier->fresh();
        });
    }
}