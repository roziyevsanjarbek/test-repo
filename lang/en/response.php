<?php

return [

    'natification' => [
        //cargo
        'driver' => 'The driver',
        'cargo_trip_assigned_title' => 'New trip',
        'cargo_trip_assigned_message' => 'Your carrier assigned you to the trip for cargo :cargo.',
        'cargo_trip_unassigned_title' => 'Removed from trip',
        'cargo_trip_unassigned_message' => 'Your carrier assigned another driver to the trip for cargo :cargo.',
        'cargo_status_updated_title' => 'Trip status',
        'cargo_status_updated_message' => 'Cargo :cargo: :status.',
        'cargo_trip_application_received_title' => 'New application',
        'cargo_trip_application_received_message' => ':driver applied for the trip :cargo.',
        'cargo_trip_application_withdrawn_title' => 'Application withdrawn',
        'cargo_trip_application_withdrawn_message' => ':driver withdrew their application for the trip :cargo.',
        'vehicle_service_soon_title' => 'Service due soon',
        'vehicle_service_soon_message' => ':plate — :job: :left.',
        'vehicle_service_overdue_title' => 'Service overdue',
        'vehicle_service_overdue_message' => ':plate — :job: :left.',
        'vehicle_service_km_left' => ':n km left',
        'vehicle_service_km_over' => ':n km overdue',
        'vehicle_service_days_left' => ':n days left',
        'vehicle_service_days_over' => ':n days overdue',
        'vehicle_service_job' => [
            'oil_change' => 'oil change',
            'tire_change' => 'tire change',
            'inspection' => 'inspection',
        ],
        'cargo_trip_application_accepted_title' => 'Application accepted',
        'cargo_trip_application_accepted_message' => 'Your application for the trip :cargo was accepted.',
        'cargo_trip_application_rejected_title' => 'Application rejected',
        'cargo_trip_application_rejected_message' => 'Your application for the trip :cargo was rejected.',
        'cargo_trip_application_lost_title' => 'Another driver chosen',
        'cargo_trip_application_lost_message' => 'Another driver was chosen for the trip :cargo.',
        'cargo_trip_job_cancelled_title' => 'Trip posting cancelled',
        'cargo_trip_job_cancelled_message' => 'The carrier cancelled the trip posting :cargo.',
        //admin
        'admin_service_submitted_title' => 'New service request',
        'admin_service_submitted_message' => ':driver submitted a «:service» request.',
        'admin_service_paid_title' => 'Service paid',
        'admin_service_paid_message' => ':driver paid for «:service» via :method.',
        'admin_driver_verification_submitted_title' => 'Verification request',
        'admin_driver_verification_submitted_message' => ':driver submitted their documents for review.',
        'admin_trip_declaration_submitted_title' => 'New trip declaration',
        'admin_trip_declaration_submitted_message' => ':driver submitted a trip declaration for vehicle :plate.',
        'admin_trip_declaration_resubmitted_title' => 'Declaration resubmitted',
        'admin_trip_declaration_resubmitted_message' => ':driver resubmitted a corrected trip declaration for vehicle :plate.',
        'payment_method' => [
            'click' => 'Click',
            'wallet' => 'wallet',
        ],
        //transport offer
        'transport_offer_request_created_title' => 'New request',
        'transport_offer_request_created_message' => 'Your listing on the :route route received a new request.',
        'transport_offer_request_accepted_title' => 'Request accepted',
        'transport_offer_request_accepted_message' => 'Your request on the :route route was accepted.',
        'transport_offer_request_rejected_title' => 'Request rejected',
        'transport_offer_request_rejected_message' => 'Your request on the :route route was rejected.',
        'transport_offer_request_completed_title' => 'Deal completed',
        'transport_offer_request_completed_message' => 'The deal on the :route route is complete. Don\'t forget to rate your partner.',
        'transport_offer_request_withdrawn_title' => 'Request withdrawn',
        'transport_offer_request_withdrawn_message' => 'A request on your :route listing was withdrawn.',
        'review_received_title' => 'New review',
        'review_received_message' => 'You received a :rating/5 review.',
        'saved_search_match_title' => 'New matching listing',
        'saved_search_match_transport_offer_message' => 'A new available truck was found on the :route route.',
        //vacancy
        'vacancy_application_received_title' => 'New application',
        'vacancy_application_received_message' => ':driver applied for the «:vacancy» vacancy.',
        'vacancy_application_invited_title' => 'Interview invitation',
        'vacancy_application_invited_message' => 'You were invited to an interview for the «:vacancy» vacancy.',
        'vacancy_application_rejected_title' => 'Application rejected',
        'vacancy_application_rejected_message' => 'Your application for the «:vacancy» vacancy was rejected.',
        'vacancy_application_screening_title' => 'Application under review',
        'vacancy_application_screening_message' => 'Your application for the «:vacancy» vacancy moved to screening.',
        'vacancy_application_interview_rescheduled_title' => 'Interview rescheduled',
        'vacancy_application_interview_rescheduled_message' => 'The interview for the «:vacancy» vacancy was moved to :date.',
        'vacancy_application_documents_requested_title' => 'Documents requested',
        'vacancy_application_documents_requested_message' => 'Upload :count document(s) for the «:vacancy» vacancy.',
        'vacancy_application_document_returned_title' => 'Document returned',
        'vacancy_application_document_returned_message' => '«:vacancy»: «:document» was returned. Comment: :comment',
        'vacancy_application_trial_title' => 'Trial stage',
        'vacancy_application_trial_message' => 'You were invited to the trial stage for the «:vacancy» vacancy.',
        'vacancy_application_offer_title' => 'Job offer',
        'vacancy_application_offer_message' => 'You received a job offer for the «:vacancy» vacancy. Please respond.',
        'vacancy_application_reserve_title' => 'Application on hold',
        'vacancy_application_reserve_message' => 'Your application for the «:vacancy» vacancy was put on hold. You will be contacted if a position opens.',
        'vacancy_application_hired_title' => 'You are hired',
        'vacancy_application_hired_message' => 'You were hired for the «:vacancy» vacancy.',
        'vacancy_application_document_uploaded_title' => 'Document uploaded',
        'vacancy_application_document_uploaded_message' => ':driver uploaded «:document» for the «:vacancy» vacancy.',
        'vacancy_application_offer_accepted_title' => 'Offer accepted',
        'vacancy_application_offer_accepted_message' => ':driver accepted your offer for the «:vacancy» vacancy.',
        'vacancy_application_offer_declined_title' => 'Offer declined',
        'vacancy_application_offer_declined_message' => ':driver declined your offer for the «:vacancy» vacancy.',
        'vacancy_application_withdrawn_title' => 'Application withdrawn',
        'vacancy_application_withdrawn_message' => ':driver withdrew the application for the «:vacancy» vacancy.',
        'cargo_status' => [
            'assigned' => 'Assigned',
            'going_to_pickup' => 'Heading to pickup',
            'arrived_at_pickup' => 'Arrived at pickup',
            'documents_collected' => 'Documents collected',
            'loaded' => 'Loaded',
            'departed' => 'Departed',
            'border_waiting' => 'Waiting at the border',
            'border_control' => 'At border control',
            'border_crossed' => 'Crossed the border',
            'arrived_at_destination' => 'Arrived at destination',
            'unloading' => 'Unloading',
            'delivered' => 'Delivered',
            'completed' => 'Completed',
        ],

        //services (unified)
        'service_waiting_payment_title' => 'Request approved',
        'service_waiting_payment_message' => 'Your «:service» request was approved — please make the payment.',

        'service_payment_approved_title' => 'Payment confirmed',
        'service_payment_approved_message' => 'Your payment for «:service» was confirmed.',

        'service_payment_rejected_title' => 'Payment rejected',
        'service_payment_rejected_message' => 'Your payment receipt was rejected. Please re-upload',

        'service_approved_title' => 'Request approved',
        'service_approved_message' => 'Your «:service» request was completed.',

        'service_rejected_title' => 'Request rejected',
        'service_rejected_message' => 'Your «:service» request was rejected. Reason: :reason',

        'service_cancelled_title' => 'Request cancelled',
        'service_cancelled_message' => 'Your «:service» request was cancelled.',
        'service_type' => [
            'queue' => 'Queue',
            'kazepi' => 'KazEPI',
            'uzepi' => 'UzEPI',
            'russia_queue' => 'Russia queue',
            'insurance' => 'Insurance',
            'guarantee' => 'Guarantee',
            'bakat' => 'Bakat',
            'kazavtajuli' => 'Kazavtajuli',
        ],

        //queue
        'queue_approved_waiting_title_payment' => 'Queue approved',
        'queue_approved_waiting_payment_message' => 'You need to upload the payment receipt',

        'queue_cancelled_title' => 'Queue cancelled',
        'queue_cancelled_message' => 'Your queue has been cancelled',

        'queue_approved_payment' => 'Payment approved',
        'queue_approved_payment_message' => 'Your payment has been successfully approved',

        'queue_approved_payment_title' => 'Payment approved',

        'queue_rejected_payment_title' => 'Payment rejected',
        'queue_rejected_payment_message' => 'Payment receipt was rejected. Please upload again',

        'queue_approved_title' => 'Queue approved',
        'queue_approved_message' => 'Your queue has been successfully approved',

        'queue_rejected_title' => 'Queue rejected',
        'queue_rejected_message' => 'Your queue has been rejected',
        //kazepi
        'kazepi_approved_waiting_payment_title' => 'KazEPI approved',
        'kazepi_approved_waiting_payment_message' => 'You need to upload the payment receipt',

        'kazepi_cancelled_title' => 'KazEPI cancelled',
        'kazepi_cancelled_message' => 'Your KazEPI request has been cancelled',

        'kazepi_approved_payment_title' => 'KazEPI payment approved',
        'kazepi_approved_payment_message' => 'Payment has been successfully approved',

        'kazepi_rejected_payment_title' => 'KazEPI payment rejected',
        'kazepi_rejected_payment_message' => 'Payment receipt was rejected',

        'kazepi_approved_title' => 'KazEPI approved',
        'kazepi_approved_message' => 'Your KazEPI request has been successfully approved',

        'kazepi_rejected_title' => 'KazEPI rejected',
        'kazepi_rejected_message' => 'Your KazEPI request has been rejected',
        //support chat
        'support_chat_title' => 'Support chat',
        'support_chat_message' => 'You have received a new message from support',
         //uzepi
        'uzepi_approved_waiting_payment' => 'UZEPI approved',
        'uzepi_approved_waiting_payment_message' => 'You need to upload the payment receipt',

        'uzepi_cancelled' => 'UZEPI cancelled',
        'uzepi_cancelled_message' => 'Your UZEPI application has been cancelled',

        'uzepi_approved_payment_title' => 'Payment approved',
        'uzepi_approved_payment_message' => 'Your payment has been successfully approved',

        'uzepi_rejected_payment_title' => 'Payment rejected',
        'uzepi_rejected_payment_message' => 'The payment receipt has been rejected. Please upload it again',

        'uzepi_approved_title' => 'UZEPI approved',
        'uzepi_approved_message' => 'Your UZEPI application has been successfully approved',

        'uzepi_rejected_title' => 'UZEPI rejected',
        'uzepi_rejected_message' => 'Your UZEPI application has been rejected',
        //guarantee
        'guarantee_approved_waiting_payment_title' => 'To‘lab berish xizmati tasdiqlandi',
        'guarantee_approved_waiting_payment_message' => 'To‘lab berish xizmati arizangiz tasdiqlandi. To‘lovni amalga oshirishingiz mumkin.',

        'guarantee_cancelled_title' => 'To‘lab berish xizmati bekor qilindi',
        'guarantee_cancelled_message' => 'To‘lab berish xizmati arizangiz bekor qilindi.',

        'guarantee_approved_payment_title' => 'To‘lov tasdiqlandi',
        'guarantee_approved_payment_message' => 'To‘lovingiz muvaffaqiyatli tasdiqlandi.',

        'guarantee_rejected_payment_title' => 'To‘lov rad etildi',
        'guarantee_rejected_payment_message' => 'To‘lovingiz rad etildi. Iltimos, qayta urinib ko‘ring.',

        'guarantee_approved_title' => 'To‘lab berish xizmati tasdiqlandi',
        'guarantee_approved_message' => 'To‘lab berish xizmati arizangiz muvaffaqiyatli tasdiqlandi.',

        'guarantee_rejected_title' => 'To‘lab berish xizmati rad etildi',
        'guarantee_rejected_message' => 'To‘lab berish xizmati arizangiz rad etildi.',

        'insurance_approved_payment' => 'Insurance Payment Approved',
        'insurance_approved_payment_message' => 'Your insurance payment has been successfully approved.',

        'insurance_rejected_payment' => 'Insurance Payment Rejected',
        'insurance_rejected_payment_message' => 'Your insurance payment has been rejected. Please try again.',

        'insurance_approved' => 'Insurance Service Approved',
        'insurance_approved_message' => 'Your insurance service request has been successfully approved.',

        'insurance_rejected' => 'Insurance Service Rejected',
        'insurance_rejected_message' => 'Your insurance service request has been rejected.',

        'russia_queue_approved_payment_title' => 'Russia Queue Approved',
        'russia_queue_approved_message' => 'Your request for the Russia queue service has been successfully approved.',
        'russia_approved_queue_title' => 'Russia Queue Payment Approved',
        'russia_queue_approved_payment_message' => 'Your Russia queue payment has been successfully approved.',
        'russia_queue_rejected_payment_title' => 'Russia Queue Payment Rejected',
        'russia_queue_rejected_payment_message' => 'Your Russia queue payment has been rejected. Please try again.',

        'russia_rejected_queue_title' => 'Russia Queue Rejected',
        'russia_rejected_queue_message' => 'Your request for the Russia queue service has been rejected.',


        'bakat_approved_waiting_payment_title' => 'BAKAT Approved',
        'bakat_approved_waiting_payment_message' => 'Please upload your payment receipt',

        'kazavtajuli_approved_waiting_payment_title' => 'KAZAVTAJULI Approved',
        'kazavtajuli_approved_waiting_payment_message' => 'Please upload your payment receipt',

        'bakat_cancelled_title' => 'BAKAT Cancelled',
        'bakat_cancelled_message' => 'Your BAKAT application has been cancelled',

        'kazavtajuli_cancelled_title' => 'KAZAVTAJULI Cancelled',
        'kazavtajuli_cancelled_message' => 'Your KAZAVTAJULI application has been cancelled',

        'bakat_approved_payment_title' => 'BAKAT Payment Approved',
        'bakat_approved_payment_message' => 'Your payment has been successfully approved',

        'kazavtajuli_approved_payment_title' => 'KAZAVTAJULI Payment Approved',
        'kazavtajuli_approved_payment_message' => 'Your payment has been successfully approved',

        'bakat_rejected_payment_title' => 'BAKAT Payment Rejected',
        'bakat_rejected_payment_message' => 'Payment receipt was rejected. Please upload it again',

        'kazavtajuli_rejected_payment_title' => 'KAZAVTAJULI Payment Rejected',
        'kazavtajuli_rejected_payment_message' => 'Payment receipt was rejected. Please upload it again',

        'bakat_approved_title' => 'BAKAT Approved',
        'bakat_approved_message' => 'Your BAKAT application has been successfully approved',

        'kazavtajuli_approved_title' => 'KAZAVTAJULI Approved',
        'kazavtajuli_approved_message' => 'Your KAZAVTAJULI application has been successfully approved',

        'bakat_rejected_title' => 'BAKAT Rejected',
        'bakat_rejected_message' => 'Your BAKAT application has been rejected',

        'kazavtajuli_rejected_title' => 'KAZAVTAJULI Rejected',
        'kazavtajuli_rejected_message' => 'Your KAZAVTAJULI application has been rejected',

        'driver_profile' => [

            'driver_verified_title' => 'Driver Profile Verified',
            'driver_verified_message' => 'Congratulations! Your driver profile has been successfully verified. You can now use all available services.',

            'driver_cancelled_title' => 'Driver Profile Rejected',
            'driver_cancelled_message' => 'Unfortunately, your driver profile verification was rejected. Reason: :reason. Please upload your documents again.',

            'driver_tex_passport_approved_title' => 'Vehicle Registration Approved',
            'driver_tex_passport_approved_message' => 'Congratulations! Your vehicle registration document has been successfully approved.',

            'driver_tex_passport_cancelled_title' => 'Vehicle Registration Rejected',
            'driver_tex_passport_cancelled_message' => 'Unfortunately, your vehicle registration document was rejected. Reason: :reason. Please upload it again.',
        ],

        'trip_declaration' => [

            'trip_declaration_approved_title' => 'Trip approved',
            'trip_declaration_approved_message' => 'Your trip has been approved. Your raffle ticket number is: :ticket_code',

            'trip_declaration_rejected_title' => 'Trip rejected',
            'trip_declaration_rejected_message' => 'Your trip details were rejected. Reason: :reason',

        ],

    ],

    // documents a vacancy can require (App\Domain\Job\Enums\ApplicationDocumentType)
    'vacancy_document_type' => [
        'passport' => 'Passport / ID card',
        'driving_license' => 'Driver\'s license',
        'medical_certificate' => 'Medical certificate',
        'criminal_record' => 'Criminal record certificate',
        'international_license' => 'International driving permit',
        'adr_certificate' => 'ADR certificate',
    ],

    // push notification categories (App\Domain\Notification\Enums\NotificationCategory)
    'notification_category' => [
        'cargo' => [
            'label' => 'Trips',
            'description' => 'Answers to your one-off trip applications, being put on or taken off a trip',
        ],
        'saved_search' => [
            'label' => 'Saved searches',
            'description' => 'A new transport listing matches one of your saved searches',
        ],
        'transport_offer' => [
            'label' => 'Transport listings',
            'description' => 'Requests to your listings, answers to your requests and reviews',
        ],
        'service' => [
            'label' => 'Services and payments',
            'description' => 'Service request status, payment confirmation and ready documents',
        ],
        'vacancy' => [
            'label' => 'Vacancies and jobs',
            'description' => 'Your job application steps, interview invitations and job offers',
        ],
        'trip_declaration' => [
            'label' => 'Trips and prize draw',
            'description' => 'Trip declaration approved or rejected, prize draw tickets',
        ],
        'account' => [
            'label' => 'Profile and documents',
            'description' => 'Result of your profile and document checks',
        ],
        'chat' => [
            'label' => 'Chat messages',
            'description' => 'New chat messages and support replies',
        ],
    ],
];
