# "Services" tizimini birlashtirish — DB struktura va kod arxitekturasi taklifi

> **Status:** asosiy qismi (1–4-bo'limlar: enumlar, jadvallar, modellar, Actions, controllerlar, route'lar) amalga oshirildi va ishlatilmoqda (commit `6a9dee7` va keyingi tuzatishlar). 5-bo'lim (Payme integratsiyasi) hali **faqat taklif** — shartnoma yo'q, kod yozilmagan. 7-bo'lim (admin yakuniy hujjat yuklashi) — keyinroq qo'shilgan, amalga oshirilgan.
>
> **2026-09-24 yangilanish — Click bilan shartnoma imzolandi, "chek yuklab to'lash" yo'li butunlay olib tashlandi.** `payment_uploaded`/`payment_rejected` statuslari, `UploadServicePaymentAction`/`ApprovePaymentAction`/`RejectPaymentAction`, va ularning route'lari (`POST .../payment`, `.../approve-payment`, `.../reject-payment`) endi mavjud emas — quyidagi 3.2/3.5-bo'limlardagi tavsiflar shu qismda **eskirgan**. Endi to'lov faqat ikki yo'l bilan, ikkalasi ham to'g'ridan-to'g'ri `payment_approved`ga o'tadi, admin oraliq tasdig'isiz: hamyondan (`PayServiceFromWalletAction`, o'zgarishsiz) yoki Click orqali (`App\Domain\Click\Actions\CompleteClickTransactionAction` → `ApproveServicePaymentFromClickAction`, yangi). Click integratsiyasining to'liq dizayni alohida hujjatlanadi (hozircha shu conversation ichida).

## 0. Bu hujjat nima uchun kerak

Hozir loyihada haydovchiga kerak bo'ladigan 7 xil "davlat/chegara xizmati" bor — har biri deyarli bir xil ish jarayoniga ega (hujjat yukla → admin ko'rib chiqadi → to'lov yukla → admin tasdiqlaydi → xizmat tayyor), lekin har biri **alohida jadval, alohida model, alohida controller, alohida service** bilan yozilgan:

| Xizmat | Jadval | Model |
|---|---|---|
| Navbat (CMR bilan/siz) | `queues` | `Queue` |
| KazEPI | `kazepi_requests` | `KazepiRequest` |
| UzEPI | `uzepis` | `Uzepi` |
| Rossiya navbati | `russia_queues` | `RussiaQueue` |
| Sug'urta | `insurances` | `Insurance` |
| Kafolat (guarantee) | `guarantees` | `Guarantee` |
| Bakat / Kazavtajuli | `bakat_kazavtajuli_services` | `BakatKazavtajuliService` |

Bularning barchasi amalda **bitta narsaning 7 ta nusxasi** — shu sababli tizimni boshidan qurayotganda ularni bitta umumiy `services` jadvaliga birlashtirish eng to'g'ri yechim.

## 1. Hozirgi tizimni o'rganish natijasi (qisqacha)

To'liq kodni o'qib chiqqandan so'ng aniqlangan asosiy muammolar:

1. **7 marta takrorlangan kod** — har bir xizmat uchun alohida Controller (Driver + Admin, jami 14 ta controller), alohida Service, deyarli hech qanday umumiy interfeys/base class yo'q.
2. **Status to'plami izchil emas** — 4 xil holat to'plami: ba'zilarida 7 ta qiymat, ba'zilarida 5 ta (Rossiya navbati "waiting_payment" bosqichini umuman o'tkazib yuboradi), ba'zilarida 8 ta. Hech biri PHP enum sifatida yozilmagan — har joyda qo'lda yozilgan satr.
3. **`price` ustuni turi mos kelmaydi** — `queues.price` — `integer`, qolgan 5 tasida — `string`.
4. **Haqiqiy bug: tarix yozuvi noto'g'ri ishlaydi** — `service_histories` jadvali "tarix" bo'lishi kerak, lekin kod `->histories()->update(...)` chaqiradi (yangi qator qo'shish o'rniga MAVJUD qatorni qayta yozadi) — natijada har bir xizmat uchun faqat bitta (doim ustidan yozib boriladigan) tarix qatori qoladi, haqiqiy audit-trail yo'qoladi.
5. **`rejection_reason` uchun alohida ustun yo'q** — rad etish sababi faqat `service_histories.comment`da saqlanadi, yuqoridagi bug bilan birga bu ma'lumot ham yo'qolib ketishi mumkin.
6. **`Driver` modelida bog'lanish to'liq emas** — `guarantee()` va Bakat/Kazavtajuli uchun relation umuman yo'q; `serviceHistories()` esa mavjud bo'lmagan `driver_id` ustunga ishora qiladi (ishlamaydi).
7. **Nomlash nomuvofiqligi** — "bakat-kazavtajuli" so'zi kodda 3 xil yozilgan (`bakat-kazavajuli`, `bakat_kazavtajuli`, `bakatkazavtojuli`), bittasida hatto harf tushib qolgan.
8. **`ServicePricing` kaliti tasodifiy mos kelmasligi mumkin** — `Queue::getPricing()` `queue_with_cmr` kalitini qidiradi, lekin haqiqiy seed ma'lumoti `service_key=queue, condition=with_cmr` — hech qachon mos kelmaydi (kodning boshqa qismi to'g'ri kalit bilan ishlaydi, lekin bu metod o'zi ishlamaydigan holda qolgan).
9. **Fayl (`service_files`) va tarix (`service_histories`) jadvallari allaqachon umumiy (polymorphic) qilib qurilgan** — bu to'g'ri qadam, lekin ularni o'qiydigan kod (`ServiceHistoryService`, `ServiceHistoryResource`) baribir har bir turga alohida `if`/`match` bilan murojaat qiladi — ya'ni faqat saqlash umumiy, "shakl" umumiy emas.

**Xulosa:** infratuzilmaning yarmi (fayl va tarix jadvallari) allaqachon to'g'ri yo'nalishda qurilgan edi — endi shuni oxirigacha olib borish kerak: 7 ta jadvalni bittaga, 14 ta controller/service'ni 2 taga tushirish.

---

## 2. Yangi DB struktura

### 2.1. `services` — asosiy jadval (7 ta jadval o'rniga)

```php
Schema::create('services', function (Blueprint $table) {
    $table->id();

    $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();

    // Qaysi xizmat turi — quyidagi App\Enums\ServiceType bilan mos
    $table->string('type');

    // Umumiy holat mashinasi — App\Enums\ServiceStatus bilan mos
    $table->string('status')->default('pending_review');

    // Ko'pchilik turlarda takrorlanadigan umumiy ustunlar
    $table->string('border_name')->nullable();
    $table->date('service_date')->nullable();   // eski: date / arrival_date
    $table->time('time_from')->nullable();
    $table->time('time_to')->nullable();

    // Narx — barcha turlar uchun bitta, to'g'ri son turi bilan
    $table->decimal('price', 12, 2)->nullable();

    // Faqat ba'zi turlarga xos qo'shimcha maydonlar (has_cmr, customs_border_name,
    // country, insurance_type, duration va h.k.) — har safar yangi ustun ochish
    // o'rniga shu yerda saqlanadi. Qaysi kalitlar bo'lishi App\Enums\ServiceType
    // ichida hujjatlashtiriladi (pastda 3.1-bandga qarang).
    $table->json('details')->nullable();

    // Bug-fix: rad etish sababi endi alohida, doimiy ustun
    $table->string('rejection_reason')->nullable();

    // Kim va qachon ko'rib chiqqani (TripDeclaration'dagi patternga mos)
    $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
    $table->timestamp('reviewed_at')->nullable();
    $table->timestamp('paid_at')->nullable();
    $table->timestamp('completed_at')->nullable();

    $table->timestamps();

    $table->index(['driver_id', 'type']);
    $table->index(['type', 'status']);
});
```

**Nega `details` JSON ustuni?** 7 turning har biri o'zining 1-2 ta noyob maydoniga ega (`has_cmr`, `customs_border_name`, `country`+`insurance_type`+`duration`). Agar ularning har birini alohida nullable ustun qilib qo'shsak, jadval kelajakda har yangi xizmat turi qo'shilganda yana ham "siyrak" (ko'pchilik qatorda bo'sh) bo'lib boraveradi. JSON ustun bu muammoni yechadi va Laravel'da `casts` orqali qulay ishlaydi:

```php
protected $casts = ['details' => 'array'];
```

### 2.2. `service_documents` — hujjatlar (eski `service_files`)

```php
Schema::create('service_documents', function (Blueprint $table) {
    $table->id();
    $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();

    $table->string('document_type');   // eski enum'lar (KazEpiFileType va h.k.) o'rniga oddiy satr
    $table->string('file_name');
    $table->string('path');
    $table->string('mime_type')->nullable();
    $table->string('extension')->nullable();
    $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');

    $table->timestamps();

    $table->index(['service_id', 'status']);
});
```

**Muhim o'zgarish:** eski `service_files.fileable_type`/`fileable_id` (polymorphic) endi kerak emas — chunki bu jadval faqat BITTA model (`Service`) uchun ishlatiladi. Oddiy `service_id` FK yetarli: bu ham soddaroq, ham tezroq (haqiqiy FK constraint + cascade delete bilan), morph-map bilan ovora bo'lish shart emas.

### 2.3. `service_status_histories` — tarix (eski `service_histories`, **haqiqiy** audit-trail)

```php
Schema::create('service_status_histories', function (Blueprint $table) {
    $table->id();
    $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();

    $table->string('from_status')->nullable();   // birinchi yozuvda null
    $table->string('to_status');
    $table->text('comment')->nullable();         // rad etish/izoh
    $table->foreignId('changed_by')->nullable()->constrained('admins')->nullOnDelete();

    $table->timestamp('created_at');   // faqat create — bu jadval hech qachon UPDATE qilinmaydi
});
```

**Bug-fix shu yerda:** eski kodda `->histories()->update(...)` chaqirilgani uchun tarix "yagona, doim ustidan yoziladigan qator"ga aylanib qolgan edi. Yangi arxitekturada bu jadvalga **faqat `create()` chaqiriladi, hech qachon `update()` emas** — bu qoidani kod darajasida ta'minlash uchun 4.3-banddagi `RecordServiceStatusChangeAction` bitta joyda javobgar bo'ladi (boshqa hech qayerda to'g'ridan-to'g'ri yozilmaydi).

### 2.4. `service_pricings` — deyarli o'zgarishsiz qoladi, faqat mustahkamlanadi

```php
Schema::create('service_pricings', function (Blueprint $table) {
    $table->id();
    $table->string('service_type');     // eski nomi: service_key — App\Enums\ServiceType bilan mos
    $table->string('condition');
    $table->string('label');
    $table->decimal('price', 12, 2);    // string emas, to'g'ri decimal
    $table->string('card_number');
    $table->string('card_holder_name');
    $table->boolean('is_active')->default(true);
    $table->timestamps();

    $table->unique(['service_type', 'condition']);   // eski jadvalda umuman yo'q edi
});
```

`unique(['service_type','condition'])` — bu cheklov yo'qligi sababli `Queue::getPricing()` kabi noto'g'ri kalit bilan yozilgan kodni hech kim sezmagan edi; endi kamida noto'g'ri **takroriy** yozuvlarning oldi olinadi.

### 2.5. Nima o'zgarmaydi

- `queue_records` / `checkpoints` (chegara postidagi jismoniy mashinalar navbati, tashqi scraper orqali to'ldiriladi) — bu **butunlay boshqa masala** (real-vaqtli teleметriya, yozib-tasdiqlash oqimi emas). Uni yangi `services` tizimiga qo'shish shart emas va noto'g'ri bo'lardi.

---

## 3. Yangi kod arxitekturasi

Maqsad: 14 ta controller + 7 ta juft service/repository o'rniga — **1 ta model, 1 ta enum juftligi, 1 ta repository, bir nechta Action, 2 ta controller** (Driver + Admin), hammasi `{type}` parametri orqali ishlaydi.

### 3.1. `App\Enums\ServiceType` — tizimning "miyasi"

Bu bitta enum hozirgi kodda tarqoq holda yotgan barcha turga-xos bilimni (qaysi hujjatlar kerak, "waiting_payment" bosqichi bormi-yo'qmi, narx kaliti qanday) bitta joyga yig'adi:

```php
enum ServiceType: string
{
    case QUEUE = 'queue';
    case KAZEPI = 'kazepi';
    case UZEPI = 'uzepi';
    case RUSSIA_QUEUE = 'russia_queue';
    case INSURANCE = 'insurance';
    case GUARANTEE = 'guarantee';
    case BAKAT = 'bakat';
    case KAZAVTAJULI = 'kazavtajuli';

    public function label(): string { /* ... */ }

    // Rossiya navbati va Sug'urta "hujjat ko'rib chiqish" bosqichisiz,
    // to'g'ridan-to'g'ri to'lovdan boshlanadi.
    public function skipsWaitingPaymentStage(): bool
    {
        return match ($this) {
            self::RUSSIA_QUEUE, self::INSURANCE => true,
            default => false,
        };
    }

    // Eski KazEpiFileType/UzepiFileType/GuaranteeFileType enum'lari
    // o'rniga — kerakli hujjat turlari shu yerda ro'yxatlanadi.
    public function requiredDocumentTypes(): array
    {
        return match ($this) {
            self::QUEUE => ['polis'],               // 'cmr' faqat details.has_cmr=true bo'lsa qo'shiladi
            self::KAZEPI => ['passport', 'tech_passport', 'trailer_tech_passport'],
            self::UZEPI => ['passport', 'tech_passport'],
            self::GUARANTEE => ['passport', 'tech_passport'],
            self::INSURANCE => ['insurance_certificate'],
            self::RUSSIA_QUEUE, self::BAKAT, self::KAZAVTAJULI => [],
        };
    }

    // service_pricings.condition qiymatini "details" asosida hosil qiladi —
    // masalan Insurance uchun {country}_{insurance_type}, Queue uchun with_cmr/without_cmr.
    public function pricingCondition(array $details): string { /* ... */ }
}
```

> Eslatma: yuqoridagi `requiredDocumentTypes()`/`pricingCondition()` ichidagi aniq qiymatlar — bu joy egallovchi (placeholder) misollar. Amalga oshirish bosqichida ularni aynan eski `KazEpiFileType`, `UzepiFileType`, `GuaranteeFileType` enum'laridagi haqiqiy qiymatlar va eski seederlardagi haqiqiy `service_key`/`condition` juftliklari bilan to'ldirish kerak bo'ladi.

Bu bitta enum quyidagilarni **butunlay almashtiradi**: `KazEpiFileType`, `GuaranteeFileType`, `UzepiFileType`, Insurance/BakatKazavtajuli/Queue/RussiaQueue'dagi qo'lda yozilgan hujjat-turi satrlari, `Admin\ServiceController::download()`dagi `match($service)` konstruktsiyasi, va nomlash xatolari (`bakat-kazavajuli` kabi) — endi faqat bitta to'g'ri yozilgan joy bor.

### 3.2. `App\Enums\ServiceStatus` — bitta umumiy holat mashinasi

```php
enum ServiceStatus: string
{
    case PENDING_REVIEW = 'pending_review';
    case WAITING_PAYMENT = 'waiting_payment';
    case PAYMENT_UPLOADED = 'payment_uploaded';
    case PAYMENT_REJECTED = 'payment_rejected';
    case PAYMENT_APPROVED = 'payment_approved';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case CANCELLED = 'cancelled';

    public function isFinal(): bool
    {
        return in_array($this, [self::APPROVED, self::REJECTED, self::CANCELLED], true);
    }
}
```

Barcha 7 turi shu **bitta** enumdan foydalanadi. Farq — kimda qaysi bosqich "ishlatilishi" (masalan Rossiya navbati `WAITING_PAYMENT`ga hech qachon o'tmaydi) — bu DB darajasida emas, `ServiceType::skipsWaitingPaymentStage()` orqali Action darajasida boshqariladi (4-bandga qarang).

### 3.3. Modellar

```php
class Service extends Model
{
    protected $fillable = [
        'driver_id', 'type', 'status', 'border_name', 'service_date',
        'time_from', 'time_to', 'price', 'details', 'rejection_reason',
        'reviewed_by', 'reviewed_at', 'paid_at', 'completed_at',
    ];

    protected $casts = [
        'type' => ServiceType::class,
        'status' => ServiceStatus::class,
        'service_date' => 'date',
        'price' => 'decimal:2',
        'details' => 'array',
        'reviewed_at' => 'datetime',
        'paid_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function driver(): BelongsTo { return $this->belongsTo(Driver::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(Admin::class, 'reviewed_by'); }
    public function documents(): HasMany { return $this->hasMany(ServiceDocument::class); }
    public function statusHistories(): HasMany { return $this->hasMany(ServiceStatusHistory::class); }
}
```

`Driver` modelida esa endi 7 ta alohida relation (`queue()`, `kazepiRequests()`, `uzepi()`, ...) o'rniga **bitta**:

```php
public function services(): HasMany
{
    return $this->hasMany(Service::class);
}

// Kerak bo'lsa qulaylik uchun:
public function servicesOfType(ServiceType $type): HasMany
{
    return $this->services()->where('type', $type->value);
}
```

Bu darhol eski bugni ham tuzatadi: `guarantee()` va bakat/kazavtajuli uchun relation "yo'qligi" muammosi endi umuman yo'qoladi, chunki hammasi bitta `services()` orqali ko'rinadi.

### 3.4. Repository — 7 ta o'rniga bitta

```php
interface ServiceRepositoryInterface
{
    public function create(array $data): Service;
    public function find(int $id): ?Service;
    public function findForDriver(Driver $driver, ServiceType $type, int $id): ?Service;
    public function activeForDriver(Driver $driver, ServiceType $type): ?Service;
    public function paginateForAdmin(ServiceType $type, array $filters, int $perPage): LengthAwarePaginator;
    public function statistics(ServiceType $type): array;   // status bo'yicha guruhlangan son
}
```

### 3.5. Action'lar — TransportOffer'da qo'llagan patternning aynan o'zi

Bu sessiyada TransportOffer uchun qurilgan Action-based arxitektura (`CreateTransportOfferRequestAction`, `AcceptTransportOfferRequestAction` va h.k.) bu yerga ham to'g'ridan-to'g'ri mos keladi:

- `CreateServiceRequestAction` — `ServiceType` + driver + kiruvchi ma'lumot oladi, narxni `ServicePricingRepository` orqali hisoblaydi (qo'lda yozilgan kalit emas — `ServiceType::pricingCondition()` orqali), `services` qatorini yaratadi, hujjatlarni `ServiceDocument`ga saqlaydi, `RecordServiceStatusChangeAction`ni chaqiradi.
- `UploadServicePaymentAction` — to'lov cheki hujjatini saqlaydi, holatni `payment_uploaded`ga o'tkazadi.
- `SetWaitingPaymentAction` / `ApproveServiceAction` / `RejectServiceAction` / `ApprovePaymentAction` / `RejectPaymentAction` / `CancelServiceAction` — har biri: (a) `ServiceStatus`/`ServiceType` mosligini tekshiradi (masalan `SetWaitingPaymentAction` `skipsWaitingPaymentStage()=true` bo'lgan turlarda `ApiException` tashlaydi), (b) statusni yangilaydi, (c) `RecordServiceStatusChangeAction`ni chaqiradi.
- `RecordServiceStatusChangeAction` — **faqat shu joyda** `service_status_histories`ga `create()` qiladi (hech qachon `update()` emas — 2.3-banddagi bug shu tarzda butunlay yo'qoladi):
  ```php
  class RecordServiceStatusChangeAction
  {
      public function execute(Service $service, ServiceStatus $to, ?string $comment = null, ?Admin $changedBy = null): void
      {
          ServiceStatusHistory::create([
              'service_id' => $service->id,
              'from_status' => $service->getOriginal('status'),
              'to_status' => $to->value,
              'comment' => $comment,
              'changed_by' => $changedBy?->id,
          ]);
      }
  }
  ```

Xato/holat bilan bog'liq barcha tekshiruvlar mavjud `App\Exceptions\ApiException` orqali (bu sessiyada TransportOffer'ga qilingan `ApiException` refaktoringi bilan bir xil — frontend tarjima qiladigan `{key, params}` shaklida, alohida Exception klassi yaratilmaydi).

### 3.6. Controller'lar — 14 ta o'rniga 2 ta

```php
// Driver\ServiceController
Route::prefix('driver/services/{type}')->group(function () {
    Route::get('/', [ServiceController::class, 'index']);        // aktiv xizmat yoki narx ma'lumoti
    Route::post('/', [ServiceController::class, 'store']);       // yaratish (+ hujjatlar)
    Route::post('/payment', [ServiceController::class, 'uploadPayment']);
});

// Admin\ServiceController
Route::prefix('admin/services/{type}')->group(function () {
    Route::get('/', [ServiceController::class, 'index']);
    Route::get('/statistics', [ServiceController::class, 'statistics']);
    Route::post('/{id}/waiting-payment', [ServiceController::class, 'setWaitingPayment']);
    Route::post('/{id}/approve-payment', [ServiceController::class, 'approvePayment']);
    Route::post('/{id}/reject-payment', [ServiceController::class, 'rejectPayment']);
    Route::post('/{id}/approve', [ServiceController::class, 'approve']);
    Route::post('/{id}/reject', [ServiceController::class, 'reject']);
    Route::post('/{id}/cancel', [ServiceController::class, 'cancel']);
    Route::get('/{id}/history', [ServiceController::class, 'history']);
});
```

`{type}` route-parametri controllerda `ServiceType::from($type)` orqali enumga aylantiriladi (noto'g'ri qiymat bo'lsa — 404/422). Har bir marshrut endi **barcha 8 turi uchun bir xil ishlaydi** — Rossiya navbati/Sug'urta uchun "waiting-payment" chaqirilsa, `SetWaitingPaymentAction` ichidagi `skipsWaitingPaymentStage()` tekshiruvi mos xato qaytaradi (route'ning o'zini alohida olib tashlash shart emas).

### 3.7. Fayl va bildirishnoma — mavjudlarini qayta ishlatish

- `App\Services\Shared\FileStorageService` — deyarli o'zgarishsiz qoladi, faqat endi `enumClass` parametri o'rniga `ServiceType::requiredDocumentTypes()`dan foydalanadi.
- `App\Services\Shared\CheckDriverDocumentService`, `App\Services\Shared\DriverNotificationService` — allaqachon umumiy, o'zgarishsiz qayta ishlatiladi.
- `App\Repositories\Service\ServicePricingRepository` — deyarli o'zgarishsiz, faqat `service_key` parametri endi `ServiceType` enumini qabul qiladi (satr o'rniga tipdor qiymat — noto'g'ri kalit yozish endi PHP darajasida imkonsiz bo'ladi).

---

## 4. Nega bu "eng optimal" — asosiy foyda

| Ko'rsatkich | Hozir | Yangi taklif |
|---|---|---|
| Jadvallar soni | 7 (+3 umumiy) | 1 (+3 umumiy, ular ham soddalashadi) |
| Model soni | 7 | 1 |
| Controller soni | 14 (7 driver + 7 admin) | 2 |
| Status to'plami | 4 xil, hech biri enum emas | 1 ta umumiy PHP enum |
| Yangi xizmat turi qo'shish | Yangi migratsiya + model + 2 controller + 2 service | Faqat `ServiceType`ga bitta `case` qo'shish |
| Tarix (audit-trail) | Buzilgan (`update()` bilan ustidan yoziladi) | To'g'ri (faqat `create()`, o'zgarmas jurnal) |
| `rejection_reason` | Yo'q (tarix ichida yashiringan) | Alohida ustun |
| `Driver`dagi bog'lanish | 5/7 to'liq, 2 tasi umuman yo'q | 1 ta `services()` — barchasi qamrab olinadi |

Qisqasi: hozirgi tizim "nusxa ko'chirib, ozgina o'zgartirib" o'sgan; yangi taklif esa allaqachon shu loyihaning o'zida (TransportOffer request/review oqimi, generic `Review` tizimi orqali) sinalgan **Model → Enum → Action → Repository → 2 ta Controller** patternini takrorlaydi — ya'ni bu yangi, notanish yondashuv emas, aynan shu kodning boshqa joyida allaqachon ishlab turgan uslub.

---

## 5. Payme integratsiyasi (to'lov qismi)

> Tekshirdim: loyihada hozircha **hech qanday** to'lov tizimi (Payme, Click va h.k.) ulanmagan — na SDK, na config, na webhook route. Hozirgi "to'lov" — driver'ga karta raqami ko'rsatilib, u pul o'tkazib, chek skrinshotini yuklaydi, admin qo'lda tasdiqlaydi (barcha 7 xizmatda bir xil). Demak bu — yangi, "toza" integratsiya, birov bilan ziddiyat yo'q.

### 5.1. Payme qanday ishlaydi — qisqacha

Payme'da ikki tomon bor:

1. **To'lov sahifasiga yo'naltirish** — siz driver uchun maxsus formatdagi URL yasaysiz (`merchant_id`, `hisob ma'lumotlari` — masalan `service_id`, va summa base64'da kodlangan). Driver shu link orqali Payme sahifasiga o'tib, kartasi bilan to'laydi.
2. **Merchant Webhook (JSON-RPC)** — Payme to'lovni O'ZI kuzatadi va sizning serveringizga **bitta** endpoint orqali (JSON-RPC 2.0 protokoli bilan) qo'ng'iroq qilib, quyidagi metodlarni chaqiradi:
   - `CheckPerformTransaction` — "shu `service_id` va summa bilan to'lov qilsa bo'ladimi?" (siz tekshirib `{allow: true}` yoki xato qaytarasiz)
   - `CreateTransaction` — Payme tranzaksiya ochyapti, siz buni **o'zingizning** jadvalingizga yozib qo'yasiz (hali to'lanmagan holatda)
   - `PerformTransaction` — driver to'lovni tasdiqladi, Payme sizga "to'landi" deb xabar beradi — **aynan shu yerda** siz haqiqiy natijani (`services.status`ni) yangilaysiz
   - `CancelTransaction` — bekor qilish (to'lovdan oldin ham, to'lovdan keyin — ya'ni qaytarib berish — ham bo'lishi mumkin)
   - `CheckTransaction` — Payme tranzaksiya holatini so'raydi
   - `GetStatement` — muayyan sana oralig'idagi barcha tranzaksiyalar ro'yxati (buxgalteriya solishtiruvi uchun)

Muhim tamoyil: **haqiqatan pul kelib tushgani haqidagi yagona ishonchli signal — `PerformTransaction`**. To'lov sahifasiga yo'naltirilgani yoki `CreateTransaction` chaqirilgani hali "to'landi" degani emas.

### 5.2. Yangi jadval — `payme_transactions`

```php
Schema::create('payme_transactions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();

    $table->string('payme_id')->unique();     // Payme'ning o'zi beradigan tranzaksiya ID'si
    $table->unsignedBigInteger('amount');     // tiyin'da (1 so'm = 100 tiyin!)
    $table->smallInteger('state');            // 1=yaratildi, 2=to'landi, -1=to'lovdan oldin bekor, -2=to'lovdan keyin bekor (qaytarish)
    $table->smallInteger('reason')->nullable(); // bekor qilish sababi kodi (Payme beradi)

    $table->timestamp('create_time')->nullable();
    $table->timestamp('perform_time')->nullable();
    $table->timestamp('cancel_time')->nullable();

    $table->timestamps();
});
```

Bu — Payme integratsiyasi uchun O'zbekistonda keng qo'llaniladigan standart jadval shakli (Payme'ning o'z hujjatlaridagi "state machine"ga mos).

### 5.3. To'lov linki yaratish

```php
class PaymeCheckoutService
{
    public function checkoutUrl(Service $service): string
    {
        $params = sprintf(
            'm=%s;ac.service_id=%d;a=%d',
            config('services.payme.merchant_id'),
            $service->id,
            (int) round($service->price * 100)   // so'm -> tiyin
        );

        return config('services.payme.checkout_url', 'https://checkout.paycom.uz') . '/' . base64_encode($params);
    }
}
```

`GET /driver/services/{type}/{id}/payme-link` — shu linkni qaytaradigan yangi endpoint (mobil ilova WebView'da ochadi).

### 5.4. Webhook endpoint — bitta joy, oltita metod

```
POST /api/payme/webhook
```

**Bu route hech qanday `auth:*` guard ostida emas** — Payme bizning tokenlarimizni bilmaydi, o'zining Basic Auth kaliti bilan keladi (`Authorization: Basic base64(Paycom:<merchant_key>)`). Shuning uchun xavfsizlik — alohida middleware orqali:

```php
Route::post('/payme/webhook', [PaymeWebhookController::class, 'handle']);
```

```php
class VerifyPaymeAuth
{
    public function handle(Request $request, Closure $next)
    {
        $expected = 'Basic ' . base64_encode('Paycom:' . config('services.payme.merchant_key'));

        if (! hash_equals($expected, (string) $request->header('Authorization'))) {
            return response()->json([
                'error' => ['code' => -32504, 'message' => 'Insufficient privilege'],
            ], 200); // Payme har doim HTTP 200 kutadi, xato bo'lsa ham JSON-RPC "error" ichida
        }

        return $next($request);
    }
}
```

Controller — JSON-RPC `method` maydoniga qarab tarqatadi:

```php
class PaymeWebhookController extends Controller
{
    public function handle(Request $request, PaymeTransactionService $payme)
    {
        $method = $request->input('method');
        $params = $request->input('params', []);
        $id = $request->input('id');

        $result = match ($method) {
            'CheckPerformTransaction' => $payme->checkPerformTransaction($params),
            'CreateTransaction' => $payme->createTransaction($params),
            'PerformTransaction' => $payme->performTransaction($params),
            'CancelTransaction' => $payme->cancelTransaction($params),
            'CheckTransaction' => $payme->checkTransaction($params),
            'GetStatement' => $payme->getStatement($params),
            default => throw PaymeException::methodNotFound(),
        };

        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
    }
}
```

Har bir metodning **eng muhim** ish mantig'i:

- **`CheckPerformTransaction`**: `params.account.service_id` bo'yicha `Service`ni topish, uni topilmasa/tegishli holatda bo'lmasa (masalan allaqachon `payment_approved`/`approved` bo'lsa) xato qaytarish, `params.amount`ni `service.price * 100` bilan solishtirish (mos kelmasa — noto'g'ri summa xatosi). Hammasi to'g'ri bo'lsa: `{'allow' => true}`.
- **`CreateTransaction`**: `payme_id` (`params.id`) bo'yicha `payme_transactions`dan idempotent qidirish (Payme bir xil so'rovni bir necha marta yuborishi mumkin — **hech qachon** ikkinchi marta yangi qator yaratmaslik kerak). Topilmasa — yuqoridagi tekshiruvlarni qayta o'tkazib, `state=1` bilan yangi qator yaratish. Javob: `{'create_time' => ..., 'transaction' => (string) $tx->id, 'state' => 1}`.
- **`PerformTransaction`**: tranzaksiyani `payme_id` bo'yicha topish; agar allaqachon `state=2` bo'lsa — **qayta ishlamasdan**, xuddi shu javobni qaytarish (idempotency!); aks holda `DB::transaction()` ichida: `payme_transactions.state=2`, `perform_time=now()`, va **aynan shu yerda** eski hujjatning 3.5-bandidagi Action chaqiriladi — masalan `ApprovePaymentAction::execute($service)` — bu `services.status`ni `payment_approved`ga o'tkazadi va `RecordServiceStatusChangeAction` orqali tarixga yozadi. Ya'ni Payme orqali to'langan xizmatlar **`payment_uploaded` bosqichini butunlay o'tkazib yuboradi** — chunki tekshiradigan skrinshot yo'q, Payme'ning o'zi tasdig'i yetarli.
- **`CancelTransaction`**: `state=1` bo'lsa (hali to'lanmagan) — shunchaki `state=-1` qilib bekor qilish. `state=2` bo'lsa (**to'lov allaqachon amalga oshgan, ya'ni pul qaytarilyapti**) — `state=-2`, va agar `services.status` hali `approved`ga yetib ulgurmagan bo'lsa uni `cancelled`ga qaytarish. **Diqqat:** agar davlat xizmati (masalan KazEPI sertifikati) allaqachon rasmiylashtirilgan bo'lsa-yu, shundan keyin pul qaytarilsa — bu endi faqat kod bilan hal qilinadigan masala emas, balki biznes-qoida (qaytarishni umuman taqiqlash yoki admin tasdig'isiz ishlamaydigan qilish) — buni jamoa bilan alohida kelishib olish kerak.
- **`CheckTransaction`**: `payme_id` bo'yicha topib, joriy holatini (`state`, vaqtlar) qaytarish.
- **`GetStatement`**: `params.from`/`params.to` (millisekundlarda) oralig'idagi barcha `payme_transactions`ni ro'yxatlash.

### 5.5. `.env` / config qo'shimchalari

```
PAYME_MERCHANT_ID=
PAYME_MERCHANT_KEY=
PAYME_CHECKOUT_URL=https://checkout.paycom.uz
```

`config/services.php`ga:
```php
'payme' => [
    'merchant_id' => env('PAYME_MERCHANT_ID'),
    'merchant_key' => env('PAYME_MERCHANT_KEY'),
    'checkout_url' => env('PAYME_CHECKOUT_URL', 'https://checkout.paycom.uz'),
],
```

Test (sandbox) va production kalitlari Payme kabinetida alohida — `.env.example`ga ikkalasi uchun ham izoh qoldirish tavsiya etiladi.

### 5.6. Muhim ehtiyot choralar

1. **Summani doim tiyin'da solishtiring** (`so'm * 100`, butun son) — kasr/dumaloqlash xatosi Payme tomonidan darhol rad etiladi.
2. **Idempotency majburiy** — `CreateTransaction`/`PerformTransaction`/`CancelTransaction` bir xil `payme_id` bilan qayta-qayta kelishi normal holat (tarmoq xatosi bo'lsa Payme qayta yuboradi) — har safar `payme_id` bo'yicha avval qidiring, faqat topilmasa yarating.
3. **Javob har doim HTTP 200** — hatto ichki JSON-RPC xatosi bo'lsa ham (`{"error": {...}}` shaklida), boshqa HTTP status kodi Payme tomonidan "server ishlamayapti" deb talqin qilinishi mumkin.
4. **Xato kodlari** — yuqorida `-32504` kabi kodlar umumiy yo'nalish uchun keltirildi; **aniq raqamlarni ishga tushirishdan oldin Payme'ning rasmiy hujjati bilan solishtirib chiqing** (`https://developer.help.paycom.uz`) — bu qism versiyama-versiya biroz farq qilishi mumkin, xato kodini noto'g'ri yuborish integratsiyani Payme tomonidan rad etilishiga olib kelishi mumkin.
5. **`services.price` Payme orqali to'lanadigan bo'lsa, u o'zgarmas bo'lishi kerak** — driver checkout link olgandan keyin narx boshqa qiymatga o'zgarib ketmasligi kerak (masalan admin narxni yangilab yuborsa), aks holda `CheckPerformTransaction` doim mos kelmay qoladi. Eng ishonchli yechim — narxni `services.price`ga checkout link yaratilgan paytda "muzlatib" qo'yish (allaqachon shunday, chunki `price` xizmat yaratilganda yoziladi).
6. **Eski qo'lda-o'tkazish yo'li yo'q qilinmaydi** — Payme faqat **qo'shimcha** to'lov usuli sifatida qo'shiladi; karta raqamiga o'tkazib, chek yuklash imkoniyati ham qolishi mumkin (ayrim hududlarda internet-karta muammosi bo'lishi mumkin).

## 7. Admin yakuniy hujjatni yuklaydi (amalga oshirildi)

Dastlabki dizaynda `ApproveServiceAction` (3-bo'lim) sof status o'zgartirish edi — `approved`ga o'tkazadi, hech qanday fayl bilan ishlamaydi. Amalda esa haydovchi so'ragan narsa aynan shu — ruxsatnoma/tashqi hujjat — va uni admin qo'lda tayyorlab, tizimga kiritishi kerak bo'lib chiqdi. Shuning uchun:

- `service_documents`ga `uploaded_by_type` ustuni qo'shildi (`driver` | `admin`, default `driver`) — driver so'rov paytida/to'lov chekini yuklagan hujjatlarni admin yuklagan yakuniy hujjatdan ajratish uchun. Yangi jadval yaratilmadi — mavjud `service_documents` qayta ishlatildi (0.5-band mantig'iga o'xshab, borini takrorlamaslik).
- `POST /admin/services/{type}/{id}/approve` endi **multipart**, majburiy `document` fayli bilan (`App\Http\Requests\Service\ApproveServiceRequest`). `ApproveServiceAction::execute()` faylni `public` diskka saqlaydi (driver-uploaded hujjatlar kabi `local`ga emas — driver buni to'g'ridan-to'g'ri yuklab olishi kerak), `document_type=final_document`, `uploaded_by_type=admin`, `status=approved` bilan `service_documents`ga yozadi, va shu bilan bir tranzaksiyada servisni `approved`ga o'tkazadi.
- `ServiceDocumentResource` endi `uploaded_by_type` va `url`ni qaytaradi (`url` faqat `uploaded_by_type=admin` uchun — driver hujjatlari hali `local` diskda, yuklab olish yo'li yo'q).
- Driver tomonda yangi `GET /driver/services/{type}/{id}` qo'shildi (`ServiceRepository::findForDriver()` — allaqachon yozilgan, lekin hech qayerda ishlatilmagan edi). Buning sababi: `GET /driver/services/{type}` (index) faqat **hali yakunlanmagan** so'rovni qaytaradi (`activeForDriver()` — `whereNotIn('status', finalStatusValues())`); servis `approved`ga o'tgach, driver uni index orqali umuman ko'ra olmay qolar edi. `{id}` bo'yicha olish — holatidan qat'iy nazar — buni tuzatadi.

To'liq frontend integratsiya tafsilotlari: `docs/api/services-wallet-frontend.md` ("The final document — once `approved`" bo'limi).
