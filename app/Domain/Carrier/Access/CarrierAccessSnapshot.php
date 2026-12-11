<?php

namespace App\Domain\Carrier\Access;

use App\Domain\Carrier\Models\Carrier;

/** What a carrier's access looked like at one moment, for the change history. */
final class CarrierAccessSnapshot
{
    /** @return array{package_id: int|null, package_name: string|null, feature_overrides: array<string, bool>, features: list<string>} */
    public static function of(Carrier $carrier): array
    {
        $carrier->refreshFeatures();

        return [
            'package_id' => $carrier->package_id,
            'package_name' => $carrier->package?->name,
            'feature_overrides' => self::overrides($carrier->feature_overrides ?? []),
            'features' => $carrier->features(),
        ];
    }

    /**
     * In catalogue order: MySQL hands JSON keys back in its own order, and
     * two snapshots must compare equal when nothing really changed.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, bool>
     */
    private static function overrides(array $overrides): array
    {
        $ordered = [];
        foreach (CarrierFeature::values() as $feature) {
            if (array_key_exists($feature, $overrides)) {
                $ordered[$feature] = (bool) $overrides[$feature];
            }
        }

        return $ordered;
    }
}
