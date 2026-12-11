<?php

namespace App\Domain\Carrier\Actions\Admin;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Carrier\Models\CarrierPackage;
use App\Domain\Carrier\Access\AdminActor;
use Illuminate\Support\Facades\DB;

class ApproveCarrierAction
{
    public function execute(Carrier $carrier, AdminActor $approver): array
    {
        return DB::transaction(function () use ($carrier, $approver) {

            $carrier->update([
                'status' => 'approved',
                'verified_at' => now(),
                'verified_by' => $approver->id,
                'rejection_reason' => null,
            ]);

            // A newly approved carrier gets the default package, written down,
            // so changing the default later does not change what it sees.
            if ($carrier->package_id === null && ($package = CarrierPackage::fallback())) {
                app(UpdateCarrierAccessAction::class)->execute(
                    $carrier, $approver, $package->id, $carrier->feature_overrides ?? [],
                );
            }

            return [
                'carrier' => $carrier->fresh(),
            ];
        });
    }
}