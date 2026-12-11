<?php

namespace App\Http\Controllers\Api\CarrierAdmin;

use App\Domain\Carrier\Admin\CarrierPrivacyPolicy;
use App\Domain\Carrier\Admin\CarrierSetting;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/** What the landing page shows from the admin panel's settings — public. */
class LandingSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return $this->success([
            'contacts' => CarrierSetting::get(CarrierSetting::CONTACTS),
            'store_links' => CarrierSetting::get(CarrierSetting::STORE_LINKS),
            'privacy_policy_url' => CarrierPrivacyPolicy::url(),
        ]);
    }
}
