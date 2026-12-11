<?php

namespace App\Http\Controllers\Api\Carrier;

use App\Domain\Carrier\Actions\CarrierLoginAction;
use App\Domain\Carrier\Actions\CarrierRegisterAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Driver\Carrier\LoginCarrierRequest;
use App\Http\Requests\Driver\Carrier\RegisterCarrierRequest;
use App\Http\Resources\Carrier\CarrierResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarrierAuthController extends Controller
{
    public function login(
        LoginCarrierRequest $request,
        CarrierLoginAction $carrierLoginAction,
    ): JsonResponse {
        $result = $carrierLoginAction->execute(
            $request->validated('email'),
            $request->validated('password')
        );

        return $this->success(
            $result,
            'auth.login_success'
        );
    }
    public function me(Request $request): JsonResponse
    {
        return $this->success(
            new CarrierResource(
                $request->user()->load([
                    'locations.contacts',
                    'logo',
                    'package',
                ])->loadCount([
                    'vehicles' => fn ($q) => $q->where('status', '!=', 'sold'),
                    'employees' => fn ($q) => $q->where('status', 'active'),
                ])
            )
        );
    }
    public function register(
        RegisterCarrierRequest $request,
        CarrierRegisterAction $carrierRegisterAction,
    ): JsonResponse {
        $result = $carrierRegisterAction->execute($request->validated());

        return $this->success($result, 'auth.register_success');
    }
    public function logout(Request $request): JsonResponse
    {
        $carrier = $request->user('carrier');

        $carrier->currentAccessToken()->delete();

        return $this->success(
            null,
            'auth.logout_success'
        );
    }
}
