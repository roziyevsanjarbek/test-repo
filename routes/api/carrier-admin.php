<?php

use App\Domain\Carrier\Admin\CarrierAdmin;
use App\Http\Controllers\Admin\Review\ReviewReportController;
use App\Http\Controllers\Api\Admin\CarrierAccessController;
use App\Http\Controllers\Api\Admin\CarrierController;
use App\Http\Controllers\Api\Admin\CarrierPackageController;
use App\Http\Controllers\Api\Admin\TruckMarket\AdminTruckListingController;
use App\Http\Controllers\Api\Admin\TruckMarket\ListingDocumentRedactionController;
use App\Http\Controllers\Api\Admin\Wallet\WalletController;
use App\Http\Controllers\Api\CarrierAdmin\AdminController;
use App\Http\Controllers\Api\CarrierAdmin\AnnouncementController;
use App\Http\Controllers\Api\CarrierAdmin\AuditLogController;
use App\Http\Controllers\Api\CarrierAdmin\AuthController;
use App\Http\Controllers\Api\CarrierAdmin\DashboardController;
use App\Http\Controllers\Api\CarrierAdmin\DataSourceController;
use App\Http\Controllers\Api\CarrierAdmin\LandingSettingsController;
use App\Http\Controllers\Api\CarrierAdmin\ReferenceController;
use App\Http\Controllers\Api\CarrierAdmin\RoleController;
use App\Http\Controllers\Api\CarrierAdmin\SettingsController;
use App\Http\Controllers\Chat\ChatController;
use Illuminate\Support\Facades\Route;

/*
| IziCarrier's own admin panel (project-split-plan.md §11), /api/carrier-admin.
| Its admins sign in with the `carrier_admin` guard; every permission is of
| that guard (CarrierAdminPermission).
*/
$can = fn (string $permission) => 'permission:'.$permission.','.CarrierAdmin::GUARD;

// What the landing shows from section 10 (contacts, store links) — public.
Route::get('landing/settings', [LandingSettingsController::class, 'show']);

Route::prefix('carrier-admin')->group(function () use ($can) {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:'.CarrierAdmin::GUARD)->group(function () use ($can) {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::patch('me', [AuthController::class, 'update']);

        // 1. Front page — every admin of the panel
        Route::get('dashboard', [DashboardController::class, 'index']);

        // 2–3. Carriers and packages — the same controllers as IziDriver's admin
        // API. Approval, pages and packages change here only standalone;
        // connected, IziDriver's admins manage them and this panel shows them.
        Route::middleware($can('carriers.view'))->group(function () {
            Route::get('carriers', [CarrierController::class, 'index']);
            Route::get('carriers/statistics', [CarrierController::class, 'stats']);
            Route::get('carriers/{carrier}', [CarrierController::class, 'show'])->whereNumber('carrier');
            Route::get('carriers/{carrier}/access', [CarrierAccessController::class, 'show'])->whereNumber('carrier');
            Route::get('carriers/{carrier}/access/logs', [CarrierAccessController::class, 'logs'])->whereNumber('carrier');
            Route::get('carrier-packages', [CarrierPackageController::class, 'index']);
        });
        Route::middleware($can('carriers.manage'))->group(function () {
            Route::patch('carriers/{carrier}', [CarrierController::class, 'update'])->whereNumber('carrier');
            Route::post('carriers/{carrier}', [CarrierController::class, 'update'])->whereNumber('carrier'); // multipart (logo)
            Route::middleware('standalone')->group(function () {
                Route::post('carriers/{carrier}/approve', [CarrierController::class, 'approve'])->whereNumber('carrier');
                Route::post('carriers/{carrier}/reject', [CarrierController::class, 'reject'])->whereNumber('carrier');
                Route::delete('carriers/{carrier}', [CarrierController::class, 'destroy'])->whereNumber('carrier');
                Route::put('carriers/{carrier}/access', [CarrierAccessController::class, 'update'])->whereNumber('carrier');
            });
        });
        Route::middleware([$can('packages.manage'), 'standalone'])->group(function () {
            Route::post('carrier-packages', [CarrierPackageController::class, 'store']);
            Route::patch('carrier-packages/{package}', [CarrierPackageController::class, 'update'])->whereNumber('package');
            Route::delete('carrier-packages/{package}', [CarrierPackageController::class, 'destroy'])->whereNumber('package');
        });

        // 4. Moderation — Truck market listings and complaints about reviews a
        // carrier wrote or received. Both modes: it is the carrier team's job.
        Route::middleware($can('moderation.manage'))->group(function () {
            Route::get('truck-listings', [AdminTruckListingController::class, 'index']);
            Route::get('truck-listings/{id}', [AdminTruckListingController::class, 'show'])->whereNumber('id');
            Route::post('truck-listings/{id}/approve', [AdminTruckListingController::class, 'approve'])->whereNumber('id');
            Route::post('truck-listings/{id}/reject', [AdminTruckListingController::class, 'reject'])->whereNumber('id');
            Route::post('truck-listings/documents/{documentId}/redacted-file', [ListingDocumentRedactionController::class, 'store'])->whereNumber('documentId');

            Route::get('review-reports', [ReviewReportController::class, 'index']);
            Route::get('review-reports/{reportId}', [ReviewReportController::class, 'show'])->whereNumber('reportId');
            Route::post('review-reports/{reportId}/resolve', [ReviewReportController::class, 'resolve'])->whereNumber('reportId');
        });

        // 5. Support chat — standalone only: connected, IziDriver's admins answer
        // carriers (decision 2026-12-04). Unclaimed tickets are every support
        // admin's until one answers; nobody here opens a chat of his own.
        Route::prefix('chat')->middleware([$can('support.answer'), 'standalone', 'throttle:chat'])->controller(ChatController::class)->group(function () {
            Route::get('search', 'globalSearch');
            Route::get('unread-stats', 'unreadStats');
            Route::get('conversations', 'index');
            Route::prefix('conversations/{conversation}')->whereNumber('conversation')->group(function () {
                Route::get('/', 'show');
                Route::post('messages', 'sendMessage');
                Route::post('read', 'markAsRead');
                Route::get('search', 'searchInConversation');
                Route::post('mute', 'mute');
                Route::post('unmute', 'unmute');
                Route::post('pin', 'pin');
                Route::post('unpin', 'unpin');
            });
            Route::put('messages/{message}', 'updateMessage')->whereNumber('message');
            Route::delete('messages/{message}', 'destroyMessage')->whereNumber('message');
        });

        // 6. Messages to carriers
        Route::post('announcements', [AnnouncementController::class, 'store'])->middleware([$can('notifications.send'), 'throttle:20,1']);

        // 7. Carrier wallets — top up and debit by hand (Click comes later)
        Route::middleware($can('wallet.manage'))->group(function () {
            Route::get('wallets/{type}/{id}', [WalletController::class, 'show'])->where('type', 'carrier')->whereNumber('id');
            Route::post('wallets/{type}/{id}/top-up', [WalletController::class, 'topUp'])->where('type', 'carrier')->whereNumber('id');
            Route::post('wallets/{type}/{id}/debit', [WalletController::class, 'debit'])->where('type', 'carrier')->whereNumber('id');
        });

        // 8. References — shared ids with IziDriver: shown in both modes, changed only standalone
        Route::middleware($can('references.manage'))->prefix('references')->group(function () {
            Route::get('transport-types', [ReferenceController::class, 'transportTypes']);
            Route::get('work-formats', [ReferenceController::class, 'workFormats']);
            Route::middleware('standalone')->group(function () {
                Route::post('transport-types', [ReferenceController::class, 'storeTransportType']);
                Route::patch('transport-types/{id}', [ReferenceController::class, 'updateTransportType'])->whereNumber('id');
                Route::delete('transport-types/{id}', [ReferenceController::class, 'destroyTransportType'])->whereNumber('id');
                Route::post('work-formats', [ReferenceController::class, 'storeWorkFormat']);
                Route::patch('work-formats/{id}', [ReferenceController::class, 'updateWorkFormat'])->whereNumber('id');
                Route::delete('work-formats/{id}', [ReferenceController::class, 'destroyWorkFormat'])->whereNumber('id');
            });
        });

        // 9. Data sources — standalone only: connected, IziDriver keeps this data
        Route::middleware([$can('sources.manage'), 'standalone'])->prefix('data-sources')->group(function () {
            Route::get('/', [DataSourceController::class, 'index']);
            Route::get('{source}/runs', [DataSourceController::class, 'history']);
            Route::post('{source}/refresh', [DataSourceController::class, 'refresh'])->middleware('throttle:10,1');
        });

        // 10. Settings — landing contacts, store links, the carriers' privacy policy
        Route::middleware($can('settings.manage'))->prefix('settings')->group(function () {
            Route::get('/', [SettingsController::class, 'show']);
            Route::put('contacts', [SettingsController::class, 'updateContacts']);
            Route::put('store-links', [SettingsController::class, 'updateStoreLinks']);
            Route::put('privacy-policy', [SettingsController::class, 'updatePrivacyPolicy']);
        });

        // 11. Admins and roles
        Route::middleware($can('admins.manage'))->group(function () {
            Route::get('admins', [AdminController::class, 'index']);
            Route::post('admins', [AdminController::class, 'store']);
            Route::get('admins/{admin}', [AdminController::class, 'show'])->whereNumber('admin');
            Route::patch('admins/{admin}', [AdminController::class, 'update'])->whereNumber('admin');
            Route::delete('admins/{admin}', [AdminController::class, 'destroy'])->whereNumber('admin');

            Route::get('permissions', [RoleController::class, 'permissions']);
            Route::get('roles', [RoleController::class, 'index']);
            Route::post('roles', [RoleController::class, 'store']);
            Route::patch('roles/{role}', [RoleController::class, 'update'])->whereNumber('role');
            Route::delete('roles/{role}', [RoleController::class, 'destroy'])->whereNumber('role');
        });

        // 12. Audit log
        Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware($can('audit.view'));
    });
});
