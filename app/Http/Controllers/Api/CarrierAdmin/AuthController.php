<?php

namespace App\Http\Controllers\Api\CarrierAdmin;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Carrier\Admin\CarrierAdmin;
use App\Http\Controllers\Controller;
use App\Http\Resources\CarrierAdmin\CarrierAdminResource;
use App\Support\Split\Standalone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Sign-in and own profile of an IziCarrier admin. */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $admin = CarrierAdmin::query()->where('email', strtolower(trim($data['email'])))->first();
        if (! $admin || ! Hash::check($data['password'], $admin->password)) {
            throw ValidationException::withMessages(['email' => [__('auth.failed')]]);
        }
        if (! $admin->is_active) {
            return $this->error('This admin is blocked.', 403);
        }

        $admin->forceFill(['last_login_at' => now()])->save();
        Auth::guard(CarrierAdmin::GUARD)->setUser($admin);
        AuditLog::record('auth.login');

        return $this->success([
            'token' => $admin->createToken('carrier-admin')->plainTextToken,
            'admin' => $this->profile($admin),
        ], 'Signed in.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->success(null, 'Signed out.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success($this->profile($request->user()));
    }

    public function update(Request $request): JsonResponse
    {
        /** @var CarrierAdmin $admin */
        $admin = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', Rule::unique('carrier_admins', 'email')->ignore($admin->id)],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'confirmed'],
            'current_password' => ['required_with:password,email', 'current_password:'.CarrierAdmin::GUARD],
        ]);
        unset($data['current_password']);

        $admin->fill($data)->save();
        AuditLog::record('profile.updated', $admin, ['fields' => array_keys($data)]);

        return $this->success($this->profile($admin), 'Profile updated.');
    }

    /** The signed-in admin, and whether IziCarrier runs on its own (the panel shows the standalone-only sections then). */
    private function profile(CarrierAdmin $admin): array
    {
        return [...(new CarrierAdminResource($admin->load('roles')))->resolve(), 'standalone' => Standalone::active()];
    }
}
