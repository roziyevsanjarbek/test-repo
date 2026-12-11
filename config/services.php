<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Telegram Bot Configuration
    |--------------------------------------------------------------------------
    */
    'telegram' => [
        'bot_username' => env('BOT_USERNAME'),
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'telegram_notification_bot_token' => env('TELEGRAM_NOTIFICATION_BOT_TOKEN'),
        'sms_chat_id' => env('TELEGRAM_SMS_CHAT_ID'),
    ],

    // Local OCR used to read the PINFL off uploaded passports (apt install tesseract-ocr).
    'tesseract' => [
        'binary' => env('TESSERACT_BINARY', 'tesseract'),
    ],

    // Key of the HMAC in drivers.pinfl_hash. Changing it breaks every stored hash, so set it once.
    'pinfl' => [
        'hash_key' => env('PINFL_HASH_KEY'),
    ],

    'checkpoint_scraper' => [
        'api_key' => env('CHECKPOINT_SCRAPER_API_KEY'),
        'base_url' => env('CHECKPOINT_SCRAPER_BASE_URL', 'https://scrape.izisol.uz'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Click (docs.click.uz) — Merchant "IZISOL" MCHJ, Service ID 112571
    |--------------------------------------------------------------------------
    | merchant_id/service_id/merchant_user_id/secret_key are the four values
    | Click hands over at registration. secret_key signs/verifies both
    | directions: the MD5 sign_string on inbound Prepare/Complete webhooks
    | (Shop API), and the SHA1 Auth header on our own outbound calls to
    | api.click.uz/v2/merchant/* (Merchant API — status checks, reversal).
    */
    'click' => [
        'merchant_id' => env('CLICK_MERCHANT_ID'),
        'service_id' => env('CLICK_SERVICE_ID'),
        'merchant_user_id' => env('CLICK_MERCHANT_USER_ID'),
        'secret_key' => env('CLICK_SECRET_KEY'),
        'checkout_url' => env('CLICK_CHECKOUT_URL', 'https://my.click.uz/services/pay'),
        'api_base_url' => env('CLICK_API_BASE_URL', 'https://api.click.uz/v2/merchant'),
    ],

    // EGS loads (Zanjeer CRM) shown to carriers — Api\Carrier\Cargo\EgsLoadController.
    'zanjeer' => [
        'url' => env('ZANJEER_API_URL', 'https://crm.zanjeer.uz/api/v1'),
        'token' => env('ZANJEER_API_TOKEN'),
    ],

];
