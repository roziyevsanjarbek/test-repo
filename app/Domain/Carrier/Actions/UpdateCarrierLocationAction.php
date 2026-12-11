<?php

namespace App\Domain\Carrier\Actions;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Carrier\Models\CarrierLocation;
use Illuminate\Support\Facades\DB;

class UpdateCarrierLocationAction
{
    public function execute(Carrier $carrier, CarrierLocation $location, array $data): CarrierLocation
    {
        DB::transaction(function () use ($carrier, $location, $data) {
            if (array_key_exists('is_primary', $data) && $data['is_primary']) {
                $carrier->locations()
                    ->where('id', '!=', $location->id)
                    ->update(['is_primary' => false]);
            }

            $location->update($data);
        });

        return $location->fresh();
    }
}