<?php

namespace App\Domain\Carrier\Access;

use App\Support\Split\Standalone;

/**
 * Carrier panel pages an admin can switch on or off, through a package or
 * one by one for a carrier. The values are the carrier menu keys of the
 * frontend, so the menu, the router and the API agree on one list.
 *
 * Pages that are always there (dashboard, notifications, profile, wallet,
 * privacy policy) are not in this list.
 */
enum CarrierFeature: string
{
    case Vacancies = 'vacancies';
    case Applications = 'applications';
    case Employees = 'employees';
    case Vehicles = 'vehicles';
    case TripJobs = 'trip_jobs';
    case Checkpoints = 'checkpoints';
    case FuelStations = 'fuel_stations';
    case Parkings = 'parkings';
    case Cargos = 'cargos';
    case Assignments = 'assignments';
    case TransportOffers = 'transport_offers';
    case TruckMarket = 'truck_market';
    case Chat = 'chat';
    case Reviews = 'reviews';

    /**
     * Pages fed by the driver app: off in a standalone IziCarrier. Vacancies
     * stay on — a carrier posts them now, and drivers start applying once
     * IziCarrier is connected to IziDriver.
     */
    public const NEEDS_DRIVER_APP = [self::Applications];

    /**
     * The pages this installation can show at all.
     *
     * @return list<string>
     */
    public static function available(): array
    {
        if (! Standalone::active()) {
            return self::values();
        }
        $off = array_column(self::NEEDS_DRIVER_APP, 'value');

        return array_values(array_diff(self::values(), $off));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Keeps only known feature keys, in catalogue order, without repeats.
     *
     * @param  iterable<mixed>  $keys
     * @return list<string>
     */
    public static function normalize(iterable $keys): array
    {
        $given = [];
        foreach ($keys as $key) {
            $given[(string) ($key instanceof self ? $key->value : $key)] = true;
        }

        return array_values(array_filter(self::values(), fn (string $value) => isset($given[$value])));
    }
}
