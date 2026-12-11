<?php

namespace App\Domain\Carrier\Actions;

use App\Domain\Carrier\Models\Carrier;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\Carrier\CarrierResource;

class CarrierLoginAction
{
    public function execute(string $email, string $password): array
    {
        $carrier = Carrier::query()
            ->where('email', $email)
            ->first();

        if (! $carrier || ! Hash::check($password, $carrier->password)) {
            throw ValidationException::withMessages([
                'email' => ['auth.invalid_credentials'],
            ]);
        }

        if ($carrier->status !== 'approved') {
            throw ValidationException::withMessages([
                'carrier' => ['carrier.not_approved'],
            ]);
        }

        // $carrier->tokens()->delete();

        $token = $carrier->createToken('carrier')->plainTextToken;

        return [
            'token' => $token,
            'carrier' => new CarrierResource($carrier->load('package')),
        ];
    }
}