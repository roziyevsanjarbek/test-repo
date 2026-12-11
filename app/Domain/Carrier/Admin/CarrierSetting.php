<?php

namespace App\Domain\Carrier\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;

/**
 * One of IziCarrier's settings (admin panel section 10), a JSON value per key:
 * `contacts`, `store_links`, `privacy_policy`. Read often (landing, every
 * carrier's privacy check), so each key is cached until it changes.
 */
class CarrierSetting extends Model
{
    public const CREATED_AT = null;

    public const CONTACTS = 'contacts';

    public const STORE_LINKS = 'store_links';

    public const PRIVACY_POLICY = 'privacy_policy';

    protected $table = 'carrier_settings';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    /** The stored value, or the default — also while the table is not migrated yet. */
    public static function get(string $key, array $default = []): array
    {
        try {
            return Cache::rememberForever(self::cacheKey($key), fn () => self::query()->find($key)?->value) ?? $default;
        } catch (QueryException) {
            return $default;
        }
    }

    public static function put(string $key, array $value): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => auth(CarrierAdmin::GUARD)->id()]);
        Cache::forget(self::cacheKey($key));
    }

    private static function cacheKey(string $key): string
    {
        return 'carrier-settings:'.$key;
    }
}
