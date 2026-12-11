<?php

namespace App\Domain\Carrier\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

/** One thing an IziCarrier admin did (section 12 of the admin panel). */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'carrier_admin_audit_logs';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    /**
     * The same, from code that IziDriver's admins (admin gateway) run too:
     * written only when the signed-in user is an IziCarrier admin.
     *
     * @param  array<string, mixed>|null  $changes
     */
    public static function ifCarrierAdmin(string $action, ?Model $subject = null, ?array $changes = null): void
    {
        if (auth()->user() instanceof CarrierAdmin) {
            self::record($action, $subject, $changes);
        }
    }

    /**
     * Writes down what the signed-in IziCarrier admin just did.
     *
     * @param  array<string, mixed>|null  $changes
     */
    public static function record(string $action, ?Model $subject = null, ?array $changes = null): self
    {
        $admin = auth(CarrierAdmin::GUARD)->user();

        return self::query()->create([
            'carrier_admin_id' => $admin?->getKey(),
            'admin_name' => $admin?->name,
            'action' => $action,
            'subject_type' => $subject ? self::subjectType($subject) : null,
            'subject_id' => $subject?->getKey(),
            'changes' => $changes,
            'ip' => request()?->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * The subject's morph alias, or for a model outside the morph map (roles,
     * packages, listings…) its snake-cased name — getMorphClass() would throw.
     */
    public static function subjectType(Model $subject): string
    {
        $alias = Relation::getMorphAlias($subject::class);

        return $alias !== $subject::class ? $alias : Str::snake(class_basename($subject));
    }
}
