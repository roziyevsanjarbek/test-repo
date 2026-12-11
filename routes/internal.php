<?php

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Http\Controllers\Internal\CarrierApi\AdminDeskController;
use App\Http\Controllers\Internal\CarrierApi\DriverDirectoryController;
use App\Http\Controllers\Internal\CarrierApi\DriverFilesController;
use App\Http\Controllers\Internal\CarrierApi\DriverNotificationsController;
use App\Http\Controllers\Internal\CarrierApi\ReferenceController;
use App\Http\Controllers\Internal\IntegrationEventController;
use App\Models\Conversation;
use App\Services\Chat\ChatService;
use App\Support\Chat\ChatOwnership;
use App\Support\Chat\DriverChatRoutes;
use App\Support\Internal\AdminGatewayRoutes;
use App\Support\Internal\DriverGatewayRoutes;
use App\Support\Internal\InternalSignature;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

/*
| Internal API (docs/architecture/split/internal-api.md), under /internal/v1.
| Closed to the outside: every request is signed (internal.signed), and nginx
| opens /internal only to 127.0.0.1. Loaded after routes/api.php.
*/

// Health check of the link itself: who called.
Route::middleware('internal.signed')->get('ping', fn (Request $request) => response()->json([
    'success' => true,
    'message' => 'pong',
    'data' => ['caller' => $request->header(InternalSignature::SERVICE)],
]));

// Events from the other project (internal-api.md §4).
Route::middleware('internal.signed')->post('events', IntegrationEventController::class);

/*
| IziDriver's API for IziCarrier (internal-api.md §2): drivers, their files
| and notifications, the support admins, border queues and fuel stations.
| IziCarrier reaches it through App\Infrastructure\IziDriver (DRIVER_PROVIDER=izidriver).
*/
Route::middleware('internal.signed:izicarrier')->group(function () {
    Route::get('drivers/lookup', [DriverDirectoryController::class, 'lookup']);
    Route::get('drivers', [DriverDirectoryController::class, 'index']);
    Route::post('drivers', [DriverDirectoryController::class, 'register']);
    Route::post('drivers/resumes', [DriverDirectoryController::class, 'resumes']);
    Route::get('drivers/{driver}', [DriverDirectoryController::class, 'show'])->whereNumber('driver');
    Route::get('drivers/{driver}/location/latest', [DriverDirectoryController::class, 'latestPosition'])->whereNumber('driver');
    Route::post('drivers/{driver}/location', [DriverDirectoryController::class, 'recordPosition'])->whereNumber('driver');

    Route::post('drivers/{driver}/files', [DriverFilesController::class, 'store'])->whereNumber('driver');
    Route::get('drivers/{driver}/files/{file}', [DriverFilesController::class, 'show'])->whereNumber(['driver', 'file']);
    Route::post('driver-files/batch', [DriverFilesController::class, 'batch']);

    Route::post('drivers/{driver}/notify', [DriverNotificationsController::class, 'notify'])->whereNumber('driver');
    Route::post('drivers/{driver}/chat-push', [DriverNotificationsController::class, 'chatPush'])->whereNumber('driver');

    Route::get('admins/staff', [AdminDeskController::class, 'staff']);
    Route::post('admins/{admin}/chat-message', [AdminDeskController::class, 'chatMessage'])->whereNumber('admin');

    Route::post('reference/checkpoints/overview', [ReferenceController::class, 'checkpoints']);
    Route::get('reference/checkpoints/{checkpoint}', [ReferenceController::class, 'checkpoint'])->whereNumber('checkpoint');
    Route::get('reference/fuel-stations/summary', [ReferenceController::class, 'fuelSummary']);
    Route::get('reference/fuel-stations/map', [ReferenceController::class, 'fuelMap']);
    Route::get('reference/fuel-stations', [ReferenceController::class, 'fuelStations']);
    Route::get('reference/fuel-stations/{station}', [ReferenceController::class, 'fuelStation'])->whereNumber('station');
    Route::get('reference/parkings/summary', [ReferenceController::class, 'parkingSummary']);
    Route::get('reference/parkings/map', [ReferenceController::class, 'parkingMap']);
    Route::get('reference/parkings', [ReferenceController::class, 'parkings']);
    Route::get('reference/parkings/{parking}', [ReferenceController::class, 'parking'])->whereNumber('parking');
});

/*
| The /api/chat endpoints IziCarrier serves to IziDriver's drivers or admins
| (signed in by $guard), only for its own conversations, plus whether the
| user may listen to support.{id} (IziDriver's broadcast auth).
*/
$chatRoutes = function (string $guard): void {
    $scoped = [$guard, 'chat.owner:'.ChatOwnership::IZICARRIER];

    Route::get('chat/conversations/{conversation}/access', fn (Conversation $conversation, ChatService $chat) => response()->json([
        'success' => true,
        'message' => 'success',
        'data' => ['allowed' => $chat->canAccessConversation($conversation, auth()->user())],
    ]))->middleware($scoped);

    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (! DriverChatRoutes::servedByCarrier($route)) {
            continue;
        }

        Route::match(
            array_values(array_diff($route->methods(), ['HEAD'])),
            preg_replace('#^api/#', '', $route->uri()),
            $route->getAction('uses'),
        )
            ->middleware($scoped)
            ->setWheres($route->wheres);
    }
};

/*
| Driver gateway, IziCarrier side (internal-api.md §3.1): every endpoint of
| DriverGatewayRoutes again under driver-api/..., same controller, method,
| path parameters and constraints. Only IziDriver may call them, naming the
| driver in X-Driver-Id; the app's own token never comes here.
*/
Route::middleware(['internal.signed:izidriver', SubstituteBindings::class])
    ->prefix(DriverGatewayRoutes::PREFIX)
    ->group(function () use ($chatRoutes) {
        Route::get('whoami', fn () => response()->json([
            'success' => true,
            'message' => 'success',
            'data' => ['driver_id' => DriverProfile::current()->id],
        ]))->middleware('gateway.driver');

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'internal/') || ! DriverGatewayRoutes::covers($route)) {
                continue;
            }

            $signedIn = collect($route->middleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'auth:'));

            Route::match(
                array_values(array_diff($route->methods(), ['HEAD'])),
                preg_replace('#^api/#', '', $route->uri()),
                $route->getAction('uses'),
            )
                ->middleware($signedIn ? 'gateway.driver' : 'gateway.driver:optional')
                ->setWheres($route->wheres);
        }

        // The driver's chats with carriers (internal-api.md §3.2): only
        // IziCarrier's conversations, the driver's support chat stays in IziDriver.
        $chatRoutes('gateway.driver');
    });

/*
| Admin gateway, IziCarrier side: IziDriver's admins, named in X-Admin-Id,
|   - answer carrier support and write in IziCarrier's chats (internal-api.md §3.2);
|   - manage carriers, their pages and packages and moderate the truck market
|     (AdminGatewayRoutes) — same controller, method, path and constraints.
|     IziDriver has checked the admin's permission before forwarding.
*/
Route::middleware(['internal.signed:izidriver', SubstituteBindings::class])
    ->prefix(DriverGatewayRoutes::ADMIN_PREFIX)
    ->group(function () use ($chatRoutes) {
        $chatRoutes('gateway.admin');

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'internal/') || ! AdminGatewayRoutes::covers($route)) {
                continue;
            }

            Route::match(
                array_values(array_diff($route->methods(), ['HEAD'])),
                preg_replace('#^api/#', '', $route->uri()),
                $route->getAction('uses'),
            )
                ->middleware('gateway.admin')
                ->setWheres($route->wheres)
                ->setDefaults($route->defaults);
        }
    });
