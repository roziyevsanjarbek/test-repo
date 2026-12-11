<?php

namespace App\Support;

/**
 * Single source of truth for "which privacy policy version is currently in
 * force". Bump CURRENT_VERSION whenever the published policy text changes
 * materially — every actor whose stored `privacy_policy_version` no longer
 * matches is then treated as needing to re-accept
 * (PrivacyPolicyController::status()).
 */
class PrivacyPolicy
{
    public const CURRENT_VERSION = '2026-09-16';

    /**
     * Where the document itself is published (PRIVACY_POLICY_URL).
     */
    public static function url(): string
    {
        return config('app.privacy_policy_url');
    }
}
