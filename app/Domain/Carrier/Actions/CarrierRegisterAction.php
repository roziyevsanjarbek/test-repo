<?php

namespace App\Domain\Carrier\Actions;

use App\Domain\Carrier\Admin\CarrierPrivacyPolicy;
use App\Domain\Carrier\Models\Carrier;
use App\Http\Resources\Carrier\CarrierResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CarrierRegisterAction
{
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $carrier = Carrier::create([
                'company_name' => $data['company_name'],

                'state_incorporated' => $data['state_incorporated'] ?? null,
                'website' => $data['website'] ?? null,
                'business_started_at' => $data['business_started_at'] ?? null,

                'email' => $data['email'],
                'username' => $data['username'],
                'tin' => $data['tin'],
                'password' => Hash::make($data['password']),

                'agreed_terms' => false,
                'agreed_terms_at' => now(),
                'privacy_accepted_at' => now(),
                'privacy_policy_version' => CarrierPrivacyPolicy::currentVersion(),

                'status' => 'pending',
            ]);

            // The office address is optional at sign-up; the carrier can add
            // locations later via POST /carrier/profile/locations.
            $location = array_filter([
                'name' => $data['location']['name'] ?? null,
                'address_line1' => $data['location']['address_line1'] ?? null,
                'city' => $data['location']['city'] ?? null,
                'region' => $data['location']['region'] ?? null,
                'phone' => $data['location']['phone'] ?? $data['phone'] ?? null,
            ], fn ($value) => $value !== null && $value !== '');

            if ($location !== []) {
                $carrier->locations()->create([...$location, 'is_primary' => true]);
            }

            return [
                'message' => 'Your registration has been submitted successfully. Please wait for approval. We will notify you by email once your account is approved.',
                'carrier' => new CarrierResource($carrier->load('locations.contacts')),
            ];
        });
    }
}
