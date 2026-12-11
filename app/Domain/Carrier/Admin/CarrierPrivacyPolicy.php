<?php

namespace App\Domain\Carrier\Admin;

use App\Support\PrivacyPolicy;

/**
 * The privacy policy carriers accept. Until IziCarrier's admins publish one
 * of their own (settings `privacy_policy`), it is the common policy
 * (App\Support\PrivacyPolicy); after that, its text, version and page are
 * IziCarrier's. Drivers' policy is never touched here.
 */
final class CarrierPrivacyPolicy
{
    public const LOCALES = ['uz', 'ru', 'en'];

    /** @return array{version?: string, published_at?: string, text?: array<string, string|null>} */
    public static function settings(): array
    {
        return CarrierSetting::get(CarrierSetting::PRIVACY_POLICY);
    }

    public static function hasOwn(): bool
    {
        return filled(self::settings()['version'] ?? null);
    }

    public static function currentVersion(): string
    {
        return self::settings()['version'] ?? PrivacyPolicy::CURRENT_VERSION;
    }

    public static function url(): string
    {
        return self::hasOwn() ? route('carrier-privacy-policy') : PrivacyPolicy::url();
    }

    /** The text in the asked language, else Uzbek, else whatever exists. */
    public static function text(?string $locale): ?string
    {
        $texts = array_filter(self::settings()['text'] ?? []);

        return $texts[$locale] ?? $texts['uz'] ?? (reset($texts) ?: null);
    }
}
