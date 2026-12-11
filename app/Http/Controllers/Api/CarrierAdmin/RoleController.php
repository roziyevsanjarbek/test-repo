<?php

namespace App\Http\Controllers\Api\CarrierAdmin;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Carrier\Admin\CarrierAdmin;
use App\Domain\Carrier\Admin\CarrierAdminPermission;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Section 11: roles of IziCarrier's admins (`carrier_admin` guard) and the permission list. */
class RoleController extends Controller
{
    public function permissions(): JsonResponse
    {
        return $this->success(CarrierAdminPermission::values());
    }

    public function index(): JsonResponse
    {
        $roles = Role::query()->where('guard_name', CarrierAdmin::GUARD)->with('permissions')->withCount('users')->orderBy('id')->get();

        return $this->success($roles->map(fn (Role $role) => $this->row($role))->values());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $role = Role::create(['name' => $data['name'], 'guard_name' => CarrierAdmin::GUARD]);
        $role->syncPermissions($this->permissionModels($data['permissions'] ?? []));
        AuditLog::record('role.created', $role, $data);

        return $this->success($this->row($role->load('permissions')), 'Role created.', 201);
    }

    public function update(Request $request, int $role): JsonResponse
    {
        $model = $this->find($role);
        $data = $this->validated($request, $model);
        if ($model->name === CarrierAdmin::SUPER_ADMIN && isset($data['name']) && $data['name'] !== CarrierAdmin::SUPER_ADMIN) {
            throw new ApiException('response.carrier_admin.super_admin_role_fixed', [], 422);
        }

        if (isset($data['name'])) {
            $model->update(['name' => $data['name']]);
        }
        if (array_key_exists('permissions', $data)) {
            $model->syncPermissions($this->permissionModels($data['permissions']));
        }
        AuditLog::record('role.updated', $model, $data);

        return $this->success($this->row($model->load('permissions')), 'Role updated.');
    }

    public function destroy(int $role): JsonResponse
    {
        $model = $this->find($role);
        if ($model->name === CarrierAdmin::SUPER_ADMIN) {
            throw new ApiException('response.carrier_admin.super_admin_role_fixed', [], 422);
        }
        $model->delete();
        AuditLog::record('role.deleted', $model, ['name' => $model->name]);

        return $this->success(null, 'Role deleted.');
    }

    private function find(int $id): Role
    {
        return Role::query()->where('guard_name', CarrierAdmin::GUARD)->findOrFail($id);
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => [$role ? 'sometimes' : 'required', 'string', 'max:64',
                Rule::unique('roles', 'name')->where('guard_name', CarrierAdmin::GUARD)->ignore($role?->id)],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::in(CarrierAdminPermission::values())],
        ]);
    }

    /** @param  list<string>  $names */
    private function permissionModels(array $names): array
    {
        return array_map(fn (string $name) => Permission::findOrCreate($name, CarrierAdmin::GUARD), $names);
    }

    private function row(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->name === CarrierAdmin::SUPER_ADMIN
                ? CarrierAdminPermission::values()
                : CarrierAdminPermission::ordered($role->permissions->pluck('name')->all()),
            'admins_count' => $role->users_count ?? null,
        ];
    }
}
