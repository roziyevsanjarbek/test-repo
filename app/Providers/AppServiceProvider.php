<?php

namespace App\Providers;

use App\Domain\Carrier\Access\AdminProfile;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Models\Driver;
use App\Models\Review;
use App\Models\TransportOffer;
use App\Models\TripDeclaration;
use App\Observers\DriverObserver;
use App\Observers\ReviewObserver;
use App\Observers\TransportOfferObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Domain\Click\Support\ClickSignature::class, function () {
            return new \App\Domain\Click\Support\ClickSignature(config('services.click.secret_key'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap(self::presentClasses([
            'driver' => \App\Models\Driver::class,
            'admin' => \App\Models\Admin::class,
            'carrier' => \App\Domain\Carrier\Models\Carrier::class,
            'carrier_admin' => \App\Domain\Carrier\Admin\CarrierAdmin::class,
            'conversation' => \App\Models\Conversation::class,

            'transport_offer' => \App\Models\TransportOffer::class,
            'transport_offer_request' => \App\Models\TransportOfferRequest::class,
            // TransportType::photo() — loaded with every driver resume
            'transport_type' => \App\Domain\Job\Models\TransportType::class,
            'trip_declaration' => TripDeclaration::class,

            'cargo_assignment' => \App\Domain\Cargo\Models\CargoAssignment::class,
            'cargo_trip_job' => \App\Domain\Cargo\Models\CargoTripJob::class,
            'vacancy' => \App\Domain\Job\Models\Vacancy::class,
            'employee' => \App\Domain\Employee\Models\Employee::class,
            'truck_listing_media' => \App\Domain\TruckMarket\Models\ListingMedia::class,
            'truck_listing_document' => \App\Domain\TruckMarket\Models\ListingDocument::class,
            'service' => \App\Domain\Service\Models\Service::class,
            'click_transaction' => \App\Domain\Click\Models\ClickTransaction::class,
            'vehicle_service_record' => \App\Domain\Driver\Models\VehicleServiceRecord::class,
        ]));

        // After the split each project has only its own models (tools/split).
        foreach ([Review::class => ReviewObserver::class, Driver::class => DriverObserver::class, TransportOffer::class => TransportOfferObserver::class] as $model => $observer) {
            if (class_exists($model) && class_exists($observer)) {
                $model::observe($observer);
            }
        }

        // Chat spam'dan himoya: har bir foydalanuvchi (driver/admin/carrier) uchun
        // guard+id bo'yicha, aks holda IP bo'yicha cheklanadi.
        RateLimiter::for('chat', function (Request $request) {
            foreach (['driver', 'admin', 'carrier'] as $guard) {
                if ($request->user($guard)) {
                    return Limit::perMinute(60)->by($guard.':'.$request->user($guard)->id);
                }
            }

            return Limit::perMinute(60)->by($request->ip());
        });
    }

    /**
     * The morph map without the other project's models. In IziCarrier a
     * driver or an admin is its DriverProfile / AdminProfile under the same
     * alias. The monolith has every class, so nothing changes there.
     *
     * @param  array<string, class-string>  $map
     * @return array<string, class-string>
     */
    private static function presentClasses(array $map): array
    {
        $standIns = ['driver' => DriverProfile::class, 'admin' => AdminProfile::class];

        foreach ($map as $alias => $class) {
            if (! class_exists($class)) {
                if (isset($standIns[$alias]) && class_exists($standIns[$alias])) {
                    $map[$alias] = $standIns[$alias];
                } else {
                    unset($map[$alias]);
                }
            }
        }

        return $map;
    }
}
