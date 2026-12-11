<?php

namespace App\Domain\Carrier\Drivers;

use App\Contracts\Drivers\DriverResumeData;
use App\Contracts\HasDisplayName;
use App\Domain\Attachments\Models\Attachment;
use App\Support\Split\Standalone;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use LogicException;

/**
 * IziCarrier's read-only copy of a driver: what carrier code may know about
 * the employees, applicants and trip drivers it deals with (internal API
 * D1/D2 — no PINFL, documents or location history).
 *
 * Where it reads from (config internal.driver_profiles, DRIVER_PROFILES):
 *   drivers  — the monolith: IziDriver's `drivers` table itself (default);
 *   snapshot — IziCarrier's own `driver_profiles` copy, kept up to date by
 *              the driver.updated / driver.deleted events (SyncDriverProfile)
 *              and filled once by `php artisan driver-profiles:sync`.
 * Changes to a driver go through DriverDirectory.
 *
 * Its morph alias is `driver`, so reviews, attachments and notifications
 * keep pointing at the same rows as before.
 *
 * @property int $id
 * @property string|null $fio
 * @property string|null $phone_number
 * @property string|null $language
 * @property DriverResumeData|null $resume only after DriverResumes::attach()
 */
class DriverProfile extends Model implements Authenticatable, HasDisplayName
{
    // The driver gateway signs in as this model (AuthenticateGatewayDriver).
    use AuthenticatableTrait;

    protected $casts = [
        'avatar_file' => 'array',
        'last_login_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /** Never the secrets the drivers table also holds. */
    protected $hidden = ['pinfl', 'pinfl_hash', 'fcm_token', 'telegram_chat_id', 'additional_info', 'avatar_file', 'version_at'];

    protected static function booted(): void
    {
        $readOnly = fn () => throw new LogicException('DriverProfile is read-only; change drivers through DriverDirectory.');
        static::saving($readOnly);
        static::deleting($readOnly);
    }

    public static function usesSnapshot(): bool
    {
        // Standalone, driver_profiles is the only list of drivers there is.
        return config('internal.driver_profiles') === 'snapshot' || Standalone::active();
    }

    public function getTable(): string
    {
        return self::usesSnapshot() ? 'driver_profiles' : 'drivers';
    }

    /** The driver with this id; with the snapshot, asks IziDriver when the copy lacks it yet. */
    public static function findOrFetch(int $id): ?self
    {
        return app(DriverProfileStore::class)->findOrFetch($id);
    }

    public function getMorphClass(): string
    {
        return 'driver';
    }

    /** The driver who is using the app right now (the gateway's X-Driver-Id after the split). */
    public static function current(): self
    {
        return static::findOrFetch((int) auth('driver')->id()) ?? throw (new ModelNotFoundException)->setModel(static::class, [auth('driver')->id()]);
    }

    /** The driver id behind an authenticated user, or null when it is not a driver. */
    public static function idOf(mixed $user): ?int
    {
        return $user instanceof Model && $user->getMorphClass() === 'driver' ? (int) $user->getKey() : null;
    }

    /** The row lock that serializes "one active trip per driver" decisions. */
    public static function lock(int $driverId): self
    {
        static::findOrFetch($driverId);

        return static::query()->whereKey($driverId)->lockForUpdate()->firstOrFail();
    }

    /**
     * The avatar row in the shared attachments table. Eager-loading it (with
     * 'driver.avatar') still decides whether resources show the avatar key;
     * the value comes from avatarFile().
     */
    public function avatar(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'attachable');
    }

    /** The avatar to show: from the snapshot's copy, or the attachments row. */
    public function avatarFile(): Attachment|DriverAvatar|null
    {
        return self::usesSnapshot() ? DriverAvatar::from($this->avatar_file) : $this->avatar;
    }

    public function getDisplayName(): string
    {
        return $this->fio ?? 'Noma\'lum haydovchi';
    }
}
