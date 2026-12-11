<?php

namespace App\Domain\Carrier\Actions;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Carrier\Models\CarrierLocation;
use Illuminate\Support\Facades\DB;

class StoreCarrierLocationAction
{
    public function execute(Carrier $carrier, array $data): CarrierLocation
    {
        return DB::transaction(function () use ($carrier, $data) {
            if (!empty($data['is_primary'])) {
                $carrier->locations()->update(['is_primary' => false]);
            }

            return $carrier->locations()->create($data);
        });
    }
}