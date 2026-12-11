<?php

namespace App\Domain\Carrier\Drivers;

use App\Contracts\Drivers\DriverDirectory;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Writes IziCarrier's driver_profiles copy (DriverProfile itself is
 * read-only). Every write carries a version — the event's occurred_at, or
 * the moment IziDriver was asked — and a row only moves forward: an older
 * version than the one stored changes nothing.
 */
class DriverProfileStore
{
    private const TABLE = 'driver_profiles';

    public function __construct(private readonly DriverDirectory $directory) {}

    /** Applies a driver.updated payload (or a DriverDirectory::profile answer). True when the row changed. */
    public function put(array $payload, CarbonInterface $version): bool
    {
        $id = (int) ($payload['id'] ?? 0);
        if ($id <= 0) {
            return false;
        }

        $row = [
            'fio' => $payload['fio'] ?? null,
            'phone_number' => $payload['phone_number'] ?? null,
            'number' => $payload['number'] ?? null,
            'language' => $payload['language'] ?? null,
            'is_verified' => $payload['is_verified'] ?? null,
            'is_online' => (bool) ($payload['is_online'] ?? false),
            'last_login_at' => self::time($payload['last_login_at'] ?? null),
            'avatar_file' => isset($payload['avatar']) ? json_encode($payload['avatar'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'created_at' => self::time($payload['created_at'] ?? null),
            'updated_at' => self::time($payload['updated_at'] ?? null),
            'deleted_at' => self::time($payload['deleted_at'] ?? null),
        ];

        return $this->write($id, $row, $version);
    }

    /** Applies driver.deleted: the row stays, so old employees and applications still show the driver. */
    public function markDeleted(int $id, ?string $deletedAt, CarbonInterface $version): bool
    {
        return $this->write($id, ['deleted_at' => self::time($deletedAt) ?? now()->format('Y-m-d H:i:s')], $version, insert: false);
    }

    /**
     * The driver's profile, asking IziDriver when the copy does not have it
     * yet (a driver who just signed up, before the event arrived).
     */
    public function findOrFetch(int $id): ?DriverProfile
    {
        $profile = DriverProfile::query()->find($id);
        if ($profile !== null || ! DriverProfile::usesSnapshot()) {
            return $profile;
        }

        $version = CarbonImmutable::now();
        $payload = $this->directory->profile($id);
        if ($payload === null) {
            return null;
        }
        $this->put($payload, $version);

        return DriverProfile::query()->find($id);
    }

    private function write(int $id, array $row, CarbonInterface $version, bool $insert = true, bool $retry = true): bool
    {
        $version = CarbonImmutable::instance($version)->utc()->format('Y-m-d H:i:s.u');

        try {
            return DB::transaction(function () use ($id, $row, $version, $insert) {
                $current = DB::table(self::TABLE)->where('id', $id)->lockForUpdate()->value('version_at');

                if ($current === null) {
                    if (! $insert) {
                        return false;
                    }
                    DB::table(self::TABLE)->insert(['id' => $id, ...$row, 'version_at' => $version]);

                    return true;
                }

                if (strcmp((string) $current, $version) > 0) {
                    return false;
                }
                DB::table(self::TABLE)->where('id', $id)->update([...$row, 'version_at' => $version]);

                return true;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Two first writes raced; the second one now finds the row.
            if (! $retry) {
                throw $e;
            }

            return $this->write($id, $row, CarbonImmutable::parse($version, 'UTC'), $insert, retry: false);
        }
    }

    /** An ISO-8601 time from IziDriver as this database stores timestamps (app timezone). */
    private static function time(?string $value): ?string
    {
        return $value === null || $value === ''
            ? null
            : CarbonImmutable::parse($value)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }
}
