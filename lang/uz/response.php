<?php

return [

    'natification' => [
        //cargo
        'driver' => 'Haydovchi',
        'cargo_trip_assigned_title' => 'Yangi reys',
        'cargo_trip_assigned_message' => 'Tashuvchingiz sizni :cargo yuki reysiga tayinladi.',
        'cargo_trip_unassigned_title' => 'Reysdan olindingiz',
        'cargo_trip_unassigned_message' => 'Tashuvchingiz :cargo yuki reysiga boshqa haydovchini tayinladi.',
        'cargo_status_updated_title' => 'Reys holati',
        'cargo_status_updated_message' => ':cargo yuki: :status.',
        'cargo_trip_application_received_title' => 'Yangi ariza',
        'cargo_trip_application_received_message' => ':driver :cargo reysiga ariza berdi.',
        'cargo_trip_application_withdrawn_title' => 'Ariza qaytarib olindi',
        'cargo_trip_application_withdrawn_message' => ':driver :cargo reysiga bergan arizasini qaytarib oldi.',
        'vehicle_service_soon_title' => 'Texnik xizmat vaqti yaqin',
        'vehicle_service_soon_message' => ':plate — :job: :left.',
        'vehicle_service_overdue_title' => "Texnik xizmat muddati o'tdi",
        'vehicle_service_overdue_message' => ':plate — :job: :left.',
        'vehicle_service_km_left' => ':n km qoldi',
        'vehicle_service_km_over' => ":n km o'tib ketdi",
        'vehicle_service_days_left' => ':n kun qoldi',
        'vehicle_service_days_over' => ":n kun o'tib ketdi",
        'vehicle_service_job' => [
            'oil_change' => 'moy almashtirish',
            'tire_change' => 'balon almashtirish',
            'inspection' => "texnik ko'rik",
        ],
        'cargo_trip_application_accepted_title' => 'Ariza qabul qilindi',
        'cargo_trip_application_accepted_message' => ':cargo reysiga arizangiz qabul qilindi.',
        'cargo_trip_application_rejected_title' => 'Ariza rad etildi',
        'cargo_trip_application_rejected_message' => ':cargo reysiga arizangiz rad etildi.',
        'cargo_trip_application_lost_title' => 'Boshqa haydovchi tanlandi',
        'cargo_trip_application_lost_message' => ':cargo reysiga boshqa haydovchi tanlandi.',
        'cargo_trip_job_cancelled_title' => 'Reys e’loni bekor qilindi',
        'cargo_trip_job_cancelled_message' => 'Tashuvchi :cargo reysi e’lonini bekor qildi.',

        //admin
        'admin_service_submitted_title' => 'Yangi servis arizasi',
        'admin_service_submitted_message' => ':driver «:service» arizasini yubordi.',
        'admin_service_paid_title' => 'Servis to‘landi',
        'admin_service_paid_message' => ':driver «:service» uchun :method orqali to‘lov qildi.',
        'admin_driver_verification_submitted_title' => 'Verifikatsiya so‘rovi',
        'admin_driver_verification_submitted_message' => ':driver hujjatlarini tekshiruvga yubordi.',
        'admin_trip_declaration_submitted_title' => 'Yangi deklaratsiya',
        'admin_trip_declaration_submitted_message' => ':driver :plate raqamli mashina uchun reys deklaratsiyasini yubordi.',
        'admin_trip_declaration_resubmitted_title' => 'Deklaratsiya qayta yuborildi',
        'admin_trip_declaration_resubmitted_message' => ':driver :plate raqamli mashina uchun tuzatilgan deklaratsiyani qayta yubordi.',
        'payment_method' => [
            'click' => 'Click',
            'wallet' => 'hamyon',
        ],
        //transport offer
        'transport_offer_request_created_title' => 'Yangi so‘rov',
        'transport_offer_request_created_message' => ':route yo‘nalishidagi e’loningizga yangi so‘rov keldi.',
        'transport_offer_request_accepted_title' => 'So‘rov qabul qilindi',
        'transport_offer_request_accepted_message' => ':route yo‘nalishidagi so‘rovingiz qabul qilindi.',
        'transport_offer_request_rejected_title' => 'So‘rov rad etildi',
        'transport_offer_request_rejected_message' => ':route yo‘nalishidagi so‘rovingiz rad etildi.',
        'transport_offer_request_completed_title' => 'Bitim yakunlandi',
        'transport_offer_request_completed_message' => ':route yo‘nalishidagi bitim yakunlandi. Hamkoringizni baholashni unutmang.',
        'transport_offer_request_withdrawn_title' => 'So‘rov qaytarib olindi',
        'transport_offer_request_withdrawn_message' => ':route yo‘nalishidagi e’loningizga yuborilgan so‘rov qaytarib olindi.',
        'review_received_title' => 'Yangi baho',
        'review_received_message' => 'Sizga :rating/5 baho qoldirildi.',
        'saved_search_match_title' => 'Yangi mos e’lon',
        'saved_search_match_transport_offer_message' => ':route yo‘nalishida yangi bo‘sh mashina topildi.',
        //vacancy
        'vacancy_application_received_title' => 'Yangi ariza',
        'vacancy_application_received_message' => ':driver «:vacancy» vakansiyasiga ariza berdi.',
        'vacancy_application_invited_title' => 'Suhbatga taklif',
        'vacancy_application_invited_message' => '«:vacancy» vakansiyasi bo‘yicha sizni suhbatga taklif qilishdi.',
        'vacancy_application_rejected_title' => 'Ariza rad etildi',
        'vacancy_application_rejected_message' => '«:vacancy» vakansiyasiga arizangiz rad etildi.',
        'vacancy_application_screening_title' => 'Ariza ko‘rib chiqilmoqda',
        'vacancy_application_screening_message' => '«:vacancy» vakansiyasiga arizangiz saralash bosqichiga o‘tdi.',
        'vacancy_application_interview_rescheduled_title' => 'Suhbat vaqti o‘zgardi',
        'vacancy_application_interview_rescheduled_message' => '«:vacancy» vakansiyasi bo‘yicha suhbat :date ga ko‘chirildi.',
        'vacancy_application_documents_requested_title' => 'Hujjatlar so‘raldi',
        'vacancy_application_documents_requested_message' => '«:vacancy» vakansiyasi uchun :count ta hujjat yuklang.',
        'vacancy_application_document_returned_title' => 'Hujjat qaytarildi',
        'vacancy_application_document_returned_message' => '«:vacancy»: «:document» qaytarildi. Izoh: :comment',
        'vacancy_application_trial_title' => 'Sinov bosqichi',
        'vacancy_application_trial_message' => '«:vacancy» vakansiyasi bo‘yicha sizni sinov bosqichiga taklif qilishdi.',
        'vacancy_application_offer_title' => 'Ish taklifi',
        'vacancy_application_offer_message' => '«:vacancy» vakansiyasi bo‘yicha sizga ish taklifi yuborildi. Javob bering.',
        'vacancy_application_reserve_title' => 'Ariza zaxirada',
        'vacancy_application_reserve_message' => '«:vacancy» vakansiyasiga arizangiz zaxiraga olindi. Joy bo‘shasa, siz bilan bog‘lanishadi.',
        'vacancy_application_hired_title' => 'Ishga qabul qilindingiz',
        'vacancy_application_hired_message' => '«:vacancy» vakansiyasi bo‘yicha siz ishga qabul qilindingiz.',
        'vacancy_application_document_uploaded_title' => 'Hujjat yuklandi',
        'vacancy_application_document_uploaded_message' => ':driver «:vacancy» vakansiyasi uchun «:document» yukladi.',
        'vacancy_application_offer_accepted_title' => 'Taklif qabul qilindi',
        'vacancy_application_offer_accepted_message' => ':driver «:vacancy» vakansiyasi bo‘yicha taklifingizni qabul qildi.',
        'vacancy_application_offer_declined_title' => 'Taklif rad etildi',
        'vacancy_application_offer_declined_message' => ':driver «:vacancy» vakansiyasi bo‘yicha taklifingizni rad etdi.',
        'vacancy_application_withdrawn_title' => 'Ariza qaytarib olindi',
        'vacancy_application_withdrawn_message' => ':driver «:vacancy» vakansiyasiga arizasini qaytarib oldi.',
        'cargo_status' => [
            'assigned' => 'Biriktirildi',
            'going_to_pickup' => 'Yuk olishga ketmoqda',
            'arrived_at_pickup' => 'Yuk olish joyiga yetib keldi',
            'documents_collected' => 'Hujjatlar olindi',
            'loaded' => 'Yuklandi',
            'departed' => 'Yo‘lga chiqdi',
            'border_waiting' => 'Chegarada kutmoqda',
            'border_control' => 'Chegara nazoratida',
            'border_crossed' => 'Chegaradan o‘tdi',
            'arrived_at_destination' => 'Manzilga yetdi',
            'unloading' => 'Tushirilmoqda',
            'delivered' => 'Yetkazildi',
            'completed' => 'Yakunlandi',
        ],


        /*
        |--------------------------------------------------------------------------
        | SERVICES (UNIFIED) - LOTIN (UZ)
        |--------------------------------------------------------------------------
        */

        'service_waiting_payment_title' => 'So\'rov tasdiqlandi',
        'service_waiting_payment_message' => '«:service» so‘rovingiz tasdiqlandi — to‘lovni amalga oshiring.',

        'service_payment_approved_title' => 'To\'lov tasdiqlandi',
        'service_payment_approved_message' => '«:service» uchun to‘lovingiz muvaffaqiyatli tasdiqlandi.',

        'service_payment_rejected_title' => 'To\'lov rad etildi',
        'service_payment_rejected_message' => 'To\'lov cheki rad etildi. Qayta yuklang',

        'service_approved_title' => 'So\'rov tasdiqlandi',
        'service_approved_message' => '«:service» so‘rovingiz muvaffaqiyatli yakunlandi.',

        'service_rejected_title' => 'So\'rov rad etildi',
        'service_rejected_message' => '«:service» so‘rovingiz rad etildi. Sabab: :reason',

        'service_cancelled_title' => 'So\'rov bekor qilindi',
        'service_cancelled_message' => '«:service» so‘rovingiz bekor qilindi.',
        'service_type' => [
            'queue' => 'Navbat',
            'kazepi' => 'KazEPI',
            'uzepi' => 'UzEPI',
            'russia_queue' => 'Rossiya navbati',
            'insurance' => 'Sug‘urta',
            'guarantee' => 'Kafolat',
            'bakat' => 'Bakat',
            'kazavtajuli' => 'Kazavtajuli',
        ],

        /*
        |--------------------------------------------------------------------------
        | QUEUE - LOTIN (UZ)
        |--------------------------------------------------------------------------
        */

        'queue_approved_waiting_payment_title' => 'Navbat tasdiqlandi',
        'queue_approved_waiting_payment_message' => 'To‘lov chekini yuklashingiz kerak',

        'queue_cancelled_title' => 'Navbat bekor qilindi',
        'queue_cancelled_message' => 'Sizning navbatingiz bekor qilindi',

        'queue_approved_payment' => 'To‘lov tasdiqlandi',
        'queue_approved_payment_message' => 'To‘lovingiz muvaffaqiyatli tasdiqlandi',

        'queue_approved_payment_title' => 'To‘lov tasdiqlandi',

        'queue_rejected_payment_title' => 'To‘lov rad etildi',
        'queue_rejected_payment_message' => 'To‘lov cheki rad etildi. Qayta yuklang',

        'queue_approved_title' => 'Navbat tasdiqlandi',
        'queue_approved_message' => 'Sizning navbatingiz muvaffaqiyatli tasdiqlandi',

        'queue_rejected_title' => 'Navbat rad etildi',
        'queue_rejected_message' => 'Sizning navbatingiz rad etildi',


        /*
        |--------------------------------------------------------------------------
        | KAZEPI - LOTIN (UZ)
        |--------------------------------------------------------------------------
        */

        'kazepi_approved_waiting_payment_title' => 'KazEPI tasdiqlandi',
        'kazepi_approved_waiting_payment_message' => 'To‘lov chekini yuklashingiz kerak',

        'kazepi_cancelled_title' => 'KazEPI bekor qilindi',
        'kazepi_cancelled_message' => 'Sizning KazEPI arizangiz bekor qilindi',

        'kazepi_approved_payment_title' => 'KazEPI to‘lovi tasdiqlandi',
        'kazepi_approved_payment_message' => 'To‘lov muvaffaqiyatli tasdiqlandi',

        'kazepi_rejected_payment_title' => 'KazEPI to‘lovi rad etildi',
        'kazepi_rejected_payment_message' => 'To‘lov cheki rad etildi',

        'kazepi_approved_title' => 'KazEPI tasdiqlandi',
        'kazepi_approved_message' => 'KazEPI arizangiz muvaffaqiyatli tasdiqlandi',

        'kazepi_rejected_title' => 'KazEPI rad etildi',
        'kazepi_rejected_message' => 'KazEPI arizangiz rad etildi',


        'support_chat_title' => 'Qo‘llab-quvvatlash chati',
        'support_chat_message' => 'Sizga qo‘llab-quvvatlash xizmatidan yangi xabar keldi',

        'uzepi_approved_waiting_payment' => 'UZEPI tasdiqlandi',
        'uzepi_approved_waiting_payment_message' => 'To‘lov chekini yuklashingiz kerak',

        'uzepi_cancelled' => 'UZEPI bekor qilindi',
        'uzepi_cancelled_message' => 'Sizning UZEPI arizangiz bekor qilindi',

        'uzepi_approved_payment_title' => 'To‘lov tasdiqlandi',
        'uzepi_approved_payment_message' => 'To‘lovingiz muvaffaqiyatli tasdiqlandi',

        'uzepi_rejected_payment_title' => 'To‘lov rad etildi',
        'uzepi_rejected_payment_message' => 'To‘lov cheki rad etildi. Iltimos, qayta yuklang',

        'uzepi_approved_title' => 'UZEPI tasdiqlandi',
        'uzepi_approved_message' => 'Sizning UZEPI arizangiz muvaffaqiyatli tasdiqlandi',

        'uzepi_rejected_title' => 'UZEPI rad etildi',
        'uzepi_rejected_message' => 'Sizning UZEPI arizangiz rad etildi',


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

        'insurance_approved_payment' => 'Sug‘urta to‘lovi tasdiqlandi',
        'insurance_approved_payment_message' => 'Sug‘urta to‘lovingiz muvaffaqiyatli tasdiqlandi.',

        'insurance_rejected_payment' => 'Sug‘urta to‘lovi rad etildi',
        'insurance_rejected_payment_message' => 'Sug‘urta to‘lovingiz rad etildi. Iltimos, qayta urinib ko‘ring.',

        'insurance_approved' => 'Sug‘urta xizmati tasdiqlandi',
        'insurance_approved_message' => 'Sug‘urta xizmati arizangiz muvaffaqiyatli tasdiqlandi.',

        'insurance_rejected' => 'Sug‘urta xizmati rad etildi',
        'insurance_rejected_message' => 'Sug‘urta xizmati arizangiz rad etildi.',

        // O'zbek
        'russia_queue_approved_payment_title' => 'To‘lov tasdiqlandi',
        'russia_queue_approved_payment_message' => 'Rossiya navbati uchun yuborgan to‘lovingiz muvaffaqiyatli tasdiqlandi.',

        'russia_queue_rejected_payment_title' => 'To‘lov rad etildi',
        'russia_queue_rejected_payment_message' => 'Rossiya navbati uchun yuborgan to‘lovingiz rad etildi. Iltimos, ma’lumotlarni tekshirib qayta yuboring.',

        'russia_approved_queue_title' => 'Rossiya navbati tasdiqlandi',
        'russia_approved_queue_message' => 'Rossiya navbati uchun arizangiz muvaffaqiyatli tasdiqlandi.',

        'russia_rejected_queue_title' => 'Rossiya navbati rad etildi',
        'russia_rejected_queue_message' => 'Rossiya navbati uchun arizangiz rad etildi.',

        'bakat_approved_waiting_payment_title' => 'BAKAT tasdiqlandi',
        'bakat_approved_waiting_payment_message' => 'To‘lov chekini yuklashingiz kerak',

        'kazavtajuli_approved_waiting_payment_title' => 'KAZAVTAJULI tasdiqlandi',
        'kazavtajuli_approved_waiting_payment_message' => 'To‘lov chekini yuklashingiz kerak',

        'bakat_cancelled_title' => 'BAKAT bekor qilindi',
        'bakat_cancelled_message' => 'Sizning BAKAT arizangiz bekor qilindi',

        'kazavtajuli_cancelled_title' => 'KAZAVTAJULI bekor qilindi',
        'kazavtajuli_cancelled_message' => 'Sizning KAZAVTAJULI arizangiz bekor qilindi',

        'bakat_approved_payment_title' => 'BAKAT to‘lovi tasdiqlandi',
        'bakat_approved_payment_message' => 'To‘lovingiz muvaffaqiyatli tasdiqlandi',

        'kazavtajuli_approved_payment_title' => 'KAZAVTAJULI to‘lovi tasdiqlandi',
        'kazavtajuli_approved_payment_message' => 'To‘lovingiz muvaffaqiyatli tasdiqlandi',

        'bakat_rejected_payment_title' => 'BAKAT to‘lovi rad etildi',
        'bakat_rejected_payment_message' => 'To‘lov cheki rad etildi. Iltimos, qayta yuklang',

        'kazavtajuli_rejected_payment_title' => 'KAZAVTAJULI to‘lovi rad etildi',
        'kazavtajuli_rejected_payment_message' => 'To‘lov cheki rad etildi. Iltimos, qayta yuklang',

        'bakat_approved_title' => 'BAKAT tasdiqlandi',
        'bakat_approved_message' => 'Sizning BAKAT arizangiz muvaffaqiyatli tasdiqlandi',

        'kazavtajuli_approved_title' => 'KAZAVTAJULI tasdiqlandi',
        'kazavtajuli_approved_message' => 'Sizning KAZAVTAJULI arizangiz muvaffaqiyatli tasdiqlandi',

        'bakat_rejected_title' => 'BAKAT rad etildi',
        'bakat_rejected_message' => 'Sizning BAKAT arizangiz rad etildi',

        'kazavtajuli_rejected_title' => 'KAZAVTAJULI rad etildi',
        'kazavtajuli_rejected_message' => 'Sizning KAZAVTAJULI arizangiz rad etildi',

        'driver_profile' => [

            'driver_verified_title' => 'Haydovchi profili tasdiqlandi',
            'driver_verified_message' => 'Tabriklaymiz! Haydovchi profilingiz muvaffaqiyatli tasdiqlandi. Endi barcha xizmatlardan foydalanishingiz mumkin.',

            'driver_cancelled_title' => 'Haydovchi profili rad etildi',
            'driver_cancelled_message' => 'Afsuski, haydovchi profilingiz tasdiqlanmadi. Sabab: :reason. Iltimos, hujjatlarni qayta yuklang.',

            'driver_tex_passport_approved_title' => 'Texnik pasport tasdiqlandi',
            'driver_tex_passport_approved_message' => 'Tabriklaymiz! Texnik pasportingiz muvaffaqiyatli tasdiqlandi.',

            'driver_tex_passport_cancelled_title' => 'Texnik pasport rad etildi',
            'driver_tex_passport_cancelled_message' => 'Afsuski, texnik pasportingiz rad etildi. Sabab: :reason. Iltimos, hujjatni qayta yuklang.',

        ],

        'trip_declaration' => [

            'trip_declaration_approved_title' => 'Reys tasdiqlandi',
            'trip_declaration_approved_message' => 'Reysingiz tasdiqlandi. Sovg\'ali o\'yin uchun chipta raqamingiz: :ticket_code',

            'trip_declaration_rejected_title' => 'Reys rad etildi',
            'trip_declaration_rejected_message' => 'Reys ma\'lumotlaringiz rad etildi. Sabab: :reason',

        ],

    ],

    // documents a vacancy can require (App\Domain\Job\Enums\ApplicationDocumentType)
    'vacancy_document_type' => [
        'passport' => 'Pasport / ID karta',
        'driving_license' => 'Haydovchilik guvohnomasi',
        'medical_certificate' => 'Tibbiy ma’lumotnoma',
        'criminal_record' => 'Sudlanmaganlik haqida ma’lumotnoma',
        'international_license' => 'Xalqaro haydovchilik guvohnomasi',
        'adr_certificate' => 'ADR guvohnomasi',
    ],

    // push notification categories (App\Domain\Notification\Enums\NotificationCategory)
    'notification_category' => [
        'cargo' => [
            'label' => 'Reyslar',
            'description' => 'Bir martalik reyslarga arizalaringiz natijasi, reysga tayinlanish yoki reysdan olinish',
        ],
        'saved_search' => [
            'label' => 'Saqlangan qidiruvlar',
            'description' => 'Saqlangan qidiruvingizga mos yangi transport e\'loni chiqqanda',
        ],
        'transport_offer' => [
            'label' => 'Transport e\'lonlari',
            'description' => 'E\'loningizga kelgan so\'rovlar, so\'rovlaringiz natijasi va baholar',
        ],
        'service' => [
            'label' => 'Servislar va to\'lovlar',
            'description' => 'Servis arizalari holati, to\'lov tasdiqlanishi va tayyor hujjatlar',
        ],
        'vacancy' => [
            'label' => 'Vakansiyalar va ish',
            'description' => 'Vakansiyaga arizalaringiz bosqichlari, suhbatga taklif va ish taklifi',
        ],
        'trip_declaration' => [
            'label' => 'Reyslar va sovg\'ali o\'yin',
            'description' => 'Reys deklaratsiyasi tasdiqlanishi yoki rad etilishi, sovg\'ali o\'yin chiptalari',
        ],
        'account' => [
            'label' => 'Profil va hujjatlar',
            'description' => 'Profilingiz va hujjatlaringiz tekshiruvi natijasi',
        ],
        'chat' => [
            'label' => 'Chat xabarlari',
            'description' => 'Yangi chat xabarlari va support javoblari',
        ],
    ],
];
