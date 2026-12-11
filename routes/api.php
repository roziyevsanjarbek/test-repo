<?php

// routes/api.php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

// After the split a project lacks the other one's route files (tools/split):
// a missing file is skipped.
$load = function (string $file, ?string $guard = null): void {
    if (! is_file($path = __DIR__.'/'.$file)) {
        return;
    }
    $guard === null ? require $path : Route::middleware($guard)->group($path);
};

$load('api/broadcasting.php');
$load('api/auth.php');

$load('api/driver.php', 'auth:driver');
$load('api/Admin/admin.php', 'auth:admin');
$load('api/LogiHub/transport_offer.php');
$load('api/LogiHub/transport-offer-dashboard.php');
$load('api/LogiHub/transport_offer_request.php');
$load('api/LogiHub/saved_search.php');
$load('api/reviews.php');
$load('api/Admin/admin-queue-services.php');
$load('api/TruckFlow/driver-truckflow.php');
$load('api/TruckFlow/admin-truckflow.php');
$load('api/TruckFlow/truckflow-shared.php');
$load('api/lookup.php');
$load('api/chat.php');
$load('api/checkpoint.php');
$load('api/fuel-station.php');
$load('api/driver-cargo.php');
$load('api/carrier-cargo.php');
$load('api/dashboard-stats.php');
$load('api/TruckMarket/truck-market.php');
$load('api/TruckMarket/admin-truck-market.php');
$load('api/privacy-policy.php');
$load('api/wallet.php');
$load('api/service.php');
$load('api/click.php');
$load('api/notifications.php');

$load('HH/api.php');
// IziCarrier's own admin panel. IziDriver keeps every route file (its gateway
// needs them), but has no such admins: the file names their class as it loads.
if (class_exists(\App\Domain\Carrier\Admin\CarrierAdmin::class)) {
    $load('api/carrier-admin.php');
}
