<?php

use App\Http\Controllers\Api\Admin\CarrierAccessController;
use App\Http\Controllers\Api\Admin\CarrierController;
use App\Http\Controllers\Api\Admin\CarrierPackageController;
use App\Http\Controllers\Api\Admin\Wallet\WalletController;
use App\Http\Controllers\Api\Carrier\CarrierAuthController;
use App\Http\Controllers\Api\Carrier\CarrierProfileController;
use App\Http\Controllers\Api\Carrier\CarrierVacancyApplicationController;
use App\Http\Controllers\Api\Carrier\CheckpointController;
use App\Http\Controllers\Api\Carrier\DashboardController;
use App\Http\Controllers\Api\Carrier\DriverHistoryController;
use App\Http\Controllers\Api\Carrier\EmployeeController;
use App\Http\Controllers\Api\Carrier\FuelStationController;
use App\Http\Controllers\Api\Carrier\TruckParkingController;
use App\Http\Controllers\Api\Carrier\VacancyController;
use App\Http\Controllers\Api\Carrier\VehicleRentalController;
use App\Http\Controllers\Api\Carrier\VehicleServiceController;
use App\Http\Controllers\Api\CarrierAdmin\AnnouncementController;
use App\Http\Controllers\Api\CarrierAdmin\SettingsController;
use App\Http\Controllers\Api\Common\TransportTypeController;
use App\Http\Controllers\Api\Common\WorkFormatController;
use App\Http\Controllers\Api\Driver\DriverAvatarController;
use App\Http\Controllers\Api\Driver\DriverController;
use App\Http\Controllers\Api\Driver\EmployerController;
use App\Http\Controllers\Api\Driver\Job\DriverVacancyController;
use App\Http\Controllers\Api\Driver\Job\ResumeController;
use App\Http\Controllers\Api\Driver\Job\VacancyFavoriteController;
use App\Http\Controllers\Api\Driver\VacancyApplicationController;
use App\Http\Controllers\Api\Driver\VehicleController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/login', [CarrierAuthController::class, 'login']);
    Route::post('/register', [CarrierAuthController::class, 'register']);

    Route::middleware('auth:carrier')->group(function () {
        Route::get('/me', [CarrierAuthController::class, 'me']);
        Route::post('/carrier-logout', [CarrierAuthController::class, 'logout']);
    });
});

Route::prefix('carrier')
    ->middleware('auth:carrier')
    ->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('carrier.dashboard');
        Route::middleware('feature:checkpoints')->group(function () {
            Route::get('checkpoints', [CheckpointController::class, 'index'])->name('carrier.checkpoints.index');
            Route::get('checkpoints/{checkpoint}', [CheckpointController::class, 'show'])->whereNumber('checkpoint')->name('carrier.checkpoints.show');
        });
        Route::middleware('feature:fuel_stations')->group(function () {
            Route::get('fuel-stations/summary', [FuelStationController::class, 'summary'])->name('carrier.fuel-stations.summary');
            Route::get('fuel-stations/map', [FuelStationController::class, 'map'])->name('carrier.fuel-stations.map');
            Route::get('fuel-stations', [FuelStationController::class, 'index'])->name('carrier.fuel-stations.index');
            Route::get('fuel-stations/{fuelStation}', [FuelStationController::class, 'show'])->whereNumber('fuelStation')->name('carrier.fuel-stations.show');
        });
        Route::middleware('feature:parkings')->group(function () {
            Route::get('parkings/summary', [TruckParkingController::class, 'summary'])->name('carrier.parkings.summary');
            Route::get('parkings/map', [TruckParkingController::class, 'map'])->name('carrier.parkings.map');
            Route::get('parkings', [TruckParkingController::class, 'index'])->name('carrier.parkings.index');
            Route::get('parkings/{truckParking}', [TruckParkingController::class, 'show'])->whereNumber('truckParking')->name('carrier.parkings.show');
        });

        Route::controller(VacancyController::class)
            ->prefix('vacancies')
            ->group(function () {
                // The applications page filters by vacancy and reads its pipeline.
                Route::middleware('feature:vacancies,applications')->group(function () {
                    Route::get('/', 'index');
                    Route::get('/{vacancy}', 'show')->name('vacancies.show');
                });
                Route::middleware('feature:vacancies')->group(function () {
                    Route::post('/', 'store');
                    Route::patch('/{vacancy}', 'update');
                    Route::put('/{vacancy}', 'update');
                    Route::delete('/{vacancy}', 'destroy');
                    Route::post('/{vacancy}/publish', 'publish');
                    Route::post('/{vacancy}/archive', 'archive');
                });
            });

        Route::controller(DriverController::class)
            ->prefix('drivers')
            ->group(function () {
                Route::get('/{driverId}/', 'show');
            });
        Route::controller(DriverHistoryController::class)
            ->prefix('drivers')
            ->group(function () {
                Route::get('history/{driverId}/', 'index');
            });

        Route::controller(CarrierProfileController::class)
            ->prefix('profile')
            ->group(function () {
                Route::get('/', 'show');
                Route::patch('/', 'update');
                // multipart (logo) can't ride on PATCH in PHP — POST works too.
                Route::post('/', 'update');
                Route::post('/locations', 'storeLocation');
                Route::patch('/locations/{location}', 'updateLocation');
                Route::delete('/locations/{location}', 'destroyLocation');
                Route::post('/locations/{location}/contacts', 'storeContact');
                Route::patch('/contacts/{contact}', 'updateContact');
                Route::delete('/contacts/{contact}', 'destroyContact');
            });
        Route::prefix('applications')
            ->controller(CarrierVacancyApplicationController::class)
            ->middleware('feature:applications')
            ->group(function () {
                Route::get('/', 'index');
                Route::get('/board', 'board');
                Route::get('/{vacancyApplication}', 'show');
                Route::get('/{vacancyApplication}/events', 'events');
                Route::patch('/{vacancyApplication}/change-status', 'changeStatus');

                // hiring pipeline
                Route::patch('/{vacancyApplication}/move', 'move');
                Route::post('/{vacancyApplication}/interview', 'interview');
                Route::post('/{vacancyApplication}/documents', 'requestDocuments');
                Route::patch('/{vacancyApplication}/documents/{document}', 'reviewDocument');
                Route::post('/{vacancyApplication}/offer', 'offer');
                Route::post('/{vacancyApplication}/reject', 'reject');
            });
        Route::prefix('employees')
            ->controller(EmployeeController::class)
            ->group(function () {
                Route::middleware('feature:employees')->group(function () {
                    Route::get('/', 'index');
                    Route::post('/with-driver', 'storeWithDriver');
                    Route::get('/{employee}', 'show');
                    Route::patch('/{employee}', 'update');
                    Route::put('/{employee}', 'update');
                    Route::delete('/{employee}', 'destroy');
                });

                // Hiring an applicant from the applications page.
                Route::post('/', 'store')->middleware('feature:employees,applications');
                // Driver pickers: assigning a trip, handing over a vehicle.
                Route::get('/active', 'activeEmployees')->middleware('feature:employees,assignments,vehicles');
                // Reviewing an employee from the reviews page.
                Route::post('/{employee}/review', 'review')->middleware('feature:employees,reviews');
            });
        Route::prefix('vehicles')
            ->controller(VehicleController::class)
            ->group(function () {
                // Vehicle pickers: trip jobs, assignments, handing a vehicle to an employee.
                Route::get('/', 'index')->middleware('feature:vehicles,trip_jobs,assignments,employees');
            });
        Route::prefix('vehicles')
            ->controller(VehicleController::class)
            ->middleware('feature:vehicles')
            ->group(function () {
                Route::post('/', 'store');
                Route::get('/{vehicle}', 'show');
                Route::patch('/{vehicle}', 'update');
                Route::delete('/{vehicle}', 'destroy');
            });
        Route::controller(VehicleServiceController::class)->middleware('feature:vehicles')->group(function () {
            Route::get('vehicles/{vehicle}/service-records', 'index')->whereNumber('vehicle');
            Route::post('vehicles/{vehicle}/service-records', 'store')->whereNumber('vehicle');
            Route::get('vehicles/{vehicle}/service-summary', 'summary')->whereNumber('vehicle');
            Route::get('service-records', 'fleet');
            Route::get('service-records/attention', 'attention');
            Route::get('service-records/{record}', 'show')->whereNumber('record');
            Route::patch('service-records/{record}', 'update')->whereNumber('record');
            Route::delete('service-records/{record}', 'destroy')->whereNumber('record');
            Route::post('service-records/{record}/files', 'addFiles')->whereNumber('record');
            Route::delete('service-records/{record}/files/{file}', 'deleteFile')->whereNumber(['record', 'file']);
        });
        Route::prefix('vehicle-rentals')
            ->controller(VehicleRentalController::class)
            // Who drives which vehicle: shown on both the vehicles and the employees page.
            ->middleware('feature:vehicles,employees')
            ->group(function () {
                Route::get('/', 'index');
                Route::post('/', 'store');
                Route::get('/{vehicleRental}', 'show');
                Route::post('/{vehicleRental}/', 'update');
            });
    });

Route::prefix('admin')
    ->middleware(['auth:admin'])
    ->group(function () {
        Route::prefix('carriers')
            ->controller(CarrierController::class)
            ->group(function () {
                Route::get('/', 'index')->middleware('permission:carrier.view');
                Route::get('/statistics', 'stats')->middleware('permission:carrier.view');
                Route::get('/{carrier}', 'show')->middleware('permission:carrier.view');
                Route::get('/{carrier}/employees', 'employees')->middleware('permission:carrier.view');
                Route::get('/{carrier}/vehicles', 'vehicles')->middleware('permission:carrier.view');
                Route::get('/{carrier}/history', 'history')->middleware('permission:carrier.view');
                Route::post('/{carrier}/approve', 'approve')->middleware('permission:carrier.verify');
                Route::post('/{carrier}/reject', 'reject')->middleware('permission:carrier.verify');
                Route::patch('/{carrier}', 'update')->middleware('permission:carrier.update');
                Route::delete('/{carrier}', 'destroy')->middleware('permission:carrier.delete');
            });

        // Which panel pages a carrier sees: its package plus its own exceptions.
        Route::prefix('carriers/{carrier}/access')
            ->controller(CarrierAccessController::class)
            ->group(function () {
                Route::get('/', 'show')->middleware('permission:carrier.view');
                Route::put('/', 'update')->middleware('permission:carrier.update');
                Route::get('/logs', 'logs')->middleware('permission:carrier.view');
            });

        Route::prefix('carrier-packages')
            ->controller(CarrierPackageController::class)
            ->group(function () {
                Route::get('/', 'index')->middleware('permission:carrier.view');
                Route::post('/', 'store')->middleware('permission:carrier-package.update');
                Route::patch('/{package}', 'update')->middleware('permission:carrier-package.update');
                Route::delete('/{package}', 'destroy')->middleware('permission:carrier-package.update');
            });

        // A carrier's wallet, messages to carriers and IziCarrier's landing
        // settings: the controllers of IziCarrier's own panel (sections 6, 7,
        // 10). Connected, the admin gateway takes these calls to IziCarrier.
        Route::prefix('wallets/{type}/{id}')
            ->controller(WalletController::class)
            ->where(['type' => 'carrier', 'id' => '[0-9]+'])
            ->group(function () {
                Route::get('/', 'show')->middleware('permission:carrier.view');
                Route::post('/top-up', 'topUp')->middleware('permission:carrier.update');
                Route::post('/debit', 'debit')->middleware('permission:carrier.update');
            });
        Route::post('carrier-announcements', [AnnouncementController::class, 'store'])->middleware(['permission:carrier.update', 'throttle:20,1']);
        Route::prefix('carrier-settings')
            ->controller(SettingsController::class)
            ->group(function () {
                Route::get('/', 'show')->middleware('permission:carrier.view');
                Route::put('/contacts', 'updateContacts')->middleware('permission:carrier.update');
                Route::put('/store-links', 'updateStoreLinks')->middleware('permission:carrier.update');
                Route::put('/privacy-policy', 'updatePrivacyPolicy')->middleware('permission:carrier.update');
            });

    });

Route::prefix('driver')
    ->middleware('auth:driver')
    ->group(function () {
        Route::controller(DriverVacancyController::class)
            ->prefix('vacancies')
            ->group(function () {
                Route::get('/', 'index');
                Route::get('/{vacancy}', 'show');
            });
        Route::controller(ResumeController::class)
            ->prefix('resume')
            ->group(function () {
                Route::get('/me', 'me');
                Route::post('/', 'storeOrUpdate');
                Route::patch('/', 'storeOrUpdate');
            });
        Route::prefix('applications')->controller(VacancyApplicationController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('/{vacancy}/apply', 'store');
            Route::get('{vacancyApplication}', 'show');
            Route::put('{vacancyApplication}', 'update');
            Route::delete('{vacancyApplication}', 'destroy');

            // hiring pipeline
            Route::post('{vacancyApplication}/withdraw', 'withdraw');
            Route::post('{vacancyApplication}/documents/{document}', 'uploadDocument');
            Route::post('{vacancyApplication}/offer/accept', 'acceptOffer');
            Route::post('{vacancyApplication}/offer/decline', 'declineOffer');
        });
        Route::controller(DriverAvatarController::class)
            ->prefix('avatar')
            ->group(function () {
                Route::get('/', 'getAvatar');
                Route::post('/', 'updateAvatar');
            });

        Route::controller(VacancyFavoriteController::class)
            ->prefix('favorites/vacancies')
            ->group(function () {
                Route::post('/{vacancyId}', 'add');
                Route::delete('/{vacancyId}', 'remove');
            });

        Route::controller(EmployerController::class)
            ->prefix('employers')
            ->group(function () {
                Route::post('/{employee}/review', 'review');
            });

    });

Route::get('/work-formats', [WorkFormatController::class, 'index']);
Route::get('/transport-types', [TransportTypeController::class, 'index']);
