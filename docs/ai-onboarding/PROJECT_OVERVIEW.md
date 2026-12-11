# IziDriver Backend — Loyiha xaritasi (Claude uchun)

> **Bu faylning maqsadi:** Har safar shu loyihaga yangi Claude sessiya (hatto boshqa Claude/Anthropic akkountidan) kirganda, ushbu bitta faylni bir marta o'qib, butun loyihani — modullarni, ma'lumot modellarini, biznes qoidalarini, arxitektura naqshlarini va foydalanuvchi ishlash uslubini — to'liq tushunib olishi kerak. Kod o'zgarganda bu faylni ham yangilab turish kerak (ayniqsa yangi modul qo'shilsa yoki katta refaktor bo'lsa).

## 1. Loyiha haqida umumiy ma'lumot

**IziDriver Backend** — yuk tashish/logistika sohasi uchun mobil ilova va admin panel backendi. Laravel 12 (PHP 8.3+) da yozilgan REST API.

- **Stack:** Laravel 12, MySQL, Laravel Sanctum (token auth, har bir rol uchun alohida guard), Pusher (real-time broadcasting — chat, statuslar), Spatie Laravel Permission (admin uchun rol/ruxsatlar), Telegram Bot integratsiyasi (OTP va bildirishnomalar uchun), Expo Push (mobil push notification).
- **Kod tashkil etilishi — aralash naqsh, buni bilish MUHIM:**
  - `app/Domain/<ModuleName>/` — yangi, "to'g'ri" domain-driven modullar (masalan `Domain/TruckMarket`, `Domain/Service`, `Domain/Wallet`, `Domain/Carrier`, `Domain/Employee`, `Domain/Job`, `Domain/Attachments`). Har birida odatda o'z ichida `Models/`, `Actions/`, va h.k. bo'ladi.
  - `app/Models/`, `app/Actions/<Module>/`, `app/Services/<Module>/`, `app/Repositories/<Module>/`, `app/Http/Controllers/<Module>/` — eski, "klassik Laravel" joylashuv (masalan LogiHub, TruckFlow ko'p qismi, eski Service modellari).
  - **Ikkalasi ham bir vaqtda ishlab turibdi** — loyiha asta-sekin eskisidan domain-driven arxitekturaga o'tmoqda, lekin eski qism o'chirilmagan, chunki productionda ishlatilyapti. Quyida har bir modulda qaysi turdan ekanini alohida ko'rsatib o'taman.
- **Routes:** `routes/api.php` boshqa fayllarni include qiladi — `routes/api/**/*.php` va `routes/HH/api.php` (job-board, pastda tushuntiriladi). Har bir fayl odatda bitta modulga yoki bitta rolga tegishli.
- **Mavjud batafsil hujjatlar** (`docs/api/`, `docs/architecture/`) — bu fayl ularning **xaritasi/kirish nuqtasi**, ularni almashtirmaydi. Chuqur ishlash kerak bo'lsa, tegishli faylni albatta oching (ro'yxati 9-bo'limda).

## 2. Foydalanuvchi rollari (3 ta mustaqil auth guard)

Bu loyihada **yagona `users` jadvali yo'q** — har bir rol o'zining alohida Eloquent modeli, jadvali va Sanctum guardiga ega. Bir roldagi token boshqa rolda ishlamaydi.

> **Tarixiy eslatma (2026-11-17):** `client` roli (yuk egasi, `App\Domain\Client`) va u bilan birga platformadagi **yuk bozori** (Cargo, takliflar) **butunlay olib tashlandi** — kod, guard, admin bo'limi, ma'lumotlar. Client ilovasi alohida mahsulot. Serverdagi bazani tozalash: `docs/deploy/2026-11-17-remove-client-and-cargo.sql`. Eski hujjat/izohda "client" yoki "Cargo marketplace" uchrasa — bu tarix.
>
> **Tarixiy eslatma:** bundan oldin bu yerda beshinchi rol — `organization` (`App\Models\Organization`) — ham bor edi, Client bilan deyarli bir xil maqsadga xizmat qiluvchi, lekin butunlay alohida model/jadval/guard. U va unga bog'liq eski LogiHub Cargo tizimi (Organization → Driver, `App\Models\Cargo`) **butunlay olib tashlandi** (kod ham, deyarli bo'sh jadvallar ham; faqat migratsiya fayllari o'chirildi, mavjud DB jadvallari tegilmagan holda qoldi). Eski hujjatlarda yoki kod izohlarida "Organization" so'ziga duch kelsangiz — bu endi tarixiy izoh, faol kod emas.

| Rol (guard) | Model | Nima uchun kerak |
|---|---|---|
| `driver` | `App\Models\Driver` | Asosiy mobil-ilova foydalanuvchisi — haydovchi. Cargo tashiydi, status yuboradi, hamyoni bor, TruckFlow/raffle'da ishtirok etadi, TruckMarket'da moshina sotadi, Carrier'ga Employee sifatida ishlashi yoki bir martalik reysga ariza berishi mumkin. Telefon+SMS OTP orqali kiradi (`App\Models\SmsVerification`), shuningdek PIN-kod bilan tezkor kirish (`DriverPin`/`PinReset`). |
| `carrier` | `App\Domain\Carrier\Models\Carrier` | Tashuvchi kompaniya (avtopark egasi). O'z Employee'lari (`Employee` — Carrier+Driver bog'lovchi yozuv), vehicle'lari, ish o'rinlari (Vacancy/HH bo'limi), TruckMarket listinglari, hamyoni bor. Email/parol bilan ro'yxatdan o'tadi, admin tasdiqlaydi. |
| `admin` | `App\Models\Admin` | Ichki xodim. Spatie role/permission; `is_super_admin=true` bo'lsa barcha tekshiruvlarni chetlab o'tadi. Telegram ID orqali bildirishnoma oladi (yangi chat xabari, driver tasdiqlash va h.k.). |

Qo'shimcha: `App\Domain\Employee` — auth guard emas, balki Carrier↔Driver ish munosabatini yozadigan model (`EmployeeStatus`, `TerminationType`, `PayPeriod`, Vacancy/VacancyApplication bilan bog'liq).

**Middleware bilan rol ajratish:** har route guruhi `auth:driver`, `auth:carrier`, `auth:admin` dan foydalanadi; qo'shimcha gate'lar: Spatie `role`/`permission` (admin uchun), `scraper.auth` (tashqi scraper uchun maxsus), va h.k.

**Auth oqimlari:**
- Driver: telefon raqam + SMS OTP (`POST auth/check-phone` → `POST auth/verify-login`), yoki Telegram bot orqali kod yuborish; alohida PIN-reset oqimi bor.
- Carrier: email(yoki telefon)+parol bilan ro'yxatdan o'tish/kirish, o'z Sanctum tokenini oladi.
- Admin: `POST auth/admin/login` (email+parol).
- Telegram: `AuthController::telegramWebhook` / `TelegramWebhookController` / `AdminTelegramController` — driver OTP yetkazish va admin chat bildirishnomalari uchun ishlatiladi (`OperatorTelegram`, `TelegramSession` modellari).

**Umumiy lookup ma'lumotlar** (chuqur mantiqsiz, faqat FK manba): `City`, `Country`, `Region`, `State`, `Subregion`, `Currency`, `TransportType`. Fayl/rasm biriktirish uchun ikkita alohida mexanizm bor: `App\Domain\Attachments\Attachment` (umumiy, polymorphic — admin/carrier avatar va h.k. uchun) va cargo/driverga xos alohida modellar (`UploadFile`, `DriverFile`, `CargoDocument`) — bir-birini almashtirmaydi, kontekstiga qarab tanlanadi.

## 3. Reyslar va bir martalik ishlar (`App\Domain\Cargo`)

**Platformada yuk joylanmaydi.** Yuk bozori (Cargo, CargoOffer, client tracking, ommaviy yuk dashboardi) 2026-11-17 da olib tashlandi. Yagona yuklar — **EGS yuklari** (Zanjeer CRM, `GET carrier/egs-loads`, `carrier/egs-loads/map`; `app/Services/Load`, `app/Repositories/Load`, token `.env` dagi `ZANJEER_API_TOKEN`). Namespace nomi (`Cargo`) va jadval nomlari (`cargo_*`) tarixiy sabab bilan qolgan.

- **Bir martalik ish** (`CargoTripJob`, `cargo_trip_jobs`): Carrier platformadan tashqarida topgan reysga haydovchi qidiradi (draft→published→closed/cancelled). Marshrut `from_location_id`/`to_location_id` (`Location`), `cargo_name`, `weight`, `loading_at` — shu jadvalda. Driver ariza beradi (`CargoTripApplication`: pending→accepted/rejected/withdrawn/lost). Carrier qabul qilsa — **reys** yaratiladi.
- **Reys** (`CargoAssignment`, `cargo_assignments`; majburiy `cargo_trip_job_id`): `CargoAssignmentStatus` assigned→accepted→started→completed / cancelled. Bitta haydovchida bir vaqtda faqat bitta faol reys (`CargoAssignmentRepository::hasActiveAssignment`). Carrier haydovchini o'z xodimiga almashtira oladi (`AssignDriverToCargoAction` — eski qatorni yopib yangisini yaratadi).
- **Tracking:** `CargoOperationalStatus` zanjiri (`next()` qoidasi, `UpdateCargoOperationalStatusAction`), tarix `cargo_status_logs` (`CargoStatusHistory`, `cargo_assignment_id` bo'yicha). `documents_collected` qadami bor, lekin fayl qabul qilmaydi. GPS: `UpdateDriverLocationAction` → `driver_locations`.
- **Bildirishnomalar:** `CargoNotifier` — faqat bir martalik ish hodisalari (ariza keldi/qaytarildi/qabul/rad/boshqasi tanlandi, ish bekor, haydovchi almashdi, har bir qadam → carrier); `notifiable` = `cargo_trip_job`.
- **Baholar:** reys tugagach driver ↔ carrier (`CreateCargoAssignmentReviewAction`).
- Route: `routes/api/driver-cargo.php` (`driver/marketplace/{assignments,location,trip-jobs,trip-job-applications}*`), `routes/api/carrier-cargo.php` (`carrier/{egs-loads,assignments,trip-jobs}*`). Controllerlar `app/Http/Controllers/Api/{Driver,Carrier}/Cargo/*`.
- **Gotcha:** `CargoTripJob::transportType()` `App\Domain\Job\Models\TransportType`ga ishora qiladi — umumiy `App\Models\TransportType`dan alohida klass, bir xil `transport_types` jadval.

Batafsil: `docs/api/cargo-trip-jobs.md`, mobil uchun o'zgarishlar `docs/api/client-cargo-removal-mobile.md`.

## 4. LogiHub — TransportOffer va SavedSearch

- **TransportOffer** (`app/Models/TransportOffer.php`): Driver yoki Carrier (`postable` morph) "menda falon sanada, falon yo'nalishda bo'sh joy bor" deb e'lon beradi (yo'nalish, sig'im, narx, transport turi, `status` default `active`). Ko'rish: `GET transport-offers/browse` (`auth:driver,carrier`).
- **TransportOfferRequest:** avval client yuborardi; endi bu yerda **yuborish endpointi yo'q** — so'rovlar keyinchalik boshqa ilovadan API orqali keladi (`requester` morph; repository'dagi `findForRequester`/`paginateForRequester` shu uchun saqlangan). E'lon egasi: ro'yxat, accept/reject/complete, baho.
- **TransportOfferRequest status oqimi** (`TransportOfferRequestStatus` enum): `pending → accepted → completed`, yoki `pending → rejected/withdrawn/expired`. Yakuniy holatdan qaytib bo'lmaydi (`isFinal()`).
- Actions: `app/Actions/LogiHub/Transport/{Accept,Reject,Complete}TransportOfferRequestAction`, `CreateTransportOfferRequestReviewAction` (yakunlangach baho qoldirish — Reviews moduliga ulanadi). Service/Repo: `TransportOfferService`, `TransportOfferRepository`, `TransportOfferRequestRepository`. Faqat `active` statusdagi offer'ni egasi tahrirlashi/o'chirishi mumkin.
- Route: `apiResource('transport-offers', ...)` + browse/contact + `transport-offer-requests` (index/accept/reject/complete/reviews), hammasi `auth:driver,carrier`.
- **SavedSearch** (`app/Models/SavedSearch.php`): Driver (`postable` morph) qidiruv filtrini saqlaydi (`search_type`: faqat `transport_offer`, shahar, JSON `filters`, `notify_push`/`notify_telegram`). Yangi TransportOffer yaratilganda `TransportOfferObserver` → `NotifyMatchingSavedSearchesJob` navbatga qo'yiladi → mos keladigan barcha `SavedSearch`larni tekshiradi (mos kelish logikasi model ichida, `matchesTransportOffer()`) → har mos kelgan uchun `SendSavedSearchMatchNotificationJob` push/Telegram yuboradi. **Diqqat:** bu faqat yaratilish paytida bir martalik tekshiruv — davriy qayta-skanerlash yo'q. `matchesCargo()` `App\Domain\Cargo\Models\Cargo`ga ishora qiladi (narx uchun `final_price ?? initial_price`) — eski `App\Models\Cargo`ga emas.

Batafsil: `docs/api/transport-offer.md`.

## 5. TruckFlow — driver tasdiqlash, Trip Declaration va sovg'ali o'yin (raffle)

Bu yerda ikki alohida narsa aralashib ketishi mumkin, ajratib tushunish kerak:

1. **Driver hujjat tasdiqlash** (`DriverFile`: passport/driving_license/tex_passport, `status` pending/approved/rejected) → admin tasdiqlaydi (`AdminDriverVerificationService`) → `Driver.is_verified`: `incomplete → pending → completed` (yoki `rejected`). Bu — ishonchli driver bo'lish bosqichi.
2. **Trip Declaration → Raffle Ticket (aslida "sovg'ali o'yin" shu yerda ishlaydi):** Tasdiqlangan driver har reysi uchun `TripDeclaration` yuboradi (yo'nalish, davlat raqami, tirkama raqami, CMR fayli, tushirish sanasi). Admin uni tasdiqlaydi/rad etadi (`Approve/RejectTripDeclaration` action, `TripDeclarationStatus`: pending→approved/rejected/cancelled, har o'zgarish `TripDeclarationHistory`ga yoziladi). **Trip Declaration tasdiqlansa, avtomatik ravishda `RaffleTicket` yaratiladi** (`RaffleTicketService::createForTrip`, kod format `EGS-{yil}-{id}`) — hozir ochiq (`Open`) `RafflePeriod`ga bog'lanadi. Bu chipta — sovg'a lotereyasidagi ishtirok huquqi.
   - `RafflePeriod` holatlari: `Draft → Open → Closed → Drawn`. Admin davrni ochadi/yopadi, keyin g'olib chiptalarni belgilaydi (`mark-winner`).
   - Driver: `GET driver/raffle-tickets`, `GET driver/raffle-tickets/{id}/qr-code`. Admin: davr CRUD, `admin/raffle-tickets/verify/{code}` (chiptani tekshirish).
   - Chipta yaratish faqat ochiq davr bo'lsa ishlaydi (`no_open_period` xatosi), va bir reysga bitta chipta (unique constraint + idempotent tekshiruv).
3. **Kazepi / Uzepi / Guarantee / Insurance / Queue / RussiaQueue / BakatKazavtajuliService** — bular TruckFlow yoki raffle bilan **bog'liq emas**. Bular chegara/bojxona bilan bog'liq **eski, alohida-alohida "xizmat" (service) modellar** (har biri o'z jadvali, `ServiceFile`+`ServiceHistory` bilan): Kazepi=Qozog'iston bojxona deklaratsiyasi xizmati, Uzepi=O'zbekiston versiyasi, Guarantee=bojxona kafolat xizmati, Insurance=sug'urta, Queue="chegarada navbatni tezlashtirish" pullik xizmati, RussiaQueue=Rossiya uchun xuddi shunday, Bakat/Kazavtajuli=yana ikkita chegara xizmati birlashtirilgan model. Bu yettita model hozir **"Services" bo'limi bilan unifikatsiya jarayonida** (7-bo'limga qarang) — eski kod hali productionda ishlayapti, o'chirilmagan.
4. **DriverPin / PinReset** — TruckFlow bilan aloqasi yo'q, bu driverning tezkor PIN-kod bilan kirish xavfsizlik funksiyasi (`pin_hash`, urinishlar soni, bloklash, unutilganda reset kodi).

Fayllar: Actions `app/Actions/TruckFlow/{Approve,Reject}TripDeclaration.php`; Services `app/Services/TruckFlow/{TripDeclarationService,RafflePeriodService,RaffleTicketService}.php`; Repos `app/Repositories/TruckFlow/*` (+ `Contracts/TruckFlow/*`); Export `TripDeclarationsExport.php`; Routes: `routes/api/TruckFlow/{admin-truckflow,driver-truckflow,truckflow-shared}.php`.

## 6. TruckMarket — barcha rollar uchun moshina sotish

- Model: `App\Domain\TruckMarket\Models\TruckListing` (yangi, `app/Domain/TruckMarket/` — to'liq domain-driven). `seller` polymorphic — **Driver yoki Carrier** (Admin hech qachon sotuvchi bo'la olmaydi). Asosiy maydonlar + 8 ta `hasOne` texnik bo'lim (dvigatel, uzatma qutisi, o'q, tormoz, elektronika, yoqilg'i tizimi, kabina, avariya tarixi) + `hasMany` shina/podveska/texxizmat yozuvlari/nuqsonlar/media/hujjatlar.
- **Status** (`ListingStatus`, qiymatlar o'zbekcha): `qoralama (DRAFT) → faol (ACTIVE) → sotilgan (SOLD) / arxivlangan (ARCHIVED)`, va `moderatsiyada (IN_MODERATION)`. Faqat `ACTIVE` ommaviy ko'rinadi.
- **Sifat ko'rsatkichlari — o'zi to'ldirib bo'lmaydi, faqat action orqali:** `completeness_percent` (`RecalculateCompletenessAction` — 40 ball asos + har ixtiyoriy bo'lim uchun 5 ball) va `trust_score` (`RecalculateTrustScoreAction` — faqat tasdiqlangan faktlar: VIN tasdiqlangan, tarix oshkor qilingan, diagnostika, hujjatlar, ≥5 media, 100% to'liqlik).
- Route: `routes/api/TruckMarket/truck-market.php` — hammaga ochiq `GET /truck-listings` (browse), har rol uchun `{guard}/truck-listings` (CRUD+publish/sold/archive+bo'lim/media/hujjat sub-resurslar); `admin-truck-market.php` — admin index/show/approve/reject + hujjatdagi maxfiy ma'lumotni "redaction" qilish.
- **MUHIM: "listing reports" (shikoyat/moderatsiya) funksiyasi HALI YOZILMAGAN.** `docs/architecture/truck-listing-reports.md` faqat **taklif/reja hujjati** — kodda yo'q. `IN_MODERATION` holati hozircha "o'lik" holat — hech narsa listing'ni shu holatga o'tkazmaydi. Agar foydalanuvchi "shikoyat funksiyasini qo'sh" desa, bu — yangi funksiya, mavjud kodni tuzatish emas.

Batafsil: `docs/architecture/truck-marketplace.md`, `docs/architecture/truck-marketplace-mobile-flow.md`, `docs/architecture/truck-listing-reports.md` (reja), `docs/api/truck-marketplace.md`.

## 7. Wallet, Services (yangi unifikatsiya) va Reviews

- **Wallet** (`app/Domain/Wallet/`, yangi domain qatlam): har bir actor (Driver/Carrier) uchun polymorphic `Wallet` (denormallashgan `balance`) + o'zgarmas `WalletTransaction` jurnali (CREDIT/DEBIT, source: MANUAL/PAYME/CLICK). Balans **faqat** DB tranzaksiya ichida, jurnal yozuvi bilan birga o'zgaradi. Hozircha yagona kredit yo'li — admin qo'lda to'ldirishi (`TopUpWalletAction`, `/admin/actors/{type}/{id}/wallet/top-up`); yagona debet yo'li — Service uchun hamyondan to'lash. Payme/Click hali **kod yo'q**, faqat enum sifatida zaxirada.
- **Services — hozir ikki qatlam bir vaqtda mavjud:**
  - *Eski qatlam* (o'zgartirilmagan, hali ishlaydi): yuqorida aytilgan 7 ta alohida model (Queue, Kazepi, Uzepi, RussiaQueue, Insurance, Guarantee, BakatKazavtajuliService), har biri o'z repository/controller/route to'plami bilan (`app/Repositories/Service`, `app/Services/Service`, `routes/api/service.php` eski qismi).
  - *Yangi qatlam* (`app/Domain/Service/`, docs: `docs/architecture/services-redesign.md`): bitta `Service` modeli/jadvali + `ServiceType` enum (queue/kazepi/uzepi/russia_queue/insurance/guarantee/bakat/kazavtajuli — 8 qiymat) + umumiy `ServiceStatus` holat mashinasi: `pending_review → waiting_payment → payment_uploaded/payment_rejected → payment_approved → approved/rejected/cancelled`. Turga xos farqlar (kerakli hujjatlar, narxlash) endi `ServiceType` metodlarida, alohida kodda emas; qo'shimcha maydonlar `details` JSON ustunida. Actions: `CreateServiceRequestAction`, `UploadServicePaymentAction`, `SetWaitingPaymentAction`, `Approve/RejectPaymentAction`, `Approve/Reject/CancelServiceAction`, `PayServiceFromWalletAction` (hamyondan to'lasa, to'g'ridan-to'g'ri `payment_approved`ga o'tadi — chek tekshirish shart emas, ichki mablag' ishonchli hisoblanadi), `RecordServiceStatusChangeAction` (tarixga yoziladi — eski kodda bu joyda bug bor edi: tarix qatori `update()` bilan ustidan yozilardi, yangisida to'g'ri append qilinadi). Yangi route'lar: `driver/services/{type}`, `admin/services/{type}` — 2 ta controller eski 14 tasini almashtiradi.
  - **Bu — ma'lumotlar migratsiyasi EMAS.** Eski jadvaldagi yozuvlar/route/controller **abadiy** ishlab turadi (agar alohida migratsiya vazifasi bajarilmasa). Yangi funksiya so'ralsa, avval qaysi qatlamga tegishli ekanini aniqlash kerak.
  - Payme integratsiyasi (`services-redesign.md` §5) — **faqat yozma taklif, kod yo'q** (merchant checkout + JSON-RPC webhook).
- **Reviews** (`app/Models/Review.php`): to'liq polymorphic reyting tizimi — `reviewer` (baholovchi) `reviewee`ni (baholanuvchi) baholaydi, ixtiyoriy `reviewable` konteksti bilan (masalan qaysi `TransportOfferRequest` doirasida). Driver/Carrier/Admin ishlatadi. Alohida "review yaratish" endpointi yo'q — har modul (`TransportOfferRequestController`, reys `AssignmentController`lari, Employee/Employer controllerlar) o'zi ichidan yaratadi. Yagona umumiy o'qish endpointi: `GET /reviews` (`reviewee_type`+`reviewee_id` bo'yicha, jamlangan reyting bilan).

Batafsil: `docs/architecture/services-redesign.md`, `docs/api/services-wallet-frontend.md`.

## 8. Chat, FuelStation, Checkpoint va Job/HH (foydalanuvchi tilga olmagan, lekin mavjud modul)

### Chat
- 3 rol (Driver, Admin, Carrier) o'zaro yozishishi mumkin. `Conversation` (private/group) + `ConversationParticipant` (polymorphic) + `Message` (matn/rasm/audio/lokatsiya/tizim xabari, reply, soft-delete, tahrirlash) + `MessageRead` (o'qilganlik belgisi).
- Admin uchun maxsus rol: har qanday admin egasiz driver-support chatini "o'ziniki qilib olishi" mumkin (birinchi qo'shilgan admin egasi bo'lib qoladi).
- Real-time: Laravel Broadcasting (Pusher), `routes/channels.php` — `support.{conversationId}`, `{admin|driver|carrier}.{id}` shaxsiy kanallar. Push: `SendsExpoChatPush` trait + `NotifyChatParticipantsJob` (Expo Push, mute holatini hisobga oladi).
- Servis/repo: `App\Services\Chat\ChatService` (biznes logika) → `App\Repositories\Chat\ChatRepository`. Route: `routes/api/chat.php` (`auth:driver,admin,carrier`).

### FuelStation
- `FuelStation`+`FuelStationFuelType` — OpenStreetMap'dan sinxronlangan (~47 ming stansiya), **auth talab qilmaydi, faqat o'qish**. `GET /fuel-stations` (filtr: country/fuel_type, lat/lng bo'yicha masofa saralash) va `GET /fuel-stations/map` (viewport/bbox + server-side klasterlash, xarita zoom qilinganda qayta chaqiriladi). Provider `FuelStationProviderInterface` orqali almashtiriladigan qilib yozilgan (hozir OSM).

### Checkpoint (chegara nazorat postlari)
- `Checkpoint` (post joylashuvi) + `QueueRecord` (`plate_number`, sana/vaqt oralig'i, `status`: `in_queue/passed/canceled`) — **foydalanuvchi o'zi kiritmaydi, tashqi scraper skript orqali keladi** (`POST /checkpoints/queue-records`, maxsus `scraper.auth` middleware). `GET /checkpoints/statistics` — ochiq statistika endpointi. **Diqqat:** yuqoridagi `Queue`/`RussiaQueue` modellari (7-bo'limdagi eski Service qatlami) bilan **aralashtirmang** — nomi o'xshash, lekin butunlay boshqa narsa: u yerda driver pullik xizmat so'raydi, bu yerda esa haqiqiy chegara navbati statistikasi (moshina soni) ko'rsatiladi.

### Job / "HH" (`routes/HH/api.php`, `app/Domain/Job`)
- Foydalanuvchi tavsifida tilga olinmagan, lekin loyihada mavjud: HeadHunter uslubidagi ish qidirish bo'limi. Carrier'lar `Vacancy` joylaydi/nashr qiladi, Employee/Vehicle/VehicleRental boshqaradi; Driver'lar vakansiyalarni ko'radi, `DriverResume` yuritadi, ariza beradi, sevimlilarga qo'shadi, ishlagan Carrier'ini baholaydi (`EmployerController`). Agar foydalanuvchi kelajakda shu haqda so'rasa — bu mavjud, ishlaydigan modul, noldan boshlash shart emas.

## 9. Mavjud batafsil hujjatlar xaritasi

Chuqur ishlashdan oldin shu fayllarni oching — ular ko'pincha kod bilan bir xil darajada batafsil:

- `docs/api/admin.md` — admin API
- `docs/api/cargo-trip-jobs.md` — bir martalik ishlar va reyslar; `docs/api/client-cargo-removal-mobile.md` — yuk bozori/client olib tashlangani (mobil)
- `docs/api/notification-settings-mobile.md` — driver push sozlamalari (`GET/PUT driver/notifications/settings`)
- `docs/deploy/2026-11-17-remove-client-and-cargo.sql` — serverdagi bazadan client/yuk jadvallarini tozalash
- `docs/api/transport-offer.md` + `transport-offer-openapi.yaml`
- `docs/api/truck-marketplace.md` + `truck-marketplace-openapi.yaml`
- `docs/api/fuel-station-map-frontend.md`
- `docs/api/services-wallet-frontend.md`
- `docs/architecture/services-redesign.md` — Services unifikatsiyasi (7-bo'lim)
- `docs/architecture/truck-marketplace.md`, `truck-marketplace-mobile-flow.md`, `truck-listing-reports.md` (reja, kod yo'q)
- `docs/postman/` — Postman kolleksiyalari

## 10. Ishlash uslubi bo'yicha foydalanuvchi ko'rsatmalari (MUHIM — hamma sessiyada amal qilinsin)

Bu qism — loyiha kodi emas, balki ushbu loyiha egasi (Sanjarbek) bilan ishlashning doimiy qoidalari. Xotira (memory) fayllari mavjud bo'lmagan holatda ham (masalan boshqa Claude akkountidan kirilganda) shu qoidalarga rioya qiling:

1. **Git commit'larga Claude/Anthropic attributsiya qatorini QO'SHMANG** (`Co-Authored-By: Claude...` yoki shunga o'xshash trailer). Foydalanuvchi buni bir necha marta, qat'iy talab qilgan.
2. **Katta, ko'p qismli funksiya qurilayotganda** (masalan: bir nechta migration+model+repository+action+controller kerak bo'lgan yangi modul), **hammasini bir nafasda, to'xtovsiz yozib tashlamang.** Har bir mustaqil bosqichdan keyin (masalan: enumlar, keyin migratsiyalar, keyin modellar, keyin biznes-logika, keyin HTTP qatlami) to'xtang, nima qilinganini qisqa aytib bering va keyingi bosqichga o'tishdan oldin foydalanuvchidan tasdiq so'rang. Boshida bergan "boshla" degan ruxsat — bu butun ishni oxirigacha avtomatik yozishga ruxsat degani emas.
3. Tashqi dizayn/frontend AI vositalariga (masalan Figma/frontend generator) yuboriladigan promptlarni **ingliz tilida** yozing, hatto suhbat o'zbek tilida ketayotgan bo'lsa ham.

## 11. Yangi funksiya qo'shishda tekshirish kerak bo'lgan savollar

Foydalanuvchi yangi funksiya so'raganda, kodni yozishdan oldin o'zingizga shu savollarni bering (ko'pincha javob yuqoridagi bo'limlarda bor):

- Bu qaysi modulga tegishli, va o'sha modulda eski/yangi ikki qatlam bormi (Services — yuqoriga qarang)? "Yuk" so'ralsa — platformada yuk joylanmaydi, faqat EGS yuklari va bir martalik reyslar bor (3-bo'lim). Agar bor bo'lsa, qaysi biriga qo'shish so'ralyapti — noaniq bo'lsa so'rang.
- Bu funksiya qaysi rol(lar) uchun (driver/carrier/admin)? Route faylini shunga qarab tanlang (`routes/api/**`).
- Model/jadval allaqachon bormi, lekin boshqa nom bilan (masalan "navbat" so'ralsa — Checkpoint/QueueRecord'mi yoki eski Queue xizmatimi)?
- Domain-driven (`app/Domain/...`) qatlamga qo'shyapsizmi yoki eski joylashuvga (`app/Models`+`app/Services/<Module>`)? Mavjud modulning qolgan qismi qaysi uslubda yozilgan bo'lsa, izchillik uchun o'shani davom ettiring.
