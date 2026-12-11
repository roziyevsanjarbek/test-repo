<?php

namespace App\Providers;

use App\Contracts\FuelStation\FuelStationProviderInterface;
use App\Repositories\Admin\AdminRepository;
use App\Repositories\Cargo\CargoAssignmentRepository;
use App\Repositories\Cargo\CargoTripApplicationRepository;
use App\Repositories\Cargo\CargoTripJobRepository;
use App\Repositories\Chat\ChatRepository;
use App\Repositories\Checkpoint\QueueRecordRepository;
use App\Repositories\Contracts\Admin\AdminRepositoryInterface;
use App\Repositories\Contracts\Checkpoint\QueueRecordRepositoryInterface;
use App\Repositories\Contracts\Cargo\CargoAssignmentRepositoryInterface;
use App\Repositories\Contracts\Cargo\CargoTripApplicationRepositoryInterface;
use App\Repositories\Contracts\Cargo\CargoTripJobRepositoryInterface;
use App\Repositories\Contracts\Chat\ChatRepositoryInterface;
use App\Repositories\Contracts\Driver\DriverRepositoryInterface;
use App\Repositories\Contracts\FuelStation\FuelStationRepositoryInterface;
use App\Repositories\Contracts\LogiHub\SavedSearch\SavedSearchRepositoryInterface;
use App\Repositories\Contracts\LogiHub\Transport\TransportOfferRepositoryInterface;
use App\Repositories\Contracts\LogiHub\Transport\TransportOfferRequestRepositoryInterface;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use App\Repositories\Contracts\Service\ServiceRepositoryInterface;
use App\Repositories\Contracts\TruckFlow\RafflePeriodRepositoryInterface;
use App\Repositories\Contracts\TruckFlow\RaffleTicketRepositoryInterface;
use App\Repositories\Contracts\TruckFlow\TripDeclarationHistoryRepositoryInterface;
use App\Repositories\Contracts\TruckFlow\TripDeclarationRepositoryInterface;
use App\Repositories\Driver\DriverRepository;
use App\Repositories\FuelStation\FuelStationRepository;
use App\Repositories\LogiHub\SavedSearch\SavedSearchRepository;
use App\Repositories\LogiHub\Transport\TransportOfferRepository;
use App\Repositories\LogiHub\Transport\TransportOfferRequestRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\Service\ServiceRepository;
use App\Repositories\TruckFlow\RafflePeriodRepository;
use App\Repositories\TruckFlow\RaffleTicketRepository;
use App\Repositories\TruckFlow\TripDeclarationHistoryRepository;
use App\Repositories\TruckFlow\TripDeclarationRepository;
use App\Services\FuelStation\OsmFuelStationProvider;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(
            AdminRepositoryInterface::class,
            AdminRepository::class
        );

        $this->app->bind(
            DriverRepositoryInterface::class,
            DriverRepository::class
        );
        $this->app->bind(ChatRepositoryInterface::class, ChatRepository::class);
        $this->app->bind(TransportOfferRepositoryInterface::class, TransportOfferRepository::class);
        $this->app->bind(TransportOfferRequestRepositoryInterface::class, TransportOfferRequestRepository::class);
        $this->app->bind(ReviewRepositoryInterface::class, ReviewRepository::class);
        $this->app->bind(SavedSearchRepositoryInterface::class, SavedSearchRepository::class);
        $this->app->bind(TripDeclarationRepositoryInterface::class, TripDeclarationRepository::class);
        $this->app->bind(TripDeclarationHistoryRepositoryInterface::class, TripDeclarationHistoryRepository::class);
        $this->app->bind(RaffleTicketRepositoryInterface::class, RaffleTicketRepository::class);
        $this->app->bind(RafflePeriodRepositoryInterface::class, RafflePeriodRepository::class);
        $this->app->bind(QueueRecordRepositoryInterface::class, QueueRecordRepository::class);
        $this->app->bind(CargoAssignmentRepositoryInterface::class, CargoAssignmentRepository::class);
        $this->app->bind(CargoTripJobRepositoryInterface::class, CargoTripJobRepository::class);
        $this->app->bind(CargoTripApplicationRepositoryInterface::class, CargoTripApplicationRepository::class);
        $this->app->bind(FuelStationRepositoryInterface::class, FuelStationRepository::class);
        $this->app->bind(FuelStationProviderInterface::class, OsmFuelStationProvider::class);
        $this->app->bind(ServiceRepositoryInterface::class, ServiceRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
