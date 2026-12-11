<?php

return [

    'natification' => [
        //cargo
        'driver' => 'Водитель',
        'cargo_trip_assigned_title' => 'Новый рейс',
        'cargo_trip_assigned_message' => 'Ваш перевозчик назначил вас на рейс по грузу :cargo.',
        'cargo_trip_unassigned_title' => 'Вы сняты с рейса',
        'cargo_trip_unassigned_message' => 'Ваш перевозчик назначил на рейс по грузу :cargo другого водителя.',
        'cargo_status_updated_title' => 'Статус рейса',
        'cargo_status_updated_message' => 'Груз :cargo: :status.',
        'cargo_trip_application_received_title' => 'Новая заявка',
        'cargo_trip_application_received_message' => ':driver откликнулся на рейс :cargo.',
        'cargo_trip_application_withdrawn_title' => 'Заявка отозвана',
        'cargo_trip_application_withdrawn_message' => ':driver отозвал заявку на рейс :cargo.',
        'vehicle_service_soon_title' => 'Скоро техобслуживание',
        'vehicle_service_soon_message' => ':plate — :job: :left.',
        'vehicle_service_overdue_title' => 'Техобслуживание просрочено',
        'vehicle_service_overdue_message' => ':plate — :job: :left.',
        'vehicle_service_km_left' => 'осталось :n км',
        'vehicle_service_km_over' => 'просрочено на :n км',
        'vehicle_service_days_left' => 'осталось :n дн.',
        'vehicle_service_days_over' => 'просрочено на :n дн.',
        'vehicle_service_job' => [
            'oil_change' => 'замена масла',
            'tire_change' => 'замена шин',
            'inspection' => 'техосмотр',
        ],
        'cargo_trip_application_accepted_title' => 'Заявка принята',
        'cargo_trip_application_accepted_message' => 'Ваша заявка на рейс :cargo принята.',
        'cargo_trip_application_rejected_title' => 'Заявка отклонена',
        'cargo_trip_application_rejected_message' => 'Ваша заявка на рейс :cargo отклонена.',
        'cargo_trip_application_lost_title' => 'Выбран другой водитель',
        'cargo_trip_application_lost_message' => 'На рейс :cargo выбран другой водитель.',
        'cargo_trip_job_cancelled_title' => 'Объявление о рейсе отменено',
        'cargo_trip_job_cancelled_message' => 'Перевозчик отменил объявление о рейсе :cargo.',
        //admin
        'admin_service_submitted_title' => 'Новая заявка на услугу',
        'admin_service_submitted_message' => ':driver отправил заявку «:service».',
        'admin_service_paid_title' => 'Услуга оплачена',
        'admin_service_paid_message' => ':driver оплатил «:service» через :method.',
        'admin_driver_verification_submitted_title' => 'Запрос на верификацию',
        'admin_driver_verification_submitted_message' => ':driver отправил документы на проверку.',
        'admin_trip_declaration_submitted_title' => 'Новая декларация',
        'admin_trip_declaration_submitted_message' => ':driver отправил декларацию рейса для машины :plate.',
        'admin_trip_declaration_resubmitted_title' => 'Декларация отправлена повторно',
        'admin_trip_declaration_resubmitted_message' => ':driver повторно отправил исправленную декларацию для машины :plate.',
        'payment_method' => [
            'click' => 'Click',
            'wallet' => 'кошелёк',
        ],
        //transport offer
        'transport_offer_request_created_title' => 'Новый запрос',
        'transport_offer_request_created_message' => 'На ваше объявление по направлению :route пришёл новый запрос.',
        'transport_offer_request_accepted_title' => 'Запрос принят',
        'transport_offer_request_accepted_message' => 'Ваш запрос по направлению :route принят.',
        'transport_offer_request_rejected_title' => 'Запрос отклонён',
        'transport_offer_request_rejected_message' => 'Ваш запрос по направлению :route отклонён.',
        'transport_offer_request_completed_title' => 'Сделка завершена',
        'transport_offer_request_completed_message' => 'Сделка по направлению :route завершена. Не забудьте оценить партнёра.',
        'transport_offer_request_withdrawn_title' => 'Запрос отозван',
        'transport_offer_request_withdrawn_message' => 'Запрос на ваше объявление по направлению :route был отозван.',
        'review_received_title' => 'Новая оценка',
        'review_received_message' => 'Вам поставили оценку :rating/5.',
        'saved_search_match_title' => 'Новое подходящее объявление',
        'saved_search_match_transport_offer_message' => 'Найдена новая свободная машина по направлению :route.',
        //vacancy
        'vacancy_application_received_title' => 'Новый отклик',
        'vacancy_application_received_message' => ':driver откликнулся на вакансию «:vacancy».',
        'vacancy_application_invited_title' => 'Приглашение на собеседование',
        'vacancy_application_invited_message' => 'Вас пригласили на собеседование по вакансии «:vacancy».',
        'vacancy_application_rejected_title' => 'Отклик отклонён',
        'vacancy_application_rejected_message' => 'Ваш отклик на вакансию «:vacancy» отклонён.',
        'vacancy_application_screening_title' => 'Отклик рассматривается',
        'vacancy_application_screening_message' => 'Ваш отклик на вакансию «:vacancy» перешёл на этап отбора.',
        'vacancy_application_interview_rescheduled_title' => 'Собеседование перенесено',
        'vacancy_application_interview_rescheduled_message' => 'Собеседование по вакансии «:vacancy» перенесено на :date.',
        'vacancy_application_documents_requested_title' => 'Запрошены документы',
        'vacancy_application_documents_requested_message' => 'Для вакансии «:vacancy» загрузите документы: :count шт.',
        'vacancy_application_document_returned_title' => 'Документ возвращён',
        'vacancy_application_document_returned_message' => '«:vacancy»: документ «:document» возвращён. Комментарий: :comment',
        'vacancy_application_trial_title' => 'Пробный этап',
        'vacancy_application_trial_message' => 'По вакансии «:vacancy» вас пригласили на пробный этап.',
        'vacancy_application_offer_title' => 'Предложение о работе',
        'vacancy_application_offer_message' => 'По вакансии «:vacancy» вам отправлено предложение о работе. Ответьте на него.',
        'vacancy_application_reserve_title' => 'Отклик в резерве',
        'vacancy_application_reserve_message' => 'Ваш отклик на вакансию «:vacancy» добавлен в резерв. Если место освободится, с вами свяжутся.',
        'vacancy_application_hired_title' => 'Вы приняты на работу',
        'vacancy_application_hired_message' => 'По вакансии «:vacancy» вы приняты на работу.',
        'vacancy_application_document_uploaded_title' => 'Документ загружен',
        'vacancy_application_document_uploaded_message' => ':driver загрузил «:document» для вакансии «:vacancy».',
        'vacancy_application_offer_accepted_title' => 'Предложение принято',
        'vacancy_application_offer_accepted_message' => ':driver принял ваше предложение по вакансии «:vacancy».',
        'vacancy_application_offer_declined_title' => 'Предложение отклонено',
        'vacancy_application_offer_declined_message' => ':driver отклонил ваше предложение по вакансии «:vacancy».',
        'vacancy_application_withdrawn_title' => 'Отклик отозван',
        'vacancy_application_withdrawn_message' => ':driver отозвал отклик на вакансию «:vacancy».',
        'cargo_status' => [
            'assigned' => 'Назначен',
            'going_to_pickup' => 'Едет на погрузку',
            'arrived_at_pickup' => 'Прибыл на погрузку',
            'documents_collected' => 'Документы получены',
            'loaded' => 'Загружен',
            'departed' => 'В пути',
            'border_waiting' => 'Ожидает на границе',
            'border_control' => 'На пограничном контроле',
            'border_crossed' => 'Пересёк границу',
            'arrived_at_destination' => 'Прибыл в пункт назначения',
            'unloading' => 'Разгружается',
            'delivered' => 'Доставлен',
            'completed' => 'Завершён',
        ],


        'service_waiting_payment_title' => 'Заявка одобрена',
        'service_waiting_payment_message' => 'Ваша заявка «:service» одобрена — произведите оплату.',

        'service_payment_approved_title' => 'Оплата подтверждена',
        'service_payment_approved_message' => 'Оплата за «:service» успешно подтверждена.',

        'service_payment_rejected_title' => 'Оплата отклонена',
        'service_payment_rejected_message' => 'Чек оплаты был отклонён. Загрузите повторно',

        'service_approved_title' => 'Заявка одобрена',
        'service_approved_message' => 'Ваша заявка «:service» успешно выполнена.',

        'service_rejected_title' => 'Заявка отклонена',
        'service_rejected_message' => 'Ваша заявка «:service» отклонена. Причина: :reason',

        'service_cancelled_title' => 'Заявка отменена',
        'service_cancelled_message' => 'Ваша заявка «:service» отменена.',
        'service_type' => [
            'queue' => 'Очередь',
            'kazepi' => 'KazEPI',
            'uzepi' => 'UzEPI',
            'russia_queue' => 'Очередь в Россию',
            'insurance' => 'Страховка',
            'guarantee' => 'Гарантия',
            'bakat' => 'Бакат',
            'kazavtajuli' => 'Казавтажули',
        ],

        'queue_approved_waiting_payment_title' => 'Очередь подтверждена',
        'queue_approved_waiting_payment_message' => 'Необходимо загрузить чек оплаты',

        'queue_cancelled_title' => 'Очередь отменена',
        'queue_cancelled_message' => 'Ваша очередь была отменена',

        'queue_approved_payment' => 'Оплата подтверждена',
        'queue_approved_payment_message' => 'Ваш платеж успешно подтвержден',

        'queue_approved_payment_title' => 'Оплата подтверждена',

        'queue_rejected_payment_title' => 'Оплата отклонена',
        'queue_rejected_payment_message' => 'Чек оплаты был отклонен. Загрузите повторно',

        'queue_approved_title' => 'Очередь подтверждена',
        'queue_approved_message' => 'Ваша очередь успешно подтверждена',

        'queue_rejected_title' => 'Очередь отклонена',
        'queue_rejected_message' => 'Ваша очередь была отклонена',

        'kazepi_approved_waiting_payment_title' => 'KazEPI подтвержден',
        'kazepi_approved_waiting_payment_message' => 'Необходимо загрузить чек оплаты',

        'kazepi_cancelled_title' => 'KazEPI отменен',
        'kazepi_cancelled_message' => 'Ваша заявка KazEPI была отменена',

        'kazepi_approved_payment_title' => 'Оплата KazEPI подтверждена',
        'kazepi_approved_payment_message' => 'Платеж успешно подтвержден',

        'kazepi_rejected_payment_title' => 'Оплата KazEPI отклонена',
        'kazepi_rejected_payment_message' => 'Чек оплаты был отклонен',

        'kazepi_approved_title' => 'KazEPI подтвержден',
        'kazepi_approved_message' => 'Ваша заявка KazEPI успешно подтверждена',

        'kazepi_rejected_title' => 'KazEPI отклонен',
        'kazepi_rejected_message' => 'Ваша заявка KazEPI была отклонена',

        // Russian
        'support_chat_title' => 'Чат поддержки',
        'support_chat_message' => 'Вы получили новое сообщение от службы поддержки',

        'uzepi_approved_waiting_payment' => 'UZEPI одобрен',
        'uzepi_approved_waiting_payment_message' => 'Необходимо загрузить чек об оплате',

        'uzepi_cancelled' => 'UZEPI отменён',
        'uzepi_cancelled_message' => 'Ваша заявка UZEPI была отменена',

        'uzepi_approved_payment_title' => 'Оплата подтверждена',
        'uzepi_approved_payment_message' => 'Ваш платеж успешно подтверждён',

        'uzepi_rejected_payment_title' => 'Оплата отклонена',
        'uzepi_rejected_payment_message' => 'Чек об оплате был отклонён. Пожалуйста, загрузите его повторно',

        'uzepi_approved_title' => 'UZEPI одобрен',
        'uzepi_approved_message' => 'Ваша заявка UZEPI успешно одобрена',

        'uzepi_rejected_title' => 'UZEPI отклонён',
        'uzepi_rejected_message' => 'Ваша заявка UZEPI была отклонена',

        'guarantee_approved_waiting_payment_title' => 'Услуга оплаты одобрена',
        'guarantee_approved_waiting_payment_message' => 'Ваша заявка на услугу оплаты одобрена. Теперь вы можете произвести оплату.',

        'guarantee_cancelled_title' => 'Услуга оплаты отменена',
        'guarantee_cancelled_message' => 'Ваша заявка на услугу оплаты была отменена.',

        'guarantee_approved_title' => 'Услуга оплаты одобрена',
        'guarantee_approved_message' => 'Ваша заявка на услугу оплаты успешно одобрена.',

        'guarantee_rejected_title' => 'Услуга оплаты отклонена',
        'guarantee_rejected_message' => 'Ваша заявка на услугу оплаты была отклонена.',

        'insurance_approved_payment' => 'Страховой платеж подтвержден',
        'insurance_approved_payment_message' => 'Ваш страховой платеж успешно подтвержден.',

        'insurance_rejected_payment' => 'Страховой платеж отклонен',
        'insurance_rejected_payment_message' => 'Ваш страховой платеж был отклонен. Пожалуйста, попробуйте снова.',

        'insurance_approved' => 'Страховая услуга одобрена',
        'insurance_approved_message' => 'Ваша заявка на страховую услугу успешно одобрена.',

        'insurance_rejected' => 'Страховая услуга отклонена',
        'insurance_rejected_message' => 'Ваша заявка на страховую услугу была отклонена.',

        'russia_queue_approved_payment_title' => 'Платёж подтверждён',
        'russia_queue_approved_payment_message' => 'Ваш платёж за очередь в Россию успешно подтверждён.',

        'russia_queue_rejected_payment_title' => 'Платёж отклонён',
        'russia_queue_rejected_payment_message' => 'Ваш платёж за очередь в Россию был отклонён. Пожалуйста, проверьте данные и отправьте платёж повторно.',

        'russia_approved_queue_title' => 'Очередь в Россию одобрена',
        'russia_approved_queue_message' => 'Ваша заявка на очередь в Россию успешно одобрена.',

        'russia_rejected_queue_title' => 'Очередь в Россию отклонена',
        'russia_rejected_queue_message' => 'Ваша заявка на очередь в Россию была отклонена.',


        'bakat_approved_waiting_payment_title' => 'Заявка BAKAT одобрена',
        'bakat_approved_waiting_payment_message' => 'Необходимо загрузить чек об оплате',

        'kazavtajuli_approved_waiting_payment_title' => 'Заявка KAZAVTAJULI одобрена',
        'kazavtajuli_approved_waiting_payment_message' => 'Необходимо загрузить чек об оплате',

        'bakat_cancelled_title' => 'Заявка BAKAT отменена',
        'bakat_cancelled_message' => 'Ваша заявка BAKAT была отменена',

        'kazavtajuli_cancelled_title' => 'Заявка KAZAVTAJULI отменена',
        'kazavtajuli_cancelled_message' => 'Ваша заявка KAZAVTAJULI была отменена',

        'bakat_approved_payment_title' => 'Оплата BAKAT подтверждена',
        'bakat_approved_payment_message' => 'Ваш платеж успешно подтвержден',

        'kazavtajuli_approved_payment_title' => 'Оплата KAZAVTAJULI подтверждена',
        'kazavtajuli_approved_payment_message' => 'Ваш платеж успешно подтвержден',

        'bakat_rejected_payment_title' => 'Оплата BAKAT отклонена',
        'bakat_rejected_payment_message' => 'Чек оплаты отклонен. Пожалуйста, загрузите его повторно',

        'kazavtajuli_rejected_payment_title' => 'Оплата KAZAVTAJULI отклонена',
        'kazavtajuli_rejected_payment_message' => 'Чек оплаты отклонен. Пожалуйста, загрузите его повторно',

        'bakat_approved_title' => 'Заявка BAKAT одобрена',
        'bakat_approved_message' => 'Ваша заявка BAKAT успешно одобрена',

        'kazavtajuli_approved_title' => 'Заявка KAZAVTAJULI одобрена',
        'kazavtajuli_approved_message' => 'Ваша заявка KAZAVTAJULI успешно одобрена',

        'bakat_rejected_title' => 'Заявка BAKAT отклонена',
        'bakat_rejected_message' => 'Ваша заявка BAKAT была отклонена',

        'kazavtajuli_rejected_title' => 'Заявка KAZAVTAJULI отклонена',
        'kazavtajuli_rejected_message' => 'Ваша заявка KAZAVTAJULI была отклонена',

        'driver_profile' => [

            'driver_verified_title' => 'Профиль водителя подтверждён',
            'driver_verified_message' => 'Поздравляем! Ваш профиль водителя успешно подтверждён. Теперь вы можете пользоваться всеми доступными сервисами.',

            'driver_cancelled_title' => 'Профиль водителя отклонён',
            'driver_cancelled_message' => 'К сожалению, проверка вашего профиля водителя была отклонена. Причина: :reason. Пожалуйста, загрузите документы повторно.',

            'driver_tex_passport_approved_title' => 'Техпаспорт подтверждён',
            'driver_tex_passport_approved_message' => 'Поздравляем! Ваш технический паспорт успешно подтверждён.',

            'driver_tex_passport_cancelled_title' => 'Техпаспорт отклонён',
            'driver_tex_passport_cancelled_message' => 'К сожалению, ваш технический паспорт был отклонён. Причина: :reason. Пожалуйста, загрузите документ повторно.',
        ],

        'trip_declaration' => [

            'trip_declaration_approved_title' => 'Рейс подтверждён',
            'trip_declaration_approved_message' => 'Ваш рейс подтверждён. Номер вашего лотерейного билета: :ticket_code',

            'trip_declaration_rejected_title' => 'Рейс отклонён',
            'trip_declaration_rejected_message' => 'Данные вашего рейса отклонены. Причина: :reason',

        ],

    ],

    // documents a vacancy can require (App\Domain\Job\Enums\ApplicationDocumentType)
    'vacancy_document_type' => [
        'passport' => 'Паспорт / ID-карта',
        'driving_license' => 'Водительское удостоверение',
        'medical_certificate' => 'Медицинская справка',
        'criminal_record' => 'Справка о несудимости',
        'international_license' => 'Международное водительское удостоверение',
        'adr_certificate' => 'Свидетельство ДОПОГ (ADR)',
    ],

    // push notification categories (App\Domain\Notification\Enums\NotificationCategory)
    'notification_category' => [
        'cargo' => [
            'label' => 'Рейсы',
            'description' => 'Ответы на ваши заявки на разовые рейсы, назначение на рейс или снятие с него',
        ],
        'saved_search' => [
            'label' => 'Сохранённые поиски',
            'description' => 'Новое объявление о транспорте по вашему сохранённому поиску',
        ],
        'transport_offer' => [
            'label' => 'Объявления о транспорте',
            'description' => 'Запросы на ваши объявления, ответы на ваши запросы и отзывы',
        ],
        'service' => [
            'label' => 'Сервисы и оплата',
            'description' => 'Статус заявок на сервисы, подтверждение оплаты и готовые документы',
        ],
        'vacancy' => [
            'label' => 'Вакансии и работа',
            'description' => 'Этапы ваших откликов на вакансии, приглашения на собеседование и предложения о работе',
        ],
        'trip_declaration' => [
            'label' => 'Рейсы и розыгрыш',
            'description' => 'Подтверждение или отклонение декларации рейса, билеты розыгрыша',
        ],
        'account' => [
            'label' => 'Профиль и документы',
            'description' => 'Результат проверки профиля и документов',
        ],
        'chat' => [
            'label' => 'Сообщения чата',
            'description' => 'Новые сообщения в чате и ответы поддержки',
        ],
    ],
];
