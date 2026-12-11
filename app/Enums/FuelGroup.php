<?php

namespace App\Enums;

/**
 * OpenStreetMap writes fuel kinds freely ("diesel", "hgv_diesel",
 * "diesel:class2", "octane_95", "metan", "adblue:canister"…). These are
 * the few groups a truck driver actually chooses by.
 */
enum FuelGroup: string
{
    case Diesel = 'diesel';
    case Petrol = 'petrol';
    case Lpg = 'lpg';
    case Methane = 'methane';
    case AdBlue = 'adblue';
    case Electric = 'electric';

    private const LPG = ['lpg', 'propane', 'propan', 'autogas', 'gas', 'gaz'];

    private const METHANE = ['cng', 'lng', 'metan', 'methane', 'natural_gas', 'метан', 'biogas'];

    private const PETROL = ['petrol', 'gasoline', 'e5', 'e10', 'e85', '91ul', '98e5', 'bn_95', 'fuelsave_95', 'v-power', 'vpower'];

    /** The group a raw OSM fuel type belongs to, or null for oddities ("oil", "discount"). */
    public static function fromType(string $type): ?self
    {
        $type = mb_strtolower(trim($type));

        return match (true) {
            str_contains($type, 'adblue') => self::AdBlue,
            str_contains($type, 'diesel'), str_contains($type, 'motorin'), $type === 'hvo100' => self::Diesel,
            in_array($type, self::METHANE, true) => self::Methane,
            in_array($type, self::LPG, true) => self::Lpg,
            str_starts_with($type, 'octane'), str_contains($type, 'benzin'), str_contains($type, 'gasoline'),
            in_array($type, self::PETROL, true) => self::Petrol,
            $type === 'electricity' => self::Electric,
            default => null,
        };
    }

    /**
     * Groups present in a list of raw types, in enum order.
     *
     * @param  iterable<string>  $types
     * @return list<string>
     */
    public static function groupsOf(iterable $types): array
    {
        $found = [];
        foreach ($types as $type) {
            if ($group = self::fromType($type)) {
                $found[$group->value] = true;
            }
        }

        return array_values(array_filter(
            array_map(fn (self $group) => $group->value, self::cases()),
            fn ($value) => isset($found[$value])
        ));
    }
}
