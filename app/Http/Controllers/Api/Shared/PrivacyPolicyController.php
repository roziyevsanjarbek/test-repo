<?php

namespace App\Http\Controllers\Api\Shared;

use App\Domain\Carrier\Admin\CarrierPrivacyPolicy;
use App\Http\Controllers\Controller;
use App\Support\PrivacyPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Shared across both actor guards (driver/carrier)
 * — each already got `privacy_accepted_at`/`privacy_policy_version` columns
 * (see the 2026_09_16_1100* migrations). Carrier also
 * capture this at registration time (its own register request/action) —
 * this controller exists for Driver (no registration form, phone/OTP only)
 * and for re-consent whenever PrivacyPolicy::CURRENT_VERSION changes and an
 * existing user's stored version falls behind it.
 */
class PrivacyPolicyController extends Controller
{
    private const GUARDS = ['driver', 'carrier'];

    public function status(Request $request): JsonResponse
    {
        $actor = $this->resolveActor($request);
        [$version, $url] = $this->policyFor($actor);

        return $this->success([
            'current_version' => $version,
            'url' => $url,
            'accepted_version' => $actor->privacy_policy_version,
            'accepted_at' => $actor->privacy_accepted_at,
            'needs_acceptance' => $actor->privacy_policy_version !== $version,
        ]);
    }

    public function accept(Request $request): JsonResponse
    {
        $request->validate([
            'accepted' => ['required', 'accepted'],
        ]);

        $actor = $this->resolveActor($request);

        $actor->update([
            'privacy_accepted_at' => now(),
            'privacy_policy_version' => $this->policyFor($actor)[0],
        ]);

        return $this->success([
            'accepted_at' => $actor->privacy_accepted_at,
            'accepted_version' => $actor->privacy_policy_version,
        ], 'privacy_policy.accepted');
    }

    /**
     * The version and page an actor accepts: carriers follow IziCarrier's own
     * policy once its admins publish one (the class exists only where carriers
     * live); drivers always the common one.
     *
     * @return array{0: string, 1: string}
     */
    private function policyFor(Model $actor): array
    {
        if ($actor->getMorphClass() === 'carrier') {
            return [CarrierPrivacyPolicy::currentVersion(), CarrierPrivacyPolicy::url()];
        }

        return [PrivacyPolicy::CURRENT_VERSION, PrivacyPolicy::url()];
    }

    private function resolveActor(Request $request): Model
    {
        foreach (self::GUARDS as $guard) {
            if ($user = $request->user($guard)) {
                return $user;
            }
        }

        abort(401, 'Unauthenticated.');
    }
}
