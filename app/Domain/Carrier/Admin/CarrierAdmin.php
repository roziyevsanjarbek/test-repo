<?php

namespace App\Domain\Carrier\Admin;

use App\Contracts\HasDisplayName;
use App\Domain\Attachments\Models\Attachment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * An admin of IziCarrier itself (project-split-plan.md §11): the `carrier_admin`
 * guard, its own roles. Connected to IziDriver, IziDriver's admins still
 * approve carriers and set their pages; these admins run the rest.
 */
class CarrierAdmin extends Authenticatable implements HasDisplayName
{
    use HasApiTokens, HasRoles {
        HasRoles::hasPermissionTo as protected traitHasPermissionTo;
    }

    public const GUARD = 'carrier_admin';

    public const SUPER_ADMIN = 'super_admin';

    protected string $guard_name = self::GUARD;

    protected $fillable = ['name', 'email', 'password', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(self::SUPER_ADMIN);
    }

    /** A super admin passes every permission check without holding each permission. */
    public function hasPermissionTo($permission, $guardName = null): bool
    {
        return $this->isSuperAdmin() || $this->traitHasPermissionTo($permission, $guardName);
    }

    /** Shown next to its answers in a support chat, like an IziDriver admin's. */
    public function avatar(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'attachable');
    }

    public function getDisplayName(): string
    {
        return (string) $this->name;
    }

    /** Active admins who answer carriers' support chats (standalone): support.answer, or super admins. */
    public function scopeSupportStaff(Builder $query): Builder
    {
        return $query->where('is_active', true)->where(fn ($q) => $q
            ->whereHas('roles', fn ($r) => $r->where('name', self::SUPER_ADMIN))
            ->orWhereHas('roles.permissions', fn ($p) => $p->where('name', CarrierAdminPermission::SupportAnswer->value))
            ->orWhereHas('permissions', fn ($p) => $p->where('name', CarrierAdminPermission::SupportAnswer->value)));
    }
}
