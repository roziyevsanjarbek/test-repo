<?php

/*
| Internal API between IziDriver and IziCarrier (docs/architecture/split/internal-api.md).
| Every request is signed with the caller's secret; each direction has its own.
*/
return [

    // Who this application is: izidriver | izicarrier. The monolith answers as both.
    'self' => env('IZI_SERVICE', 'izidriver'),

    // Shared secret of each caller, by the X-Izi-Service it signs as.
    'secrets' => [
        'izidriver' => env('IZIDRIVER_TO_CARRIER_SECRET'),
        'izicarrier' => env('IZICARRIER_TO_DRIVER_SECRET'),
    ],

    // Seconds a signed request stays valid (both ways, for clock drift).
    'max_skew' => (int) env('INTERNAL_API_MAX_SKEW', 300),

    /*
    | How IziDriver serves the app's carrier endpoints (DriverGatewayRoutes):
    |   inline   — the monolith: the controllers run right here (default);
    |   loopback — signed, through /internal/v1/driver-api of this same app
    |              (proves the gateway before the split);
    |   http     — signed, to IziCarrier at carrier_url.
    */
    'carrier_gateway' => env('CARRIER_GATEWAY', 'inline'),
    'carrier_url' => env('IZICARRIER_INTERNAL_URL', 'http://127.0.0.1:8001'),
    'timeout' => (int) env('INTERNAL_API_TIMEOUT', 5),
    'upload_timeout' => (int) env('INTERNAL_API_UPLOAD_TIMEOUT', 30),

    // How long a write answered under an X-Idempotency-Key is replayed.
    'idempotency_ttl' => (int) env('INTERNAL_API_IDEMPOTENCY_TTL', 86400),

    /*
    | Events to the other project (internal-api.md §4), queued and retried:
    |   none     — the monolith: one database, nothing to send (default);
    |   loopback — signed, to /internal/v1/events of this same app;
    |   http     — signed, to event_target_url.
    */
    'event_delivery' => env('INTERNAL_EVENT_DELIVERY', 'none'),
    'event_target_url' => env('INTERNAL_EVENT_TARGET_URL', env('IZICARRIER_INTERNAL_URL', 'http://127.0.0.1:8001')),

    // Events this project handles: type => IntegrationEventHandler class. Others are accepted and dropped.
    'event_handlers' => [
        'driver.updated' => App\Domain\Carrier\Drivers\SyncDriverProfile::class,
        'driver.deleted' => App\Domain\Carrier\Drivers\SyncDriverProfile::class,
        'chat.broadcast' => App\Infrastructure\Chat\RelayChatBroadcast::class,
    ],

    /*
    | Where IziCarrier's DriverProfile reads drivers from:
    |   drivers  — IziDriver's drivers table itself (the monolith, default);
    |   snapshot — its own driver_profiles copy, kept by the driver.* events.
    | Before snapshot: migrate, set INTERNAL_EVENT_DELIVERY, then run
    | `php artisan driver-profiles:sync`.
    */
    'driver_profiles' => env('DRIVER_PROFILES', 'drivers'),

    /*
    | Where IziCarrier's AdminProfile (an IziDriver admin in its chats) reads from:
    |   admins — IziDriver's admins table itself (the monolith);
    |   copy   — its own admin_profiles (id, name): filled by tools/split/database.php
    |            and kept by the admin gateway's X-Admin-Name. IziCarrier's default.
    */
    'admin_profiles' => env('ADMIN_PROFILES', env('IZI_SERVICE', 'izidriver') === 'izicarrier' ? 'copy' : 'admins'),

    /*
    | How IziCarrier reaches drivers, admins and reference data
    | (App\Contracts\Drivers, Admins, Reference — internal-api.md §2):
    |   local     — the monolith: IziDriver's tables right here (default);
    |   izidriver — signed calls to IziDriver's /internal/v1 (driver_url;
    |               driver_transport=loopback sends them through this same app);
    |   none      — standalone IziCarrier, no IziDriver at all (internal-api.md §5).
    */
    'driver_provider' => env('DRIVER_PROVIDER', 'local'),
    'driver_transport' => env('IZIDRIVER_TRANSPORT', 'http'),
    'driver_url' => env('IZIDRIVER_INTERNAL_URL', 'http://127.0.0.1:8000'),
];
