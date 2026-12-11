<?php

namespace App\Domain\Carrier\Access;

use App\Contracts\HasDisplayName;
use App\Domain\Attachments\Models\Attachment;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use LogicException;

/**
 * An IziDriver admin as IziCarrier sees one: who answers carrier support and
 * writes in IziCarrier's chats through the admin gateway (X-Admin-Id).
 * Read-only as a model; morph alias `admin`, so it is the same chat participant.
 *
 * Where it reads from is internal.admin_profiles: `admins` in the monolith,
 * `copy` in IziCarrier — its own admin_profiles (id, name). The split fills
 * the copy (tools/split/database.php) and the gateway keeps it: seen() takes
 * the name each signed call brings in X-Admin-Name.
 *
 * @property int $id
 * @property string|null $name
 */
class AdminProfile extends Model implements Authenticatable, HasDisplayName
{
    use AuthenticatableTrait;

    protected $hidden = ['password', 'remember_token', 'telegram_id'];

    protected static function booted(): void
    {
        $readOnly = fn () => throw new LogicException('AdminProfile is read-only.');
        static::saving($readOnly);
        static::deleting($readOnly);
    }

    public static function ownCopy(): bool
    {
        return config('internal.admin_profiles') === 'copy';
    }

    public function getTable(): string
    {
        return self::ownCopy() ? 'admin_profiles' : 'admins';
    }

    public function getMorphClass(): string
    {
        return 'admin';
    }

    /** An admin known only by id (one of AdminDesk::staffIds()). */
    public static function ofId(int $id): self
    {
        return static::query()->find($id) ?? (new self)->forceFill(['id' => $id]);
    }

    /**
     * The admin a signed gateway call names. IziCarrier's copy learns new
     * admins and new names here; the monolith only looks them up.
     */
    public static function seen(int $id, ?string $name = null): ?self
    {
        if (! self::ownCopy()) {
            return static::query()->find($id);
        }

        $name = $name === null ? null : (mb_substr(trim($name), 0, 255) ?: null);
        $known = static::query()->find($id);
        if ($known && ($name === null || $known->name === $name)) {
            return $known;
        }

        $now = now();
        $table = static::query()->toBase();
        if ($name === null) {
            $table->insertOrIgnore(['id' => $id, 'created_at' => $now, 'updated_at' => $now]);
        } else {
            $table->upsert([['id' => $id, 'name' => $name, 'created_at' => $now, 'updated_at' => $now]], ['id'], ['name', 'updated_at']);
        }

        return static::query()->find($id);
    }

    public function avatar(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'attachable');
    }

    public function getDisplayName(): string
    {
        return $this->name ?? 'Admin';
    }
}
