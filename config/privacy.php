<?php

/*
|--------------------------------------------------------------------------
| Privacy policy page (GET /privacy-policy)
|--------------------------------------------------------------------------
| The operator's details shown in the policy text. Until a value is set in
| .env (an empty `KEY=` counts as unset) the page shows the bracketed
| placeholder, so a missing detail is visible rather than silently blank.
| The policy's effective / last-edited date is
| App\Support\PrivacyPolicy::CURRENT_VERSION.
*/

return [
    'app_name' => env('PRIVACY_APP_NAME') ?: 'IziDriver',
    'company' => env('PRIVACY_COMPANY_NAME') ?: '[KOMPANIYA NOMI]',
    'tin' => env('PRIVACY_COMPANY_TIN') ?: '[STIR]',
    'address' => env('PRIVACY_COMPANY_ADDRESS') ?: '[YURIDIK MANZIL]',
    'email' => env('PRIVACY_COMPANY_EMAIL') ?: '[EMAIL]',
    'phone' => env('PRIVACY_COMPANY_PHONE') ?: '[TELEFON]',
    'website' => env('PRIVACY_COMPANY_WEBSITE') ?: '[SAYT]',

    // How long data is kept after an account deletion request (policy §10.2).
    'retention_days' => (int) (env('PRIVACY_RETENTION_DAYS') ?: 90),
];
