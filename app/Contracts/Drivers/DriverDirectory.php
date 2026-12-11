<?php

namespace App\Contracts\Drivers;

/**
 * Everything IziCarrier asks IziDriver about drivers, beyond the read-only
 * DriverProfile copy it keeps itself. In the monolith the local
 * implementation reads the driver tables; after the split an HTTP client
 * calls the internal API (docs/architecture/split/internal-api.md), and in
 * standalone mode a stand-in works without IziDriver.
 */
interface DriverDirectory
{
    /** D3: the driver with this phone number, if any. */
    public function findByPhone(string $phoneNumber): ?DriverSnapshot;

    /**
     * D4: finds the driver by phone number, or creates one with these
     * details (a carrier adding an employee who has no account yet).
     */
    public function register(string $phoneNumber, ?string $fio, ?string $number = null, ?string $telegramChatId = null): DriverRegistration;

    /**
     * D2: the driver as IziCarrier's driver_profiles copy holds it — the
     * driver.updated payload (id, fio, phone_number, number, language,
     * is_verified, is_online, last_login_at, avatar, created_at, updated_at,
     * deleted_at); deleted drivers too. Null when there is no such driver.
     */
    public function profile(int $driverId): ?array;

    /**
     * D2, for the first fill: profiles with ids above $afterId, in id order.
     *
     * @return list<array<string, mixed>>
     */
    public function profiles(int $afterId, int $limit): array;

    /**
     * D6: resumes keyed by driver id; drivers without one are left out.
     *
     * @param  list<int>  $driverIds
     * @return array<int, DriverResumeData>
     */
    public function resumes(array $driverIds): array;

    /** D8: the driver's newest reported position. */
    public function latestPosition(int $driverId): ?DriverPosition;

    /** D11: the driver reports a position during a trip. */
    public function recordPosition(int $driverId, float $latitude, float $longitude): DriverPosition;
}
