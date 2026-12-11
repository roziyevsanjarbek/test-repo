<?php

namespace App\Http\Controllers\Api\CarrierAdmin;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Carrier\Admin\CarrierAdmin;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\CarrierAdmin\CarrierAdminResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Section 11: IziCarrier's admins. The last active super admin cannot be removed, blocked or demoted. */
class AdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = CarrierAdmin::query()
            ->with('roles')
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 25);

        return $this->responsePagination($page, CarrierAdminResource::collection($page->items()));
    }

    public function show(CarrierAdmin $admin): JsonResponse
    {
        return $this->success(new CarrierAdminResource($admin->load('roles')));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:carrier_admins,email'],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', CarrierAdmin::GUARD)],
        ]);

        $admin = DB::transaction(function () use ($data) {
            $admin = CarrierAdmin::query()->create([...$data, 'email' => strtolower($data['email'])]);
            $admin->syncRoles($data['roles'] ?? []);

            return $admin;
        });
        AuditLog::record('admin.created', $admin, ['email' => $admin->email, 'roles' => $data['roles'] ?? []]);

        return $this->success(new CarrierAdminResource($admin->load('roles')), 'Admin created.', 201);
    }

    public function update(Request $request, CarrierAdmin $admin): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', Rule::unique('carrier_admins', 'email')->ignore($admin->id)],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', CarrierAdmin::GUARD)],
        ]);

        $losesSuper = $admin->isSuperAdmin()
            && ((array_key_exists('roles', $data) && ! in_array(CarrierAdmin::SUPER_ADMIN, $data['roles'], true))
                || (array_key_exists('is_active', $data) && ! $data['is_active']));
        if ($losesSuper) {
            $this->keepOneSuperAdmin($admin);
        }
        if ($admin->is($request->user()) && array_key_exists('is_active', $data) && ! $data['is_active']) {
            throw new ApiException('response.carrier_admin.cannot_block_self', [], 422);
        }

        DB::transaction(function () use ($admin, $data) {
            $admin->fill(collect($data)->except('roles')->all())->save();
            if (array_key_exists('roles', $data)) {
                $admin->syncRoles($data['roles']);
            }
            if (array_key_exists('is_active', $data) && ! $data['is_active']) {
                $admin->tokens()->delete(); // signed out everywhere
            }
        });
        AuditLog::record('admin.updated', $admin, collect($data)->except('password')->all() + (isset($data['password']) ? ['password' => 'changed'] : []));

        return $this->success(new CarrierAdminResource($admin->load('roles')), 'Admin updated.');
    }

    public function destroy(Request $request, CarrierAdmin $admin): JsonResponse
    {
        if ($admin->is($request->user())) {
            throw new ApiException('response.carrier_admin.cannot_delete_self', [], 422);
        }
        if ($admin->isSuperAdmin()) {
            $this->keepOneSuperAdmin($admin);
        }

        DB::transaction(function () use ($admin) {
            $admin->tokens()->delete();
            $admin->syncRoles([]);
            $admin->delete();
        });
        AuditLog::record('admin.deleted', $admin, ['email' => $admin->email]);

        return $this->success(null, 'Admin deleted.');
    }

    private function keepOneSuperAdmin(CarrierAdmin $admin): void
    {
        $others = CarrierAdmin::role(CarrierAdmin::SUPER_ADMIN, CarrierAdmin::GUARD)
            ->where('is_active', true)
            ->whereKeyNot($admin->id)
            ->exists();
        if (! $others) {
            throw new ApiException('response.carrier_admin.last_super_admin', [], 422);
        }
    }
}
