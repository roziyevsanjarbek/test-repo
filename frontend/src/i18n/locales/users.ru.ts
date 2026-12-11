export default {
  "users": {
    "access": {
      "title": "Страницы",
      "package": "Пакет",
      "follow_default": "Стандартный пакет ({name})",
      "follow_default_short": "Стандартный пакет",
      "all_pages": "все страницы",
      "pages_count": "Страниц: {n}",
      "added": "Добавлена",
      "removed": "Убрана",
      "reset": "Как в пакете",
      "save": "Сохранить",
      "saved": "Страницы сохранены",
      "history": "История изменений",
      "no_history": "Изменений ещё не было",
      "system": "Система",
      "package_changed": "Пакет: {from} → {to}",
      "exceptions_changed": "Изменены отдельные настройки"
    },
    "tabs": {
      "drivers": "Водители",
      "carriers": "Перевозчики"
    },
    "kinds": {
      "driver": "Водитель",
      "carrier": "Перевозчик"
    },
    "driver_statuses": {
      "inprogress": "На проверке",
      "pending": "Документы неполные",
      "incomplete": "Регистрация не завершена",
      "rejected": "Отклонён",
      "completed": "Подтверждён"
    },
    "account_statuses": {
      "pending": "Ожидает",
      "approved": "Подтверждён",
      "rejected": "Отклонён"
    },
    "doc_statuses": {
      "pending": "Ожидает",
      "approved": "Принят",
      "rejected": "Отклонён"
    },
    "documents": {
      "passport": "Паспорт",
      "driving_license": "Водительское удостоверение",
      "tex_passport": "Техпаспорт",
      "company_license": "Лицензия компании"
    },
    "languages": {
      "uz": "O'zbekcha",
      "uz_cyrillic": "Ўзбекча",
      "ru": "Русский",
      "en": "English"
    },
    "all": "Все",
    "needs_decision": "Ждут решения",
    "total": "Всего: {n}",
    "unnamed": "Без имени",
    "not_found": "Не найдено",
    "no_access": "У вас нет доступа к этому разделу",
    "registered": "Регистрация: {date}",
    "rejected_because": "Причина отклонения",
    "approved_at": "Подтверждён: {date}",
    "no_rating": "Нет оценок",
    "online": "Онлайн",
    "no_location": "Нет локации",
    "on_map": "На карте",
    "pending_docs": "{n} ожидают",
    "search": {
      "drivers_pinfl": "ФИО, телефон, госномер, ID или ПИНФЛ",
      "drivers": "ФИО, телефон, госномер или ID",
      "carriers": "Компания, ИНН, email или город"
    },
    "columns": {
      "drivers": "Водитель",
      "carriers": "Перевозчик",
      "documents": "Документы",
      "status": "Статус",
      "updated": "Обновлён",
      "registered": "Регистрация"
    },
    "empty": {
      "title": "Ничего не найдено",
      "filtered": "Попробуйте изменить поиск.",
      "queue": "Очередь пуста, решений никто не ждёт.",
      "none": "В этом статусе никого нет."
    },
    "sections": {
      "profile": "Данные",
      "documents": "Документы",
      "company": "Компания",
      "account": "Аккаунт",
      "locations": "Филиалы",
      "contacts": "Контакты"
    },
    "modal": {
      "prev": "Предыдущий (←)",
      "next": "Следующий (→)",
      "keys": "по очереди",
      "open_profile": "Полный профиль",
      "approve_next": "Подтвердить и дальше →",
      "app_data": "Данные из приложения",
      "app_data_hint": "Сверьте с документом"
    },
    "pinfl": {
      "title": "ПИНФЛ",
      "column": "ПИНФЛ",
      "statuses": {
        "ocr_found": "Ждёт проверки",
        "ocr_failed": "Не распознан",
        "duplicate": "Дубликат",
        "confirmed": "Подтверждён",
        "none": "Не указан"
      },
      "sources": {
        "ocr": "Распознан с паспорта (OCR)",
        "admin": "Введён админом"
      },
      "confidence": {
        "high": "уверенность высокая",
        "medium": "уверенность средняя",
        "low": "уверенность низкая"
      },
      "masked_hint": "Чтобы видеть номер полностью, нужно право «ПИНФЛ водителя — Просмотр»",
      "check_digit": "Контрольная цифра не сошлась — сверьте с паспортом",
      "duplicate": "Этот ПИНФЛ уже у другого водителя:",
      "confirmed_at": "Подтверждён: {date}",
      "open_passport": "Открыть паспорт",
      "confirm": "Подтвердить",
      "enter": "Ввести",
      "edit": "Изменить",
      "save": "Сохранить",
      "cancel": "Отмена",
      "placeholder": "14 цифр",
      "empty": "ПИНФЛ пока нет. Введите его по паспорту.",
      "empty_readonly": "ПИНФЛ пока нет.",
      "ocr_failed_hint": "ПИНФЛ не удалось распознать с паспорта — введите его вручную.",
      "review_hint": "Сверьте с номером в паспорте и подтвердите.",
      "saved": "ПИНФЛ сохранён и подтверждён",
      "confirmed": "ПИНФЛ подтверждён"
    },
    "scan": {
      "title": "Сканер паспорта",
      "open": "Сканировать паспорт",
      "button": "Сканировать",
      "rescan": "Сканировать снова",
      "scanning": "Читаем паспорт…",
      "scanning_hint": "OCR обычно занимает 5–15 секунд",
      "not_found": "В паспорте не найдена MRZ (2 нижние строки). Нужен более чёткий и полный снимок.",
      "as_read": "Данные прочитаны из MRZ паспорта (нижние строки) — сверьте со снимком.",
      "meta": "{format} · {seconds} с · проверок пройдено: {ok}/{total}",
      "rotated": "снимок прочитан с поворотом {deg}°",
      "fields": {
        "surname": "Фамилия",
        "given_names": "Имя и отчество",
        "document_type": "Тип документа",
        "document_number": "Номер паспорта",
        "issuing_country": "Страна выдачи",
        "nationality": "Гражданство",
        "birth_date": "Дата рождения",
        "sex": "Пол",
        "expiry_date": "Действителен до",
        "personal_number": "ПИНФЛ"
      },
      "sexes": {
        "M": "Мужской",
        "F": "Женский"
      },
      "expired": "Просрочен",
      "valid": "Действителен",
      "checks_title": "Контрольные цифры",
      "checks": {
        "document_number": "Номер паспорта",
        "birth_date": "Дата рождения",
        "expiry_date": "Срок действия",
        "personal_number": "Личный номер",
        "composite": "Общая",
        "pinfl_birth_date": "ПИНФЛ ↔ дата рождения",
        "pinfl_sex": "ПИНФЛ ↔ пол",
        "pinfl_check_digit": "Последняя цифра ПИНФЛ"
      },
      "app_fio": "ФИО в приложении",
      "matches": "Совпадает с ПИНФЛ водителя",
      "differs": "Отличается от ПИНФЛ водителя",
      "none": "У водителя ещё нет ПИНФЛ",
      "apply": "Сохранить и подтвердить ПИНФЛ",
      "confirm_existing": "Подтвердить ПИНФЛ",
      "masked_apply": "Чтобы сохранить, нужно право видеть ПИНФЛ полностью",
      "mrz": "Строки MRZ",
      "pinfl_title": "ПИНФЛ"
    },
    "sheet": {
      "sections": {
        "overview": "Обзор",
        "documents": "Документы",
        "pinfl": "ПИНФЛ",
        "location": "Местоположение",
        "drivers": "Водители",
        "access": "Пакет и страницы",
        "employments": "Компании",
        "trips": "Рейсы",
        "applications": "Заявки",
        "history": "История",
        "vehicles": "Транспорт"
      },
      "approved": "подтверждено",
      "pending_n": "{n} на проверке",
      "reviews_n": "оценок: {n}",
      "location_known": "последняя точка",
      "updated": "Обновлено",
      "coordinates": "Координаты",
      "on_live_map": "На карте",
      "empty": {
        "employments": "Водитель ещё не работал ни в одной компании.",
        "trips": "Рейсов пока нет.",
        "applications": "Заявок пока нет.",
        "history": "Событий пока нет.",
        "employees": "В компании пока нет водителей.",
        "vehicles": "Транспорт пока не добавлен."
      },
      "length": {
        "less_month": "меньше месяца",
        "years": "{n} г.",
        "months": "{n} мес."
      },
      "until_now": "по сей день",
      "employment_statuses": {
        "active": "Работает",
        "paused": "Приостановлен",
        "ended": "Завершён",
        "terminated": "Уволен"
      },
      "employment_types": {
        "full_time": "Полная ставка",
        "part_time": "Неполная ставка",
        "contract": "Договор",
        "temporary": "Временно"
      },
      "termination_types": {
        "resigned": "По собственному желанию",
        "fired": "Уволен",
        "contract_expired": "Истёк договор",
        "mutual_agreement": "По соглашению сторон",
        "other": "Другая причина"
      },
      "trip_statuses": {
        "assigned": "Назначен",
        "accepted": "Принят",
        "started": "В пути",
        "completed": "Завершён",
        "cancelled": "Отменён"
      },
      "trip": {
        "cargo": "Груз",
        "loading": "Погрузка",
        "pay": "Оплата"
      },
      "application_kinds": {
        "vacancy": "Вакансия",
        "trip": "Рейс"
      },
      "application_statuses": {
        "pending": "Новая",
        "screening": "Отбор",
        "interview": "Собеседование",
        "documents": "Документы",
        "trial": "Стажировка",
        "offer": "Оффер",
        "hired": "Принят на работу",
        "rejected": "Отклонена",
        "withdrawn": "Отозвана",
        "reserve": "В резерве",
        "accepted": "Принята"
      },
      "history": {
        "registered": "Зарегистрировался",
        "document_uploaded": "Загружен документ: {document}",
        "document_approved": "Подтверждён документ: {document}",
        "document_rejected": "Отклонён документ: {document}",
        "pinfl_confirmed": "ПИНФЛ подтверждён",
        "employment_started": "Начал работать в {carrier}",
        "employment_ended": "Ушёл из {carrier}",
        "application_step": "Заявка «{title}»: {status}",
        "trip_assigned": "Назначен рейс: {title}",
        "trip_completed": "Рейс завершён: {title}",
        "trip_cancelled": "Рейс отменён: {title}",
        "by": "кем: {name}"
      },
      "employees": {
        "working": "Работают",
        "gone": "Ушли"
      },
      "vehicles": {
        "driven": "С водителем",
        "free": "Свободны",
        "no_driver": "Водитель не назначен",
        "in_fleet": "в парке"
      },
      "vehicle_statuses": {
        "active": "Активен",
        "inactive": "Неактивен",
        "repair": "В ремонте",
        "sold": "Продан"
      },
      "carrier_history": {
        "registered": "Зарегистрировалась",
        "approved": "Подтверждена",
        "access_changed": "Изменены страницы",
        "package_set": "Назначен пакет «{package}»",
        "employee_hired": "Принят на работу: {driver}",
        "employee_left": "Уволился: {driver}",
        "vehicle_added": "Добавлен транспорт: {plate}"
      }
    },
    "page": {
      "vehicle": "Транспорт",
      "offline": "Офлайн",
      "now": "Сейчас",
      "doc_state": "Состояние документов",
      "vehicles": "Транспорт",
      "employees": "Сотрудники",
      "verified": "Подтверждён"
    },
    "fields": {
      "fio": "Ф.И.О.",
      "registered_at": "Зарегистрирован",
      "company": "Компания",
      "phone": "Телефон",
      "plate": "Госномер",
      "rating": "Рейтинг",
      "language": "Язык приложения",
      "last_login": "Последний вход",
      "location": "Последняя локация",
      "tin": "ИНН",
      "inn": "ИНН",
      "state_incorporated": "Место регистрации",
      "business_started": "Начало деятельности",
      "fleet": "Транспорт и сотрудники",
      "website": "Сайт",
      "email": "Email",
      "username": "Логин",
      "type": "Тип",
      "address": "Адрес",
      "contact_person": "Контактное лицо",
      "contact_phone": "Телефон контактного лица",
      "contacts": "Контакты"
    },
    "actions": {
      "approve": "Подтвердить",
      "reject": "Отклонить",
      "revoke": "Отозвать подтверждение",
      "incomplete": "Отметить как незавершённую"
    },
    "done": {
      "approve": "Подтверждено",
      "reject": "Отклонено",
      "incomplete": "Отмечено"
    },
    "reject": {
      "label": "Причина",
      "placeholder": "Например: фото техпаспорта размыто, загрузите заново",
      "required": "Укажите причину",
      "submit": "Отклонить"
    },
    "driver": {
      "waiting_review": "Все документы загружены и ждут вашей проверки.",
      "approve_title": "Подтвердить водителя",
      "approve_text": "Ожидающие документы будут приняты, и водитель сможет подавать заявки на услуги.",
      "reject_title": "Отклонить документы",
      "reject_text": "Ожидающие документы будут отклонены. Водитель получит причину в push-уведомлении и загрузит документы заново.",
      "incomplete_text": "Водитель будет отмечен как не завершивший регистрацию.",
      "no_documents": "Водитель ещё не загрузил документы.",
      "missing": "Не хватает"
    },
    "account": {
      "approve_text": "Аккаунт будет подтверждён и получит полный доступ к платформе.",
      "reject_text": "Укажите причину. Она сохранится в карточке аккаунта.",
      "revoke_title": "Отозвать подтверждение"
    },
    "carrier": {
      "approve_title": "Подтвердить перевозчика",
      "reject_title": "Отклонить перевозчика",
      "fleet": "{vehicles} ед. транспорта, {employees} сотрудников",
      "primary": "Основной",
      "no_locations": "Филиалы не указаны."
    },
    "map": {
      "drivers": "водителей",
      "any_status": "Любой статус",
      "auto_refresh": "Обновляется каждые 30 секунд",
      "since": {
        "hour": "1 час",
        "day": "24 часа",
        "week": "7 дней",
        "all": "Все"
      },
      "empty_title": "Никого не найдено",
      "empty_text": "За этот период никто не присылал локацию. Выберите период шире.",
      "no_key_title": "Ключ Google Maps не настроен",
      "no_key_text": "Чтобы показать карту, добавьте ключ в frontend/.env и перезапустите dev-сервер. Список слева работает и без карты.",
      "load_failed": "Не удалось загрузить карту Google. Проверьте ключ и его ограничения.",
      "fit_all": "Показать всех",
      "seen": "Последняя локация",
      "open_card": "Открыть карточку",
      "live": {
        "title": "Живая карта",
        "subtitle": "Машины, присылавшие координаты за последние 7 дней",
        "updated": "обновлено {time}",
        "online": "онлайн",
        "today": "активны сегодня",
        "total": "всего",
        "fullscreen": "Во весь экран",
        "exit_fullscreen": "Выйти",
        "open_map": "Открыть карту",
        "profile": "Открыть профиль",
        "empty": "За последние 7 дней ни одна машина не присылала координаты",
        "failed": "Не удалось загрузить координаты, повторим чуть позже"
      }
    },
    "route": {
      "title": "Маршрут за день",
      "open": "Маршрут",
      "pick_driver": "Другой водитель: ФИО, номер или телефон",
      "weekdays": "Пн,Вт,Ср,Чт,Пт,Сб,Вс",
      "prev_month": "Предыдущий месяц",
      "next_month": "Следующий месяц",
      "prev_day": "Предыдущий день",
      "next_day": "Следующий день",
      "today": "сегодня",
      "legend_days": "Точка — в этот день есть данные",
      "points_n": "{n} точек",
      "distance": "Пройдено",
      "km": "{n} км",
      "active": "Первый – последний сигнал",
      "stops": "Остановки",
      "points": "Точки",
      "stops_title": "Где стоял",
      "no_stops": "В этот день не стоял дольше 15 минут",
      "empty_title": "За этот день нет данных",
      "empty_text": "Водитель не присылал координаты в этот день. Выберите день, отмеченный точкой.",
      "go_nearest": "Перейти к {date}",
      "start": "Начало",
      "end": "Последняя точка",
      "stop": "Остановка",
      "play": "Воспроизвести",
      "pause": "Пауза",
      "speed": "Скорость",
      "min": "{m} мин",
      "h_min": "{h} ч {m} мин"
    }
  },
  "carrier_packages": {
    "title": "Пакеты перевозчиков",
    "subtitle": "Пакет определяет, какие страницы видны в панели перевозчика. В карточке перевозчика можно отдельно добавить или убрать страницы.",
    "add": "Добавить пакет",
    "new_title": "Новый пакет",
    "edit_title": "Редактирование пакета",
    "fields": {
      "name": "Название",
      "description": "Описание",
      "features": "Страницы",
      "is_default": "Стандартный пакет"
    },
    "default_tag": "Стандартный",
    "default_hint": "Его получает каждый новый одобренный перевозчик. Перевозчики без пакета тоже видят его страницы.",
    "default_locked": "Снять отметку нельзя: сделайте стандартным другой пакет.",
    "carriers_count": "Перевозчиков: {n}",
    "pages_count": "{n} из {total} страниц",
    "empty": "Пакетов пока нет",
    "select_all": "Все",
    "clear_all": "Очистить",
    "delete_title": "Удаление пакета",
    "delete_text": "«{name}» будет удалён. Его перевозчики перейдут на стандартный пакет.",
    "done": {
      "created": "Пакет добавлен",
      "updated": "Пакет сохранён",
      "deleted": "Пакет удалён",
      "access_saved": "Страницы сохранены"
    },
    "errors": {
      "default_required": "У стандартного пакета нельзя снять отметку: сделайте стандартным другой пакет.",
      "default_delete": "Стандартный пакет удалить нельзя."
    },
    "validation": {
      "name_required": "Введите название пакета",
      "name_max": "Название не длиннее 100 символов",
      "description_max": "Описание не длиннее 255 символов",
      "unknown_feature": "Неизвестная страница",
      "package_missing": "Такого пакета нет"
    }
  },
  "response": {
    "driver": {
      "pinfl": {
        "invalid": "Неверный ПИНФЛ: нужно 14 цифр и реальная дата рождения",
        "taken": "Этот ПИНФЛ уже у другого водителя",
        "nothing_to_confirm": "Нет ПИНФЛ для подтверждения",
        "scan_failed": "Не удалось прочитать паспорт (ошибка OCR). Возможно, файл повреждён."
      }
    }
  }
}
