<?php

use App\Domain\Cargo\Exceptions\CargoStateException;
use App\Exceptions\ApiException;
use App\Http\Middleware\AuthenticateGatewayAdmin;
use App\Http\Middleware\AuthenticateGatewayDriver;
use App\Http\Middleware\BroadcastAuth;
use App\Http\Middleware\EnsureCarrierFeature;
use App\Http\Middleware\EnsureStandalone;
use App\Http\Middleware\ForwardAdminGateway;
use App\Http\Middleware\ForwardChat;
use App\Http\Middleware\ForwardDriverGateway;
use App\Http\Middleware\ScopeChatToOwner;
use App\Http\Middleware\VerifyCheckpointScraperToken;
use App\Http\Middleware\VerifyInternalSignature;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function () {
            Illuminate\Support\Facades\Route::prefix('internal/v1')->group(__DIR__.'/../routes/internal.php');
            // The app's carrier endpoints go through the driver gateway (internal.carrier_gateway).
            // (IziDriver's middleware: a fork without them skips this — tools/split.)
            if (class_exists(ForwardDriverGateway::class)) {
                ForwardDriverGateway::attachTo(Illuminate\Support\Facades\Route::getRoutes());
            }
            // And a driver's or admin's chat is split between the two projects (internal-api.md §3.2).
            if (class_exists(ForwardChat::class)) {
                ForwardChat::attachTo(Illuminate\Support\Facades\Route::getRoutes());
            }
            // And the admin panel's carrier management goes to IziCarrier's admin API.
            if (class_exists(ForwardAdminGateway::class)) {
                ForwardAdminGateway::attachTo(Illuminate\Support\Facades\Route::getRoutes());
            }
            // A fork of the split keeps only its own controllers' routes (no-op in the monolith).
            App\Support\Split\SplitRoutes::prune(app('router'));
        },
    )->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->withMiddleware(function (Middleware $middleware): void {

        // After the token is checked, before route-model binding: a forwarded
        // call must not need IziCarrier's models here.
        $middleware->prependToPriorityList(SubstituteBindings::class, ForwardDriverGateway::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, ForwardChat::class);

        $middleware->alias([
            'broadcast.auth' => BroadcastAuth::class,
            'scraper.auth' => VerifyCheckpointScraperToken::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'feature' => EnsureCarrierFeature::class,
            'internal.signed' => VerifyInternalSignature::class,
            'gateway.driver' => AuthenticateGatewayDriver::class,
            'gateway.admin' => AuthenticateGatewayAdmin::class,
            // Literal aliases (each class's ALIAS): a fork may not have the class.
            'driver.gateway' => ForwardDriverGateway::class,
            'chat.gateway' => ForwardChat::class,
            'admin.gateway' => ForwardAdminGateway::class,
            'chat.owner' => ScopeChatToOwner::class,
            'standalone' => EnsureStandalone::class,
        ]);

    })
    ->withExceptions(function ($exceptions) {
        $exceptions->render(function (ApiException $e) {
            return response()->json([
                'success' => false,
                'message' => [
                    'key' => $e->key,
                    'params' => $e->params,
                ],
            ], $e->status);
        });
        $exceptions->render(function (CargoStateException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        });
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            // internal/* too: the driver gateway passes these answers on unchanged.
            if (! $request->is('api/*') && ! $request->is('internal/*')) {
                return null;
            }

            $previous = $exception->getPrevious();

            if ($previous instanceof ModelNotFoundException) {
                return response()->json([
                    'success' => false,
                    'message' => class_basename($previous->getModel()).' not found',
                ], 404);
            }

            // A matched route that 404s itself — abort(404, 'Service not
            // found') and the like — keeps its own message; only a URL no
            // route matches is "Route not found".
            $message = $request->route() !== null && $exception->getMessage() !== ''
                ? $exception->getMessage()
                : 'Route not found';

            return response()->json([
                'success' => false,
                'message' => $message,
            ], 404);
        });
        // $exceptions->render(function (\Throwable $exception, Request $request) {
        //     if (! $request->is('api/*')) {
        //         return null;
        //     }

        //     return response()->json([
        //         'success' => false,
        //         'message' => app()->environment('production')
        //             ? 'Server error'
        //             : $exception->getMessage(),
        //     ], 500);
        // });
    })
    ->withProviders([
        App\Providers\BroadcastServiceProvider::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->create();
