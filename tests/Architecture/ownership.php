<?php

/*
|--------------------------------------------------------------------------
| Who owns what after the split (docs/architecture/project-split-plan.md)
|--------------------------------------------------------------------------
| driver  — IziDriver: driver mobile API, admin panel, services, reference data
| carrier — IziCarrier: carriers, fleet, hiring, trips, transport offers, truck market
| shared  — generic code both projects keep a copy of (lookups, storage, helpers)
| mixed   — touches both sides today and is split later (chat, reviews,
|           notifications, wallet — phases 4 and 7)
|
| Files: the first matching pattern wins, so specific patterns come first.
| Patterns are fnmatch() globs against the path from the project root; `*`
| also crosses directories. Routes belong to the owner of their controller.
|
| BoundaryTest keeps carrier code from using driver code directly (and back),
| apart from the known cases in boundary-baseline.php, which only shrinks.
*/

return [
    'files' => [
        // ----- exceptions inside otherwise-owned directories -----
        // Reference data — border queues, fuel stations, truck parkings: IziDriver
        // keeps and serves it; standalone IziCarrier syncs and reads its own copy
        // (project-split-plan.md §12, phase 7a step 4). Connected, IziCarrier reads
        // IziDriver's through the App\Contracts\Reference interfaces.
        'app/Domain/Carrier/Actions/GetCheckpointStatisticsAction.php' => 'shared',
        'app/Domain/Carrier/Actions/FuelStationsAction.php' => 'shared',
        'app/Domain/Parking/*' => 'shared',
        'app/Models/Checkpoint.php' => 'shared',
        'app/Models/QueueRecord.php' => 'shared',
        'app/Models/FuelStation.php' => 'shared',
        'app/Models/FuelStationFuelType.php' => 'shared',
        'app/Enums/QueueRecordStatus.php' => 'shared',
        'app/Enums/FuelGroup.php' => 'shared',
        'app/Console/Commands/SyncFuelStations.php' => 'shared',
        'app/Console/Commands/SyncTransParkParkings.php' => 'shared',
        'app/Contracts/FuelStation/*' => 'shared',
        'app/Services/FuelStation/*' => 'shared',
        'app/Repositories/FuelStation/*' => 'shared',
        'app/Repositories/Contracts/FuelStation/*' => 'shared',
        'app/Repositories/Checkpoint/*' => 'shared',
        'app/Repositories/Contracts/Checkpoint/*' => 'shared',
        'app/Http/Controllers/Checkpoint/QueueRecordController.php' => 'shared', // the scraper posts queues to whoever keeps them
        'app/Http/Requests/Checkpoint/StoreQueueRecordsRequest.php' => 'shared',
        'app/Http/Middleware/VerifyCheckpointScraperToken.php' => 'shared',
        'app/Infrastructure/Reference/*' => 'shared',
        'app/Domain/Job/Models/DriverResume.php' => 'driver', // the resume is part of the driver profile
        // Lookup data both keep, but their relations reach vacancies, resumes and vehicles.
        'app/Domain/Job/Models/TransportType.php' => 'mixed',
        'app/Domain/Job/Models/WorkFormat.php' => 'mixed',
        'app/Domain/Attachments/*' => 'mixed', // morphs onto drivers and carriers alike
        'app/Providers/*' => 'mixed', // wiring: each project keeps its own trimmed copy
        'app/Services/Shared/BroadcastService.php' => 'mixed',
        'app/Repositories/Contracts/ReviewRepositoryInterface.php' => 'mixed',
        // The carrier's fleet and its service log, though they sit under Domain/Driver.
        'app/Domain/Driver/Enums/OilFilter.php' => 'carrier',
        'app/Domain/Driver/Enums/Service*' => 'carrier',
        'app/Domain/Driver/Enums/Tire*' => 'carrier',
        'app/Domain/Driver/Enums/Vehicle*' => 'carrier',
        'app/Domain/Driver/Support/VehicleService*' => 'carrier',
        'app/Domain/Driver/Actions/VehicleServiceRecordAction.php' => 'carrier',
        'app/Domain/Job/Enums/LicenseCategory.php' => 'shared', // vacancies ask for it, resumes state it
        'app/Http/Controllers/Api/Driver/Job/ResumeController.php' => 'driver',
        'app/Http/Controllers/Api/Common/*' => 'mixed', // lists the mixed lookup models
        'app/Http/Resources/Concerns/HasRatingSummary.php' => 'mixed', // reads reviews
        'app/Services/Load/*' => 'shared', // both call the Zanjeer CRM
        'app/Http/Controllers/Api/Driver/EmployerController.php' => 'carrier', // served to drivers through the gateway
        'app/Http/Controllers/Api/Driver/VacancyApplicationController.php' => 'carrier',
        'app/Http/Controllers/Api/Driver/VehicleController.php' => 'carrier', // the carrier's fleet, despite the folder
        'app/Http/Controllers/Api/Driver/DriverController.php' => 'carrier', // carrier/drivers/{id}, despite the folder
        'app/Http/Controllers/Api/Admin/Carrier*' => 'carrier', // admin API of IziCarrier
        'app/Http/Controllers/Api/Admin/TruckMarket/*' => 'carrier',
        'app/Http/Requests/Driver/StoreDriverVehicleRequest.php' => 'carrier',
        'app/Http/Requests/Driver/StoreVehicleRequest.php' => 'carrier',
        'app/Http/Requests/Driver/UpdateVehicleRequest.php' => 'carrier',
        'app/Http/Resources/Driver/VehicleResource.php' => 'carrier',
        'app/Http/Resources/Driver/DriverResumeResource.php' => 'driver',
        'app/Http/Middleware/EnsureCarrierFeature.php' => 'carrier',
        'app/Http/Middleware/EnsureStandalone.php' => 'carrier',
        'app/Http/Middleware/AuthenticateGatewayDriver.php' => 'carrier', // X-Driver-Id → DriverProfile
        'app/Http/Middleware/AuthenticateGatewayAdmin.php' => 'carrier', // X-Admin-Id → AdminProfile
        'app/Http/Middleware/VerifyInternalSignature.php' => 'shared', // both projects guard /internal with it
        'app/Console/Commands/ExpireTransportOffersCommand.php' => 'carrier',
        'app/Console/Commands/RemindVehicleServiceCommand.php' => 'carrier',
        'app/Console/Commands/SyncDriverProfilesCommand.php' => 'carrier',
        'app/Enums/TransportOfferRequestStatus.php' => 'carrier',
        'app/Enums/FuelGroup.php' => 'shared', // a reference value both sides filter by
        'app/Domain/Parking/Enums/ParkingService.php' => 'shared', // the same, for truck parkings
        'app/Jobs/NotifyChatParticipantsJob.php' => 'mixed',
        'app/Jobs/*' => 'carrier', // saved searches and transport offers
        'app/Observers/TransportOfferObserver.php' => 'carrier',
        'app/Observers/ReviewObserver.php' => 'mixed',
        'app/Actions/CreateReviewAction.php' => 'mixed',

        // ----- IziCarrier -----
        'app/Domain/Carrier/*' => 'carrier',
        'app/Domain/Cargo/*' => 'carrier',
        'app/Domain/Employee/*' => 'carrier',
        'app/Domain/Job/*' => 'carrier',
        'app/Domain/TruckMarket/*' => 'carrier',
        'app/Domain/Driver/Models/Vehicle*' => 'carrier',
        'app/Http/Controllers/Api/Carrier/*' => 'carrier',
        'app/Http/Controllers/Api/Driver/Cargo/*' => 'carrier',
        'app/Http/Controllers/Api/Driver/Job/*' => 'carrier',
        'app/Http/Controllers/Api/TruckMarket/*' => 'carrier',
        'app/Http/Controllers/LogiHub/*' => 'carrier',
        'app/Actions/LogiHub/*' => 'carrier',
        'app/Application/DTO/*' => 'carrier',
        'app/Models/TransportOffer*' => 'carrier',
        'app/Models/SavedSearch.php' => 'carrier',
        'app/Http/Resources/Cargo/*' => 'carrier',
        'app/Http/Resources/Carrier/*' => 'carrier',
        'app/Http/Resources/Employee/*' => 'carrier',
        'app/Http/Resources/Job/*' => 'carrier',
        'app/Http/Resources/LogiHub/*' => 'carrier',
        'app/Http/Resources/TruckMarket/*' => 'carrier',
        'app/Http/Requests/Api/Carrier/*' => 'carrier',
        'app/Http/Requests/Api/Driver/Cargo/*' => 'carrier',
        'app/Http/Requests/Carrier/*' => 'carrier',
        'app/Http/Requests/Driver/Carrier/*' => 'carrier',
        'app/Http/Requests/Employee/*' => 'carrier',
        'app/Http/Requests/Job/*' => 'carrier',
        'app/Http/Requests/LogiHub/*' => 'carrier',
        'app/Http/Requests/TruckMarket/*' => 'carrier',
        'app/Http/Requests/Admin/Carrier/*' => 'carrier',
        'app/Http/Requests/Admin/CarrierPackage/*' => 'carrier',
        'app/Repositories/Cargo/*' => 'carrier',
        'app/Repositories/Contracts/Cargo/*' => 'carrier',
        'app/Repositories/LogiHub/*' => 'carrier',
        'app/Repositories/Contracts/LogiHub/*' => 'carrier',
        'app/Services/LogiHub/*' => 'carrier',
        'app/View/Components/cargo/*' => 'carrier',

        // ----- mixed: split in later phases -----
        'app/Models/Conversation*' => 'mixed',
        'app/Support/Chat/*' => 'mixed', // chat ownership rules, both projects keep a copy
        'app/Http/Middleware/ScopeChatToOwner.php' => 'mixed', // IziCarrier serves only its own chats
        'app/Models/Message*' => 'mixed',
        'app/Http/Controllers/Chat/*' => 'mixed',
        'app/Services/Chat/*' => 'mixed',
        'app/Repositories/Chat/*' => 'mixed',
        'app/Repositories/Contracts/Chat/*' => 'mixed',
        'app/Http/Resources/Chat/*' => 'mixed',
        'app/Events/ChatMessageReceived.php' => 'mixed',
        'app/Events/Message*' => 'mixed',
        'app/Events/SupportMessageSent.php' => 'mixed',
        'app/Events/UnreadCountUpdated.php' => 'mixed',
        'app/Contracts/ChatNotifiable.php' => 'mixed',
        'app/Models/Review.php' => 'mixed',
        'app/Domain/Review/*' => 'mixed',
        'app/Http/Controllers/ReviewController.php' => 'mixed',
        'app/Http/Controllers/Api/Review/*' => 'mixed',
        'app/Http/Controllers/Admin/Review/*' => 'mixed',
        'app/Repositories/ReviewRepository.php' => 'mixed',
        'app/Http/Resources/Review*' => 'mixed',
        'app/Http/Requests/Review/*' => 'mixed',
        'app/Http/Requests/Api/Review/*' => 'mixed',
        'app/Models/Notification.php' => 'mixed',
        'app/Domain/Notification/*' => 'mixed',
        'app/Http/Controllers/Api/Shared/NotificationController.php' => 'mixed',
        'app/Services/Shared/RecipientNotificationService.php' => 'mixed',
        'app/Events/Recipient*' => 'mixed',
        'app/Domain/Wallet/*' => 'mixed',
        'app/Http/Controllers/Api/Shared/WalletController.php' => 'mixed',
        'app/Http/Controllers/Api/Admin/Wallet/*' => 'mixed',
        'app/Http/Controllers/Api/Shared/DashboardStatsController.php' => 'mixed', // public stats of both marketplaces

        // ----- shared: both projects keep a copy -----
        'app/Http/Controllers/Controller.php' => 'shared',
        'app/Http/Controllers/LookupController.php' => 'shared',
        'app/Http/Controllers/Api/Shared/PrivacyPolicyController.php' => 'mixed', // carriers follow IziCarrier's own policy
        'app/Models/City.php' => 'shared',
        'app/Models/Country.php' => 'shared',
        'app/Models/Region.php' => 'shared',
        'app/Models/State.php' => 'shared',
        'app/Models/Subregion.php' => 'shared',
        'app/Models/Currency.php' => 'shared',
        'app/Models/TransportType.php' => 'shared',
        'app/Http/Resources/Attachment/*' => 'shared',
        'app/Http/Resources/Common/*' => 'shared',
        'app/Repositories/Load/*' => 'shared', // both call the Zanjeer CRM
        'app/Support/*' => 'shared',
        'app/Helpers/*' => 'shared',
        'app/Exceptions/*' => 'shared',
        'app/Infrastructure/Storage/*' => 'shared',
        'app/Services/Shared/DistanceCalculator.php' => 'shared',
        'app/Services/Shared/FileStorageService.php' => 'shared',
        'app/Services/Shared/FileUploadService.php' => 'shared',
        'app/Http/Middleware/BroadcastAuth.php' => 'shared',
        'app/Contracts/HasDisplayName.php' => 'shared',
        'app/Rules/*' => 'shared',
        'app/Swagger/*' => 'shared',
        'app/Console/Kernel.php' => 'shared',
        'app/Contracts/Drivers/*' => 'shared', // the boundary itself: DriverDirectory and friends
        'app/Contracts/Reference/*' => 'shared', // border queues and fuel stations (D10)
        'app/Contracts/Events/*' => 'shared', // integration events both projects send
        'app/Contracts/Admins/*' => 'shared', // IziDriver's support admins, asked by IziCarrier
        'app/Infrastructure/Events/*' => 'shared',
        'app/Http/Controllers/Internal/CarrierApi/*' => 'driver', // IziDriver's /internal/v1 for IziCarrier (D1–D11)
        'app/Infrastructure/IziDriver/*' => 'carrier', // IziCarrier's HTTP clients of that API
        'app/Infrastructure/Standalone/*' => 'carrier', // DRIVER_PROVIDER=none: no IziDriver at all
        'app/Http/Controllers/Api/CarrierAdmin/*' => 'carrier', // IziCarrier's own admin panel
        'app/Http/Resources/CarrierAdmin/*' => 'carrier',
        'app/Console/Commands/CreateCarrierAdminCommand.php' => 'carrier',
        'app/Console/Commands/RefreshDataSourceCommand.php' => 'carrier',
        'app/Http/Controllers/Internal/*' => 'shared', // /internal/v1/events receiver

        // ----- IziDriver: everything else -----
        'app/*' => 'driver',
    ],

    /*
    | Tables. Carrier tables keep plain `driver_id` numbers after the split;
    | the foreign keys to `drivers` go away (see BoundaryTest::foreign keys).
    */
    'tables' => [
        'driver' => [
            'admins', 'drivers', 'driver_files', 'driver_locations', 'driver_pins', 'pin_resets', 'sms_verifications',
            'refresh_tokens', 'driver_resumes', 'driver_resume_transport_type', 'driver_resume_work_format',
            'services', 'service_documents', 'service_files', 'service_histories', 'service_prices', 'service_pricings',
            'service_status_histories', 'service_uploads', 'queues', 'russia_queues', 'kazepi_requests',
            'uzepis', 'insurances', 'guarantees', 'bakat_kazavtajuli_services', 'distance_payments', 'click_transactions',
            'trip_declarations', 'trip_declaration_histories', 'raffle_periods', 'raffle_tickets',
            'operator_telegrams', 'telegram_sessions',
            'upload_files', 'order_trackings', 'users',
        ],
        'carrier' => [
            'carriers', 'driver_profiles', 'carrier_contacts', 'carrier_locations', 'carrier_packages', 'carrier_access_logs', 'employees',
            'carrier_admins', 'carrier_admin_audit_logs', 'carrier_settings', 'data_source_runs',
            'vehicles', 'vehicle_rentals', 'vehicle_service_records', 'vehicle_service_items', 'vacancies',
            'vacancy_state', 'vacancy_transport_type', 'vacancy_work_format', 'vacancy_views', 'vacancy_favorites',
            'vacancy_applications', 'vacancy_application_documents', 'vacancy_application_events', 'cargo_trip_jobs',
            'cargo_trip_applications', 'cargo_assignments', 'cargo_status_logs', 'locations', 'transport_offers',
            'transport_offer_requests', 'saved_searches', 'truck_listings', 'truck_listing_media',
            'truck_listing_documents', 'truck_listing_defects', 'truck_listing_trust_score_logs', 'truck_accident_histories',
            'truck_axle_details', 'truck_brake_systems', 'truck_cabin_features', 'truck_electronics_diagnostics',
            'truck_engine_details', 'truck_fuel_systems', 'truck_maintenance_records', 'truck_suspension_components',
            'truck_tires', 'truck_transmission_details',
        ],
        'mixed' => [
            'conversations', 'conversation_participants', 'messages', 'message_reads', 'reviews', 'review_reports',
            'notifications', 'notification_preferences', 'wallets', 'wallet_transactions',
        ],
        'shared' => [
            'countries', 'regions', 'subregions', 'states', 'cities', 'currencies', 'transport_types', 'work_formats',
            'attachments', 'personal_access_tokens', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
            'sessions', 'password_reset_tokens',
            // Reference data: IziDriver's, and standalone IziCarrier's own copy (see the files above).
            'checkpoints', 'queue_records', 'fuel_stations', 'fuel_station_fuel_types', 'truck_parkings',
        ],
    ],
];
