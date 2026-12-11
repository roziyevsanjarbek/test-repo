<?php

namespace App\Http\Resources\CarrierAdmin;

use App\Domain\Carrier\Admin\CarrierAdmin;
use App\Domain\Carrier\Admin\CarrierAdminPermission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CarrierAdmin */
class CarrierAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_active' => $this->is_active,
            'is_super_admin' => $this->isSuperAdmin(),
            'roles' => $this->roles->pluck('name')->values(),
            'permissions' => $this->isSuperAdmin()
                ? CarrierAdminPermission::values()
                : CarrierAdminPermission::ordered($this->getAllPermissions()->pluck('name')->all()),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
