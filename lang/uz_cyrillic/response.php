<?php

return [

    'natification' => [
        //cargo
        'driver' => 'Ҳайдовчи',
        'cargo_trip_assigned_title' => 'Янги рейс',
        'cargo_trip_assigned_message' => 'Ташувчингиз сизни :cargo юки рейсига тайинлади.',
        'cargo_trip_unassigned_title' => 'Рейсдан олиндингиз',
        'cargo_trip_unassigned_message' => 'Ташувчингиз :cargo юки рейсига бошқа ҳайдовчини тайинлади.',
        'cargo_status_updated_title' => 'Рейс ҳолати',
        'cargo_status_updated_message' => ':cargo юки: :status.',
        'cargo_trip_application_received_title' => 'Янги ариза',
        'cargo_trip_application_received_message' => ':driver :cargo рейсига ариза берди.',
        'cargo_trip_application_withdrawn_title' => 'Ариза қайтариб олинди',
        'cargo_trip_application_withdrawn_message' => ':driver :cargo рейсига берган аризасини қайтариб олди.',
        'vehicle_service_soon_title' => 'Техник хизмат вақти яқин',
        'vehicle_service_soon_message' => ':plate — :job: :left.',
        'vehicle_service_overdue_title' => 'Техник хизмат муддати ўтди',
        'vehicle_service_overdue_message' => ':plate — :job: :left.',
        'vehicle_service_km_left' => ':n км қолди',
        'vehicle_service_km_over' => ':n км ўтиб кетди',
        'vehicle_service_days_left' => ':n кун қолди',
        'vehicle_service_days_over' => ':n кун ўтиб кетди',
        'vehicle_service_job' => [
            'oil_change' => 'мой алмаштириш',
            'tire_change' => 'балон алмаштириш',
            'inspection' => 'техник кўрик',
        ],
        'cargo_trip_application_accepted_title' => 'Ариза қабул қилинди',
        'cargo_trip_application_accepted_message' => ':cargo рейсига аризангиз қабул қилинди.',
        'cargo_trip_application_rejected_title' => 'Ариза рад этилди',
        'cargo_trip_application_rejected_message' => ':cargo рейсига аризангиз рад этилди.',
        'cargo_trip_application_lost_title' => 'Бошқа ҳайдовчи танланди',
        'cargo_trip_application_lost_message' => ':cargo рейсига бошқа ҳайдовчи танланди.',
        'cargo_trip_job_cancelled_title' => 'Рейс эълони бекор қилинди',
        'cargo_trip_job_cancelled_message' => 'Ташувчи :cargo рейси эълонини бекор қилди.',
        //admin
        'admin_service_submitted_title' => 'Янги сервис аризаси',
        'admin_service_submitted_message' => ':driver «:service» аризасини юборди.',
        'admin_service_paid_title' => 'Сервис тўланди',
        'admin_service_paid_message' => ':driver «:service» учун :method орқали тўлов қилди.',
        'admin_driver_verification_submitted_title' => 'Верификация сўрови',
        'admin_driver_verification_submitted_message' => ':driver ҳужжатларини текширувга юборди.',
        'admin_trip_declaration_submitted_title' => 'Янги декларация',
        'admin_trip_declaration_submitted_message' => ':driver :plate рақамли машина учун рейс декларациясини юборди.',
        'admin_trip_declaration_resubmitted_title' => 'Декларация қайта юборилди',
        'admin_trip_declaration_resubmitted_message' => ':driver :plate рақамли машина учун тузатилган декларацияни қайта юборди.',
        'payment_method' => [
            'click' => 'Click',
            'wallet' => 'ҳамён',
        ],
        //transport offer
        'transport_offer_request_created_title' => 'Янги сўров',
        'transport_offer_request_created_message' => ':route йўналишидаги эълонингизга янги сўров келди.',
        'transport_offer_request_accepted_title' => 'Сўров қабул қилинди',
        'transport_offer_request_accepted_message' => ':route йўналишидаги сўровингиз қабул қилинди.',
        'transport_offer_request_rejected_title' => 'Сўров рад этилди',
        'transport_offer_request_rejected_message' => ':route йўналишидаги сўровингиз рад этилди.',
        'transport_offer_request_completed_title' => 'Битим якунланди',
        'transport_offer_request_completed_message' => ':route йўналишидаги битим якунланди. Ҳамкорингизни баҳолашни унутманг.',
        'transport_offer_request_withdrawn_title' => 'Сўров қайтариб олинди',
        'transport_offer_request_withdrawn_message' => ':route йўналишидаги эълонингизга юборилган сўров қайтариб олинди.',
        'review_received_title' => 'Янги баҳо',
        'review_received_message' => 'Сизга :rating/5 баҳо қолдирилди.',
        'saved_search_match_title' => 'Янги мос эълон',
        'saved_search_match_transport_offer_message' => ':route йўналишида янги бўш машина топилди.',
        //vacancy
        'vacancy_application_received_title' => 'Янги ариза',
        'vacancy_application_received_message' => ':driver «:vacancy» вакансиясига ариза берди.',
        'vacancy_application_invited_title' => 'Суҳбатга таклиф',
        'vacancy_application_invited_message' => '«:vacancy» вакансияси бўйича сизни суҳбатга таклиф қилишди.',
        'vacancy_application_rejected_title' => 'Ариза рад этилди',
        'vacancy_application_rejected_message' => '«:vacancy» вакансиясига аризангиз рад этилди.',
        'vacancy_application_screening_title' => 'Ариза кўриб чиқилмоқда',
        'vacancy_application_screening_message' => '«:vacancy» вакансиясига аризангиз саралаш босқичига ўтди.',
        'vacancy_application_interview_rescheduled_title' => 'Суҳбат вақти ўзгарди',
        'vacancy_application_interview_rescheduled_message' => '«:vacancy» вакансияси бўйича суҳбат :date га кўчирилди.',
        'vacancy_application_documents_requested_title' => 'Ҳужжатлар сўралди',
        'vacancy_application_documents_requested_message' => '«:vacancy» вакансияси учун :count та ҳужжат юкланг.',
        'vacancy_application_document_returned_title' => 'Ҳужжат қайтарилди',
        'vacancy_application_document_returned_message' => '«:vacancy»: «:document» қайтарилди. Изоҳ: :comment',
        'vacancy_application_trial_title' => 'Синов босқичи',
        'vacancy_application_trial_message' => '«:vacancy» вакансияси бўйича сизни синов босқичига таклиф қилишди.',
        'vacancy_application_offer_title' => 'Иш таклифи',
        'vacancy_application_offer_message' => '«:vacancy» вакансияси бўйича сизга иш таклифи юборилди. Жавоб беринг.',
        'vacancy_application_reserve_title' => 'Ариза захирада',
        'vacancy_application_reserve_message' => '«:vacancy» вакансиясига аризангиз захирага олинди. Жой бўшаса, сиз билан боғланишади.',
        'vacancy_application_hired_title' => 'Ишга қабул қилиндингиз',
        'vacancy_application_hired_message' => '«:vacancy» вакансияси бўйича сиз ишга қабул қилиндингиз.',
        'vacancy_application_document_uploaded_title' => 'Ҳужжат юкланди',
        'vacancy_application_document_uploaded_message' => ':driver «:vacancy» вакансияси учун «:document» юклади.',
        'vacancy_application_offer_accepted_title' => 'Таклиф қабул қилинди',
        'vacancy_application_offer_accepted_message' => ':driver «:vacancy» вакансияси бўйича таклифингизни қабул қилди.',
        'vacancy_application_offer_declined_title' => 'Таклиф рад этилди',
        'vacancy_application_offer_declined_message' => ':driver «:vacancy» вакансияси бўйича таклифингизни рад этди.',
        'vacancy_application_withdrawn_title' => 'Ариза қайтариб олинди',
        'vacancy_application_withdrawn_message' => ':driver «:vacancy» вакансиясига аризасини қайтариб олди.',
        'cargo_status' => [
            'assigned' => 'Бириктирилди',
            'going_to_pickup' => 'Юк олишга кетмоқда',
            'arrived_at_pickup' => 'Юк олиш жойига етиб келди',
            'documents_collected' => 'Ҳужжатлар олинди',
            'loaded' => 'Юкланди',
            'departed' => 'Йўлга чиқди',
            'border_waiting' => 'Чегарада кутмоқда',
            'border_control' => 'Чегара назоратида',
            'border_crossed' => 'Чегарадан ўтди',
            'arrived_at_destination' => 'Манзилга етди',
            'unloading' => 'Туширилмоқда',
            'delivered' => 'Етказилди',
            'completed' => 'Якунланди',
        ],


        'service_waiting_payment_title' => 'Сўров тасдиқланди',
        'service_waiting_payment_message' => '«:service» сўровингиз тасдиқланди — тўловни амалга оширинг.',

        'service_payment_approved_title' => 'Тўлов тасдиқланди',
        'service_payment_approved_message' => '«:service» учун тўловингиз муваффақиятли тасдиқланди.',

        'service_payment_rejected_title' => 'Тўлов рад этилди',
        'service_payment_rejected_message' => 'Тўлов чеки рад этилди. Қайта юкланг',

        'service_approved_title' => 'Сўров тасдиқланди',
        'service_approved_message' => '«:service» сўровингиз муваффақиятли якунланди.',

        'service_rejected_title' => 'Сўров рад этилди',
        'service_rejected_message' => '«:service» сўровингиз рад этилди. Сабаб: :reason',

        'service_cancelled_title' => 'Сўров бекор қилинди',
        'service_cancelled_message' => '«:service» сўровингиз бекор қилинди.',
        'service_type' => [
            'queue' => 'Навбат',
            'kazepi' => 'KazEPI',
            'uzepi' => 'UzEPI',
            'russia_queue' => 'Россия навбати',
            'insurance' => 'Суғурта',
            'guarantee' => 'Кафолат',
            'bakat' => 'Бакат',
            'kazavtajuli' => 'Казавтажули',
        ],

        'queue_approved_waiting_payment_title' => 'Навбат тасдиқланди',
        'queue_approved_waiting_payment_message' => 'Тўлов чекини юклашингиз керак',

        'queue_cancelled_title' => 'Навбат бекор қилинди',
        'queue_cancelled_message' => 'Сизнинг навбатингиз бекор қилинди',

        'queue_approved_payment' => 'Тўлов тасдиқланди',
        'queue_approved_payment_message' => 'Тўловингиз муваффақиятли тасдиқланди',

        'queue_approved_payment_title' => 'Тўлов тасдиқланди',

        'queue_rejected_payment_title' => 'Тўлов рад этилди',
        'queue_rejected_payment_message' => 'Тўлов чеки рад этилди. Қайта юкланг',

        'queue_approved_title' => 'Навбат тасдиқланди',
        'queue_approved_message' => 'Сизнинг навбатингиз муваффақиятли тасдиқланди',

        'queue_rejected_title' => 'Навбат рад этилди',
        'queue_rejected_message' => 'Сизнинг навбатингиз рад этилди',

        'kazepi_approved_waiting_payment_title' => 'KazEPI тасдиқланди',
        'kazepi_approved_waiting_payment_message' => 'Тўлов чекини юклашингиз керак',

        'kazepi_cancelled_title' => 'KazEPI бекор қилинди',
        'kazepi_cancelled_message' => 'Сизнинг KazEPI аризангиз бекор қилинди',

        'kazepi_approved_payment_title' => 'KazEPI тўлови тасдиқланди',
        'kazepi_approved_payment_message' => 'Тўлов муваффақиятли тасдиқланди',

        'kazepi_rejected_payment_title' => 'KazEPI тўлови рад этилди',
        'kazepi_rejected_payment_message' => 'Тўлов чеки рад этилди',

        'kazepi_approved_title' => 'KazEPI тасдиқланди',
        'kazepi_approved_message' => 'KazEPI аризангиз муваффақиятли тасдиқланди',

        'uzepi_approved_waiting_payment' => 'УЗЕПИ тасдиқланди',
        'uzepi_approved_waiting_payment_message' => 'Тўлов чекини юклашингиз керак',

        'uzepi_cancelled' => 'УЗЕПИ бекор қилинди',
        'uzepi_cancelled_message' => 'Сизнинг УЗЕПИ аризангиз бекор қилинди',

        'uzepi_approved_payment_title' => 'Тўлов тасдиқланди',
        'uzepi_approved_payment_message' => 'Тўловингиз муваффақиятли тасдиқланди',

        'uzepi_rejected_payment_title' => 'Тўлов рад этилди',
        'uzepi_rejected_payment_message' => 'Тўлов чеки рад этилди. Илтимос, қайта юкланг',

        'uzepi_approved_title' => 'УЗЕПИ тасдиқланди',
        'uzepi_approved_message' => 'Сизнинг УЗЕПИ аризангиз муваффақиятли тасдиқланди',

        'uzepi_rejected_title' => 'УЗЕПИ рад этилди',
        'uzepi_rejected_message' => 'Сизнинг УЗЕПИ аризангиз рад этилди',

        'kazepi_rejected_title' => 'KazEPI рад этилди',
        'kazepi_rejected_message' => 'KazEPI аризангиз рад этилди',

        'support_chat_title' => 'Қўллаб-қувватлаш чати',
        'support_chat_message' => 'Сизга қўллаб-қувватлаш хизматидан янги хабар келди',

        'guarantee_approved_waiting_payment_title' => 'Тўлаб бериш хизмати тасдиқланди',
        'guarantee_approved_waiting_payment_message' => 'Тўлаб бериш хизмати аризангиз тасдиқланди. Тўловни амалга оширишингиз мумкин.',

        'guarantee_cancelled_title' => 'Тўлаб бериш хизмати бекор қилинди',
        'guarantee_cancelled_message' => 'Тўлаб бериш хизмати аризангиз бекор қилинди.',

        'guarantee_approved_title' => 'Тўлаб бериш хизмати тасдиқланди',
        'guarantee_approved_message' => 'Тўлаб бериш хизмати аризангиз муваффақиятли тасдиқланди.',

        'guarantee_rejected_title' => 'Тўлаб бериш хизмати рад этилди',
        'guarantee_rejected_message' => 'Тўлаб бериш хизмати аризангиз рад этилди.',

        'insurance_approved_payment' => 'Суғурта тўлови тасдиқланди',
        'insurance_approved_payment_message' => 'Суғурта тўловингиз муваффақиятли тасдиқланди.',

        'insurance_rejected_payment' => 'Суғурта тўлови рад этилди',
        'insurance_rejected_payment_message' => 'Суғурта тўловингиз рад этилди. Илтимос, қайта уриниб кўринг.',

        'insurance_approved' => 'Суғурта хизмати тасдиқланди',
        'insurance_approved_message' => 'Суғурта хизмати аризангиз муваффақиятли тасдиқланди.',

        'insurance_rejected' => 'Суғурта хизмати рад этилди',
        'insurance_rejected_message' => 'Суғурта хизмати аризангиз рад этилди.',

        'russia_queue_approved_payment_title' => 'Тўлов тасдиқланди',
        'russia_queue_approved_payment_message' => 'Россия навбати учун юборган тўловингиз муваффақиятли тасдиқланди.',

        'russia_queue_rejected_payment_title' => 'Тўлов рад этилди',
        'russia_queue_rejected_payment_message' => 'Россия навбати учун юборган тўловингиз рад этилди. Илтимос, маълумотларни текшириб қайта юборинг.',

        'russia_approved_queue_title' => 'Россия навбати тасдиқланди',
        'russia_approved_queue_message' => 'Россия навбати учун аризангиз муваффақиятли тасдиқланди.',

        'russia_rejected_queue_title' => 'Россия навбати рад этилди',
        'russia_rejected_queue_message' => 'Россия навбати учун аризангиз рад этилди.',

        'bakat_approved_waiting_payment_title' => 'БАКАТ тасдиқланди',
        'bakat_approved_waiting_payment_message' => 'Тўлов чекини юклашингиз керак',

        'kazavtajuli_approved_waiting_payment_title' => 'КАЗАВТАЖУЛИ тасдиқланди',
        'kazavtajuli_approved_waiting_payment_message' => 'Тўлов чекини юклашингиз керак',

        'bakat_cancelled_title' => 'БАКАТ бекор қилинди',
        'bakat_cancelled_message' => 'Сизнинг БАКАТ аризангиз бекор қилинди',

        'kazavtajuli_cancelled_title' => 'КАЗАВТАЖУЛИ бекор қилинди',
        'kazavtajuli_cancelled_message' => 'Сизнинг КАЗАВТАЖУЛИ аризангиз бекор қилинди',

        'bakat_approved_payment_title' => 'БАКАТ тўлови тасдиқланди',
        'bakat_approved_payment_message' => 'Тўловингиз муваффақиятли тасдиқланди',

        'kazavtajuli_approved_payment_title' => 'КАЗАВТАЖУЛИ тўлови тасдиқланди',
        'kazavtajuli_approved_payment_message' => 'Тўловингиз муваффақиятли тасдиқланди',

        'bakat_rejected_payment_title' => 'БАКАТ тўлови рад этилди',
        'bakat_rejected_payment_message' => 'Тўлов чеки рад этилди. Илтимос, қайта юкланг',

        'kazavtajuli_rejected_payment_title' => 'КАЗАВТАЖУЛИ тўлови рад этилди',
        'kazavtajuli_rejected_payment_message' => 'Тўлов чеки рад этилди. Илтимос, қайта юкланг',

        'bakat_approved_title' => 'БАКАТ тасдиқланди',
        'bakat_approved_message' => 'Сизнинг БАКАТ аризангиз муваффақиятли тасдиқланди',

        'kazavtajuli_approved_title' => 'КАЗАВТАЖУЛИ тасдиқланди',
        'kazavtajuli_approved_message' => 'Сизнинг КАЗАВТАЖУЛИ аризангиз муваффақиятли тасдиқланди',

        'bakat_rejected_title' => 'БАКАТ рад этилди',
        'bakat_rejected_message' => 'Сизнинг БАКАТ аризангиз рад этилди',

        'kazavtajuli_rejected_title' => 'КАЗАВТАЖУЛИ рад этилди',
        'kazavtajuli_rejected_message' => 'Сизнинг КАЗАВТАЖУЛИ аризангиз рад этилди',

        'driver_profile' => [

            'driver_verified_title' => 'Ҳайдовчи профили тасдиқланди',
            'driver_verified_message' => 'Табриклаймиз! Ҳайдовчи профилингиз муваффақиятли тасдиқланди. Энди барча хизматлардан фойдаланишингиз мумкин.',

            'driver_cancelled_title' => 'Ҳайдовчи профили рад этилди',
            'driver_cancelled_message' => 'Афсуски, ҳайдовчи профилингиз тасдиқланмади. Сабаб: :reason. Илтимос, ҳужжатларни қайта юкланг.',

            'driver_tex_passport_approved_title' => 'Техник паспорт тасдиқланди',
            'driver_tex_passport_approved_message' => 'Табриклаймиз! Техник паспортигиз муваффақиятли тасдиқланди.',

            'driver_tex_passport_cancelled_title' => 'Техник паспорт рад этилди',
            'driver_tex_passport_cancelled_message' => 'Афсуски, техник паспортингиз рад этилди. Сабаб: :reason. Илтимос, ҳужжатни қайта юкланг.',
        ],

    ],

    'trip_declaration' => [

        'trip_declaration_approved_title' => 'Рейс тасдиқланди',
        'trip_declaration_approved_message' => 'Рейсингиз тасдиқланди. Совғали ўйин учун чипта рақамингиз: :ticket_code',

        'trip_declaration_rejected_title' => 'Рейс рад этилди',
        'trip_declaration_rejected_message' => 'Рейс маълумотларингиз рад этилди. Сабаб: :reason',

    ],

    // documents a vacancy can require (App\Domain\Job\Enums\ApplicationDocumentType)
    'vacancy_document_type' => [
        'passport' => 'Паспорт / ID карта',
        'driving_license' => 'Ҳайдовчилик гувоҳномаси',
        'medical_certificate' => 'Тиббий маълумотнома',
        'criminal_record' => 'Судланмаганлик ҳақида маълумотнома',
        'international_license' => 'Халқаро ҳайдовчилик гувоҳномаси',
        'adr_certificate' => 'ADR гувоҳномаси',
    ],

    // push notification categories (App\Domain\Notification\Enums\NotificationCategory)
    'notification_category' => [
        'cargo' => [
            'label' => 'Рейслар',
            'description' => 'Бир марталик рейсларга аризаларингиз натижаси, рейсга тайинланиш ёки рейсдан олиниш',
        ],
        'saved_search' => [
            'label' => 'Сақланган қидирувлар',
            'description' => 'Сақланган қидирувингизга мос янги транспорт эълони чиққанда',
        ],
        'transport_offer' => [
            'label' => 'Транспорт эълонлари',
            'description' => 'Эълонингизга келган сўровлар, сўровларингиз натижаси ва баҳолар',
        ],
        'service' => [
            'label' => 'Сервислар ва тўловлар',
            'description' => 'Сервис аризалари ҳолати, тўлов тасдиқланиши ва тайёр ҳужжатлар',
        ],
        'vacancy' => [
            'label' => 'Вакансиялар ва иш',
            'description' => 'Вакансияга аризаларингиз босқичлари, суҳбатга таклиф ва иш таклифи',
        ],
        'trip_declaration' => [
            'label' => 'Рейслар ва совғали ўйин',
            'description' => 'Рейс декларацияси тасдиқланиши ёки рад этилиши, совғали ўйин чипталари',
        ],
        'account' => [
            'label' => 'Профил ва ҳужжатлар',
            'description' => 'Профилингиз ва ҳужжатларингиз текшируви натижаси',
        ],
        'chat' => [
            'label' => 'Чат хабарлари',
            'description' => 'Янги чат хабарлари ва support жавоблари',
        ],
    ],
];
