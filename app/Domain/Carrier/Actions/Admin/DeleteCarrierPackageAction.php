<?php

namespace App\Domain\Carrier\Actions\Admin;

use App\Domain\Carrier\Models\CarrierPackage;
use App\Exceptions\ApiException;

/** Carriers on a deleted package fall back to the default package. */
class DeleteCarrierPackageAction
{
    public function execute(CarrierPackage $package): void
    {
        if ($package->is_default) {
            throw new ApiException('carrier_packages.errors.default_delete', status: 422);
        }

        $package->delete();
    }
}
