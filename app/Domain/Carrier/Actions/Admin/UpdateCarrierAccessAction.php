<?php

namespace App\Domain\Carrier\Actions\Admin;

use App\Domain\Carrier\Access\AdminActor;
use App\Domain\Carrier\Access\CarrierAccessSnapshot;
use App\Domain\Carrier\Access\CarrierFeature;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Carrier\Models\CarrierAccessLog;
use App\Domain\Carrier\Models\CarrierPackage;
use Illuminate\Support\Facades\DB;

/**
 * Sets a carrier's package and its own page exceptions, and writes the
 * change to the history. Exceptions that only repeat what the package
 * already says are dropped, so `feature_overrides` always shows the real
 * differences from the package.
 */
class UpdateCarrierAccessAction
{
    /**
     * @param  array<string, bool>  $overrides  feature => on/off
     */
    public function execute(Carrier $carrier, ?AdminActor $admin, ?int $packageId, array $overrides): Carrier
    {
        return DB::transaction(function () use ($carrier, $admin, $packageId, $overrides) {
            $carrier = Carrier::query()->lockForUpdate()->findOrFail($carrier->id);
            $before = CarrierAccessSnapshot::of($carrier);

            $package = $packageId ? CarrierPackage::query()->findOrFail($packageId) : CarrierPackage::fallback();
            $base = $package ? $package->featureList() : CarrierFeature::values();

            $clean = [];
            foreach (CarrierFeature::values() as $feature) {
                if (! array_key_exists($feature, $overrides)) {
                    continue;
                }
                $on = (bool) $overrides[$feature];
                if ($on !== in_array($feature, $base, true)) {
                    $clean[$feature] = $on;
                }
            }

            $carrier->forceFill([
                'package_id' => $packageId,
                'feature_overrides' => $clean ?: null,
            ])->save();

            $after = CarrierAccessSnapshot::of($carrier);

            if ($before !== $after) {
                CarrierAccessLog::query()->create([
                    'carrier_id' => $carrier->id,
                    'admin_id' => $admin?->id,
                    'admin_name' => $admin?->name,
                    'before' => $before,
                    'after' => $after,
                ]);
            }

            return $carrier->refreshFeatures()->load('package');
        });
    }
}
