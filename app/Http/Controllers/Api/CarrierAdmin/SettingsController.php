<?php

namespace App\Http\Controllers\Api\CarrierAdmin;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Carrier\Admin\CarrierPrivacyPolicy;
use App\Domain\Carrier\Admin\CarrierSetting;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Section 10: landing contacts, store links and the carriers' privacy policy.
 * IziCarrier's own in both modes (the landing and the carrier panel are its);
 * connected, IziDriver's admins change them through the admin gateway.
 */
class SettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return $this->success([
            'contacts' => CarrierSetting::get(CarrierSetting::CONTACTS),
            'store_links' => CarrierSetting::get(CarrierSetting::STORE_LINKS),
            'privacy_policy' => [
                ...CarrierPrivacyPolicy::settings(),
                'current_version' => CarrierPrivacyPolicy::currentVersion(),
                'url' => CarrierPrivacyPolicy::url(),
            ],
        ]);
    }

    public function updateContacts(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'telegram' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'array:uz,ru,en'],
            'address.*' => ['nullable', 'string', 'max:500'],
        ]);

        CarrierSetting::put(CarrierSetting::CONTACTS, $data);
        AuditLog::ifCarrierAdmin('settings.contacts_updated', null, $data);

        return $this->show();
    }

    public function updateStoreLinks(Request $request): JsonResponse
    {
        $data = $request->validate([
            'app_store' => ['nullable', 'url', 'max:2048'],
            'google_play' => ['nullable', 'url', 'max:2048'],
        ]);

        CarrierSetting::put(CarrierSetting::STORE_LINKS, $data);
        AuditLog::ifCarrierAdmin('settings.store_links_updated', null, $data);

        return $this->show();
    }

    /**
     * Saves the policy text. With `new_version` every carrier is asked to
     * accept it again; without, it is a correction of the version in force.
     */
    public function updatePrivacyPolicy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'array:'.implode(',', CarrierPrivacyPolicy::LOCALES)],
            'text.uz' => ['required', 'string', 'max:100000'],
            'text.ru' => ['nullable', 'string', 'max:100000'],
            'text.en' => ['nullable', 'string', 'max:100000'],
            'new_version' => ['sometimes', 'boolean'],
        ]);

        $current = CarrierPrivacyPolicy::settings();
        $newVersion = ($data['new_version'] ?? false) || ! CarrierPrivacyPolicy::hasOwn();
        CarrierSetting::put(CarrierSetting::PRIVACY_POLICY, [
            'version' => $newVersion ? 'carrier-'.now()->format('Y-m-d-His') : $current['version'],
            'published_at' => $newVersion ? now()->toIso8601String() : $current['published_at'],
            'text' => $data['text'],
        ]);
        AuditLog::ifCarrierAdmin('settings.privacy_policy_updated', null, ['version' => CarrierPrivacyPolicy::currentVersion(), 'new_version' => $newVersion]);

        return $this->show();
    }
}
