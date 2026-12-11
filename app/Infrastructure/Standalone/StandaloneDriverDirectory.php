<?php

namespace App\Infrastructure\Standalone;

use App\Contracts\Drivers\DriverDirectory;
use App\Contracts\Drivers\DriverPosition;
use App\Contracts\Drivers\DriverRegistration;
use App\Contracts\Drivers\DriverSnapshot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * DriverDirectory of a standalone IziCarrier (internal-api.md §5): the drivers
 * are the ones carriers add by hand (D3/D4), rows of its own driver_profiles.
 * They have no app, so no resume and no position.
 */
class StandaloneDriverDirectory implements DriverDirectory
{
    public function findByPhone(string $phoneNumber): ?DriverSnapshot
    {
        $row = DB::table('driver_profiles')->where('phone_number', $phoneNumber)->whereNull('deleted_at')->orderBy('id')->first();

        return $row ? self::snapshot($row) : null;
    }

    public function register(string $phoneNumber, ?string $fio, ?string $number = null, ?string $telegramChatId = null): DriverRegistration
    {
        return DB::transaction(function () use ($phoneNumber, $fio, $number) {
            if ($existing = $this->findByPhone($phoneNumber)) {
                return new DriverRegistration($existing, false);
            }

            // Ids of its own: no IziDriver hands them out.
            $id = (int) DB::table('driver_profiles')->lockForUpdate()->max('id') + 1;
            $now = Carbon::now();
            DB::table('driver_profiles')->insert([
                'id' => $id,
                'fio' => $fio,
                'phone_number' => $phoneNumber,
                'number' => $number,
                'is_online' => false,
                'created_at' => $now,
                'updated_at' => $now,
                'version_at' => $now->copy()->utc()->format('Y-m-d H:i:s.u'),
            ]);

            return new DriverRegistration(new DriverSnapshot($id, $fio, $phoneNumber), true);
        });
    }

    /** Nothing to fetch: the table itself is the only copy. */
    public function profile(int $driverId): ?array
    {
        return null;
    }

    public function profiles(int $afterId, int $limit): array
    {
        return [];
    }

    public function resumes(array $driverIds): array
    {
        return [];
    }

    public function latestPosition(int $driverId): ?DriverPosition
    {
        return null;
    }

    public function recordPosition(int $driverId, float $latitude, float $longitude): DriverPosition
    {
        throw new NeedsIziDriver('Driver positions come from the driver app.');
    }

    private static function snapshot(object $row): DriverSnapshot
    {
        return new DriverSnapshot((int) $row->id, $row->fio, $row->phone_number, $row->language, $row->is_verified);
    }
}
