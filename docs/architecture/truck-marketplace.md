# Fura oldi-sotdi (Truck Marketplace) — DB struktura va kod arxitekturasi

> **Status: amalga oshirildi.** Quyida yozilganlarning barchasi — migratsiyalar, modellar, enumlar, action'lar, controller'lar, route'lar — kodga real qo'shildi va mahalliy DB'da migratsiya qilinib, uchidan-uchiga (create → har bir texnik blok → completeness/trust_score → publish/sold/archive) qo'lda sinovdan o'tkazildi. Sinov paytida 3 ta real xato topildi va tuzatildi: (1) `EngineDetail`/`TransmissionDetail`/`AxleDetail` modellarida jadval nomi noto'g'ri edi, (2) `completeness_percent`/`trust_score` `$fillable`da yo'qligi sababli `update()` orqali yozilmayotgan edi (endi to'g'ridan-to'g'ri atribut + `save()`), (3) `attachments` jadvali `attachable_id`/`attachable_type` bo'yicha **majburiy morph map** talab qilar ekan (`Relation::enforceMorphMap`) — `ListingMedia`/`ListingDocument` shu xaritaga qo'shildi. Quyidagi matn — shu yakuniy holatning tavsifi (endi taklif emas).
>
> Siz yuborgan xom SQL sxema shu loyihaning mavjud konventsiyalariga (`App\Domain\*`, ko'p-guard auth, MySQL, generic `attachments`/`Review` tizimlari) moslashtirilgan holda qayta ko'rib chiqildi.
>
> **Frontend uchun:** endpoint bo'yicha to'liq qo'llanma — `docs/api/truck-marketplace.md` (+ `docs/api/truck-marketplace-openapi.yaml`).
>
> **Talab (siz tasdiqladingiz):** e'lonni **Carrier, Driver, Organization** joylashtira oladi (Admin — sotuvchi emas, faqat moderator). Shuningdek `transport_types` va `currencies` mavjud lookup-jadvallari yangi enum/ustunlar o'rniga qayta ishlatiladi.

## 0. Xom sxema bilan loyiha o'rtasidagi 4 ta asosiy nomuvofiqlik

Yuborgan sxemani to'g'ridan-to'g'ri qo'llab bo'lmaydi — sababi u **mustaqil/yangi loyiha** uchun yozilgan, lekin bu loyihada allaqachon o'z konventsiyalari bor. Ishni boshlashdan oldin aynan shu 4 ta narsani hal qilish kerak:

### 0.1. Postgres emas — MySQL

Sxema sarlavhasida "PostgreSQL 14+" deyilgan va `CREATE TYPE ... AS ENUM (...)` ishlatilgan. Loyiha esa **MySQL** ustida ishlaydi (`.env`: `DB_CONNECTION=mysql`). Native Postgres ENUM turlari umuman ishlamaydi.

**Yechim:** loyihada allaqachon o'rnatilgan konventsiya bor — har bir enum `App\Domain\{Domain}\Enums\*` ostida PHP backed enum sifatida yoziladi (masalan `App\Domain\Cargo\Enums\CargoTripJobStatus`), DB ustuni esa oddiy `string` bo'ladi, model `casts()` orqali enumga o'giradi:

```php
// database/migrations/..._create_truck_listings_table.php
$table->string('truck_type');   // App\Domain\TruckMarket\Enums\TruckType bilan mos
```

```php
// app/Domain/TruckMarket/Enums/TruckType.php
enum TruckType: string
{
    case TYAGACH = 'tyagach';
    case SAMOSVAL = 'samosval';
    case BORTLI = 'bortli';
    case REF = 'ref';
    case TENT = 'tent';
    case BOSHQA = 'boshqa';
}
```

Sxemadagi 13 ta `CREATE TYPE` — hammasi shu tarzda 13 ta alohida enum klassiga aylanadi (pastda 2.1-bandda ro'yxati bor).

### 0.2. Yagona `users` jadvali — loyihada bunday narsa yo'q

Sxemada sotuvchi/xaridor uchun bitta `users` jadvali (`phone`, `rating_avg`, `is_dealer` va h.k.) taklif qilingan. Lekin loyihada **alohida authenticatable modellar**, har biri o'z guard'i va jadvali bilan bor:

| Model | Namespace | Guard | Jadval |
|---|---|---|---|
| `Driver` | `App\Models\Driver` | `driver` | `drivers` |
| `Organization` | `App\Models\Organization` | `organization` | `organizations` |
| `Carrier` | `App\Domain\Carrier\Models\Carrier` | `carrier` | `carriers` |

(`Admin` bu ro'yxatga kirmaydi — siz tasdiqladingiz, Admin sotuvchi bo'lmaydi, faqat moderatsiya qiladi, pastda 4-bo'lim, 9-qatorga qarang.)

Siz tasdiqladingizki, e'lonni ANA SHULARNING HAR BIRI joylashtira olishi kerak. Bu degani — `listings.seller_id BIGINT REFERENCES users(id)` o'rniga **polymorphic** bog'lanish kerak, xuddi loyihada `transport_offers` jadvalida `postable_id`/`postable_type` (`$table->morphs('postable')`) ishlatilganidek:

```php
$table->morphs('seller');   // seller_id, seller_type — 'driver' | 'organization' | 'carrier'
```

Bu yangi/notanish yondashuv emas — aynan shu loyihaning `TransportOffer` modeli allaqachon shunday ishlaydi (`TransportOffer::postable()`).

### 0.3. Ishonch/reyting — ikkita alohida narsa, ikkalasi ham allaqachon qisman bor

Sxemada ikki xil "ishonch" tushunchasi aralashtirilgan, ularni ajratish kerak:

1. **Foydalanuvchi reytingi** (`users.rating_avg`, `rating_count`) — bu "sotuvchi sifatida qanchalik ishonchli" degani. Loyihada bu allaqachon **generic** qilib qurilgan: `App\Models\Review` (`reviewer_id/type`, `reviewee_id/type`, `reviewable_id/type`, `rating`, `comment` — polymorphic, har qanday actor turini qo'llab-quvvatlaydi). Yangi `rating_avg` ustuni **kerak emas** — `Review::where('reviewee_type', ...)->avg('rating')` bilan hisoblanadi (yoki performance uchun keyinchalik denormalized keshlanadi, lekin manba baribir `Review` bo'ladi).
2. **E'lon ishonch balli** (`listings.trust_score`, `trust_score_log`) — bu "shu KONKRET E'LON qanchalik tekshirilgan/oshkora" degani (VIN tasdiqlangan, kamchiliklar oshkor qilingan va h.k.). Bu — sxemadagi eng yaxshi g'oya va loyihada hech qanday analogi yo'q, **deyarli o'zgarishsiz saqlanadi** (faqat `App\Domain\TruckMarket` ostiga ko'chiriladi).

### 0.4. `transport_types` va `currencies` — mavjud lookup-jadvallar, enum shart emas

Ikkalasi ham allaqachon bor va boshqa domenlarda ishlatilyapti:

- **`transport_types`** (`id`, `name`, `name_ru`, `slug`, `tonnage`, `volume`, `length`/`width`/`height`, `image_url`, `translations`) — hozir Cargo va Job (vakansiya) domenlarida transport turini belgilash uchun ishlatiladi (`driver_resume_transport_type`, `vacancy_transport_type` pivot jadvallari orqali). Sxemadagi `truck_type` ENUM (`tyagach`, `samosval`, `bortli`, `ref`, `tent`, `boshqa`) aslida aynan shu narsani takrorlaydi — shuning uchun **yangi enum kerak emas**, `truck_listings.transport_type_id` ustuni `transport_types`ga FK bo'ladi. Bonus: bu orqali tonnaj/o'lcham/rasm kabi ma'lumotlar ham bepul keladi, admin panelda yangi tur qo'shish uchun migratsiya yozish shart emas.
- **`currencies`** (`id`, `code`, `name`, `symbol`, `is_active`, `sort_order`) — sxemadagi `currency_code` ENUM (`UZS`, `USD`, `EUR`, `RUB`) o'rniga `truck_listings.currency_id` shu jadvalga FK bo'ladi. Bu, aytmoqchi, `cargos` jadvalidagi `currency_id` ustuni bilan bir xil naqsh — izchillik saqlanadi.

### 0.5. Media va hujjatlar — qisman qayta ishlatish mumkin

Loyihada allaqachon generic fayl-saqlash tizimi bor: `App\Domain\Attachments\Models\Attachment` (`attachable_id`/`attachable_type`, `path`, `disk`, `mime_type`, `size`, `url()` metodi bilan) — hozir `Carrier::logo()` uchun ishlatiladi.

- **`listing_media` (rasm/video):** to'liq qayta yozish shart emas — `truck_listing_media` jadvali `attachment_id` orqali `Attachment`ga ishora qiladi, ustiga faqat marketplace'ga xos `category` (old/orqa/motor/vin/...) va `sort_order` qo'shadi. Bu fayl yuklash (upload) infratuzilmasini (disk, storage, URL generatsiya) takrorlamaslikni ta'minlaydi.
- **`listing_documents` (tex-pasport, VIN hujjat va h.k. + **redaction**):** bu chindan ham yangi ehtiyoj — loyihada hech qayerda "asl fayl vs. xiralashtirilgan (redacted) nusxa" tushunchasi yo'q. Shuning uchun bu jadval deyarli original ko'rinishida qoladi, faqat `attachment_id` orqali asl faylga ishora qiladi (fayl saqlash mantig'ini takrorlamaslik uchun), `file_url_redacted` esa alohida, mustaqil ustun bo'lib qoladi (chunki bu — hosila/generated fayl, generic Attachment emas).

---

## 1. Yakuniy joylashuv: `App\Domain\TruckMarket`

Loyihada har bir katta feature `App\Domain\{Ism}` ostida joylashadi (`Cargo`, `Carrier`, `Driver`, `Job`, `Employee`, `Attachments`), ichida `Models/`, `Enums/`, `Actions/`, `Policies/`, (kerak bo'lsa) `Exceptions/`. Yangi modul ham xuddi shunday joylashadi:

```
app/Domain/TruckMarket/
├── Models/
│   ├── TruckListing.php
│   ├── EngineDetail.php
│   ├── TransmissionDetail.php
│   ├── AxleDetail.php
│   ├── SuspensionComponent.php
│   ├── BrakeSystem.php
│   ├── ElectronicsDiagnostics.php
│   ├── FuelSystem.php
│   ├── Tire.php
│   ├── CabinFeature.php
│   ├── AccidentHistory.php
│   ├── MaintenanceRecord.php
│   ├── ListingDefect.php
│   ├── ListingMedia.php
│   ├── ListingDocument.php
│   └── TrustScoreLog.php
├── Enums/
│   ├── PriceType.php, MileageStatus.php, ConditionRating.php,
│   │   YesNoUnknown.php, TransmissionType.php, FuelType.php, ListingStatus.php,
│   │   SeverityLevel.php, MediaType.php, MediaCategory.php, DocumentType.php,
│   │   SuspensionComponentType.php, TirePosition.php
│   │   (sxemadagi 15 ENUM dan 13 tasi — `truck_type` va `currency_code`
│   │   endi enum emas, 0.4-bandga qarang: mos ravishda `transport_types`
│   │   va `currencies` jadvallariga FK)
├── Actions/
│   ├── CreateDraftListingAction.php
│   ├── PublishListingAction.php
│   ├── RecalculateCompletenessAction.php
│   ├── RecalculateTrustScoreAction.php
│   ├── MarkListingSoldAction.php
│   └── ArchiveListingAction.php
└── Policies/
    └── TruckListingPolicy.php   (CargoPolicy'dagi isOwnedBy() patterniga o'xshab)
```

## 2. Migratsiyalar — asosiy o'zgarishlar

### 2.1. `truck_listings` (eski `listings`)

```php
Schema::create('truck_listings', function (Blueprint $table) {
    $table->id();
    $table->morphs('seller');                 // seller_id, seller_type

    $table->foreignId('transport_type_id')->constrained();   // mavjud transport_types jadvali — yangi enum emas
    $table->string('brand', 60);
    $table->string('model', 100);
    $table->smallInteger('year_manufactured');
    $table->smallInteger('year_commissioned')->nullable();
    $table->string('vin', 17)->nullable();
    $table->boolean('vin_verified')->default(false);
    $table->string('plate_number', 20)->nullable();
    $table->boolean('plate_hidden')->default(true);

    $table->unsignedMediumInteger('country_id');   // cargos jadvalidagi from_country_id/from_state_id/from_city_id bilan bir xil naqsh
    $table->unsignedMediumInteger('state_id')->nullable();
    $table->unsignedMediumInteger('city_id');

    $table->decimal('price', 14, 2);
    $table->foreignId('currency_id')->constrained();   // mavjud currencies jadvali — cargos.currency_id bilan bir xil naqsh
    $table->string('price_type')->default('kelishiladi');
    $table->boolean('barter_allowed')->default(false);
    $table->boolean('credit_allowed')->default(false);
    $table->boolean('installment_allowed')->default(false);
    $table->string('contact_phone', 20);

    $table->unsignedInteger('mileage_km');
    $table->string('mileage_status')->default('aniqlanmagan');
    $table->unsignedInteger('mileage_at_last_service')->nullable();
    $table->string('service_history_exists')->default('bilmayman');

    $table->string('engine_condition_quick')->nullable();
    $table->string('transmission_condition_quick')->nullable();
    $table->string('tires_condition_quick')->nullable();
    $table->string('had_accident_quick')->default('bilmayman');

    $table->string('status')->default('qoralama');
    $table->unsignedTinyInteger('completeness_percent')->default(0);
    $table->unsignedTinyInteger('trust_score')->default(0);

    $table->timestamp('published_at')->nullable();
    $table->timestamps();

    $table->index(['transport_type_id', 'brand', 'state_id', 'price']);
    $table->index(['seller_type', 'seller_id']);

    $table->foreign('country_id')->references('id')->on('countries')->restrictOnDelete();
    $table->foreign('state_id')->references('id')->on('states')->nullOnDelete();
    $table->foreign('city_id')->references('id')->on('cities')->restrictOnDelete();
});
```

**E'tibor bering (tuzatildi):** xom sxemada `region`/`city` erkin `VARCHAR` edi. Loyihada `regions`/`subregions` jadvallari aslida **dunyo qit'alari** (Osiyo, Yevropa...) uchun ishlatiladi — O'zbekiston viloyati ma'nosida emas! To'g'ri geografik ierarxiya `countries → states (viloyat) → cities (shahar/tuman)` — aynan `cargos` jadvalida (`from_country_id`, `from_state_id`, `from_city_id`) ishlatilgani kabi. Shuning uchun `truck_listings` ham `country_id`/`state_id`/`city_id` ishlatadi, `region_id` emas.

### 2.2. Ixtiyoriy texnik jadvallar (2.3–2.13-bandlar)

`engine_details`, `transmission_details`, `axle_details`, `suspension_components`, `brake_system`, `electronics_diagnostics`, `fuel_system`, `tires`, `cabin_features`, `accident_history`, `maintenance_records`, `listing_defects` — **deyarli o'zgarishsiz** ko'chiriladi, faqat:
- `listing_id BIGINT REFERENCES listings(id)` → `truck_listing_id` ustuniga o'zgaradi (jadval nomi bilan mos);
- barcha ENUM ustunlar `string` bo'ladi (0.1-bandga qarang);
- jadval nomlari `truck_` prefiksi bilan (`truck_engine_details`, `truck_tires` va h.k.) — chunki loyihada boshqa domenlarda ham umumiy nomlar (`maintenance_records`, `documents`) to'qnashib qolishi mumkin.

### 2.3. `truck_listing_media` — Attachment orqali

```php
Schema::create('truck_listing_media', function (Blueprint $table) {
    $table->id();
    $table->foreignId('truck_listing_id')->constrained()->cascadeOnDelete();
    $table->foreignId('attachment_id')->constrained()->cascadeOnDelete();  // asl fayl — App\Domain\Attachments\Models\Attachment
    $table->string('media_type');       // photo | video
    $table->string('category');         // old, orqa, motor, vin, video_sovuq_ishga_tushirish, ...
    $table->smallInteger('sort_order')->default(0);
    $table->timestamps();
});
```

### 2.4. `truck_listing_documents` — redaction alohida saqlanadi

```php
Schema::create('truck_listing_documents', function (Blueprint $table) {
    $table->id();
    $table->foreignId('truck_listing_id')->constrained()->cascadeOnDelete();
    $table->foreignId('attachment_id')->constrained();     // asl (redact qilinmagan) fayl
    $table->string('doc_type');                             // DocumentType enum
    $table->string('file_url_redacted')->nullable();        // hosila fayl — admin panel tomonidan generatsiya qilinadi
    $table->boolean('is_redacted')->default(false);
    $table->timestamps();
});
```

COMMENT sifatida (Postgres emas, shuning uchun kod ichida docblock/PHPDoc orqali): **buyer-facing API hech qachon `attachment_id` orqali asl faylni qaytarmasligi kerak — faqat `file_url_redacted`, `is_redacted=true` bo'lgandagina.**

### 2.5. `trust_score_log`

```php
Schema::create('truck_listing_trust_score_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('truck_listing_id')->constrained()->cascadeOnDelete();
    $table->string('criterion', 60);
    $table->smallInteger('points');
    $table->timestamp('computed_at')->useCurrent();
});
```

---

## 3. Actor-tomonlama routing — mavjud pattern bo'yicha

Loyihada har bir actor uchun alohida route-fayl bor (`routes/api/carrier-cargo.php`, `driver-cargo.php` va h.k.), har biri `middleware('auth:{guard}')` bilan. Yangi modul ham shu tarzda **har bir sotuvchi guard uchun kirish nuqtasi** oladi (Admin sotuvchi emas — u faqat alohida moderatsiya route'iga ega, pastda), lekin bitta umumiy controller/action to'plamiga ishora qiladi (Cargo domenidagi kabi):

```php
// routes/api/truck-market.php
Route::middleware('auth:driver')->prefix('driver')->name('driver.truck-market.')->group(...);
Route::middleware('auth:organization')->prefix('organization')->name('organization.truck-market.')->group(...);
Route::middleware('auth:carrier')->prefix('carrier')->name('carrier.truck-market.')->group(...);

// Xaridor tomoni (ko'rish/qidirish) — auth shart emas, yoki istalgan guard bilan kirish mumkin bo'lishi kerak
Route::get('truck-listings', [PublicTruckListingController::class, 'index']);
Route::get('truck-listings/{id}', [PublicTruckListingController::class, 'show']);

// Admin — faqat moderatsiya, sotuvchi sifatida emas
Route::middleware('auth:admin')->prefix('admin')->name('admin.truck-market.')->group(...);
```

`TruckListing::seller()` — `morphTo()`, `Driver`/`Organization`/`Carrier` modellariga `truckListings(): MorphMany` relation qo'shiladi.

---

## 4. Bosqichma-bosqich amalga oshirish rejasi

| # | Bosqich | Natija |
|---|---|---|
| 1 | Enumlar (`App\Domain\TruckMarket\Enums\*`, 13 dona) | Sxemadagi barcha ENUM turlari PHP enumga aylanadi |
| 2 | Migratsiyalar (2-band) | `truck_listings` + 12 ta texnik jadval + media/document/trust-score jadvallari |
| 3 | Modellar + relationlar | `TruckListing::seller()` (morphTo), `engineDetail()`, `tires()` va h.k.; `Driver`/`Organization`/`Carrier`ga `truckListings()` qo'shish |
| 4 | `RecalculateCompletenessAction` / `RecalculateTrustScoreAction` | `listings.completeness_percent` va `trust_score`ni model event (`saved`) yoki alohida Action orqali qayta hisoblash |
| 5 | Actor-tomonlama controller+route (driver/organization/carrier/admin) | "Tezkor e'lon" (1-2 qadam, faqat `truck_listings`) va "Batafsil e'lon" (qo'shimcha jadvallar) uchun alohida endpoint yoki bitta endpoint + ixtiyoriy body qismlar |
| 6 | Public/xaridor-tomon qidiruv API | Filtrlash (`truck_type`, `brand`, `region_id`, narx oralig'i) — 2.1-banddagi indekslardan foydalanadi |
| 7 | Media/hujjat yuklash | Mavjud `Attachment` upload controller/service'idan foydalanish, faqat `truck_listing_media`/`truck_listing_documents` pivot yozuvini qo'shish |
| 8 | Reyting | Yangi kod kerak emas — mavjud `Review` + `reviews.php` route fayli, `reviewee_type` sifatida `driver`/`organization`/`carrier` qo'llab-quvvatlanadi (tekshirish kerak — hozircha faqat TransportOffer oqimida ishlatilgan bo'lishi mumkin) |
| 9 | Admin moderatsiya | `listing_status = 'moderatsiyada'` holatini ko'rib chiqish/tasdiqlash uchun `Admin\TruckListingController` |

---

## 5. Hal qilingan qarorlar (shu suhbatda tasdiqlandi)

- ✅ Admin sotuvchi bo'lmaydi — polymorphic `seller` ro'yxatida yo'q, faqat moderatsiya qiladi.
- ✅ `transport_types` va `currencies` mavjud jadvallari qayta ishlatiladi — yangi `truck_type`/`currency_code` enum kerak emas.
- ✅ **Reyting manbai:** `Review` allaqachon umumiy profil reytingi sifatida ishlatilyapti (`reviewable_id=null` holatida ham) — demak fura sotuvchisining reytingi uchun ham hech qanday qo'shimcha kod kerak emas, to'g'ridan-to'g'ri `Review::where('reviewee_type', ...)->avg('rating')` ishlatiladi.
- ✅ **`transport_types`:** bu jadval aynan fura turlarini saqlash uchun ekan (haydovchi/vakansiya konteksti bilan semantik ziddiyat yo'q) — `truck_listings.transport_type_id` sifatida to'g'ridan-to'g'ri ishlatilaveradi.

## 6. "Tezkor e'lon" vs "Batafsil e'lon" — API dizayni (hal qilindi)

**Qaror:** bitta "mega-endpoint" ham, ikkita butunlay ajratilgan oqim ham emas — **resurs darajasida bo'lish**: bitta "tezkor yaratish" endpoint + har bir ixtiyoriy texnik blok uchun alohida, mustaqil endpoint.

### 6.1. Tezkor yaratish — faqat majburiy maydonlar

```
POST /{guard}/truck-listings
```

Faqat `truck_listings` jadvalining o'zi (2.1-band) to'ldiriladi. `TruckListing` darhol yaratiladi (`status` — biznes qoidaga qarab `moderatsiyada` yoki `faol`), `completeness_percent` past qiymat bilan boshlanadi (masalan ~30-40%).

### 6.2. Har bir texnik blok — o'zining alohida endpointi

```
PUT  /{guard}/truck-listings/{id}/engine
PUT  /{guard}/truck-listings/{id}/transmission
PUT  /{guard}/truck-listings/{id}/axle
PUT  /{guard}/truck-listings/{id}/brakes
PUT  /{guard}/truck-listings/{id}/electronics
PUT  /{guard}/truck-listings/{id}/fuel-system
PUT  /{guard}/truck-listings/{id}/cabin
PUT  /{guard}/truck-listings/{id}/accident-history
POST /{guard}/truck-listings/{id}/tires
POST /{guard}/truck-listings/{id}/suspension-components
POST /{guard}/truck-listings/{id}/maintenance-records
POST /{guard}/truck-listings/{id}/defects
POST /{guard}/truck-listings/{id}/media
POST /{guard}/truck-listings/{id}/documents
```

Asosiy maydonlarni (narx, tavsif, status) keyinroq o'zgartirish uchun alohida:

```
PATCH /{guard}/truck-listings/{id}
```

### 6.3. Nega shunday, nega bitta "hamma narsani yubor" endpoint emas

- DB dizayni (har bir blok 1:1/1:N, ixtiyoriy) buni o'zi ko'rsatib turibdi — hammasini bitta so'rovga majburlash "2-3 daqiqada e'lon" g'oyasini buzadi.
- Sotuvchi e'lon **e'lon qilingandan KEYIN ham** qaytib kirib, masalan bir hafta o'tib motor haqida ma'lumot qo'shishi kerak — bu faqat mustaqil endpointlar bilan tabiiy ishlaydi.
- Loyiha konventsiyasiga mos: `Cargo`/`TransportOffer` domenida har bir operatsiya uchun tor maqsadli Action bor (`CreateTransportOfferRequestAction`, `AcceptTransportOfferRequestAction`...) — bitta "mega-update" Action emas.
- `completeness_percent`/`trust_score` har bir blok saqlangandan keyin `RecalculateCompletenessAction`/`RecalculateTrustScoreAction` orqali qayta hisoblanadi — "78% to'liq" indikatori har bir qadamda real vaqtda o'sib boradi.

### 6.4. Kod tarafida: bitta `{section}` controller emas, har biri alohida

Bitta `TruckListingDetailController` + `{section}` route-parametri (`match($section)` bilan tarqatish) tanlanmaydi — chunki har bir blokning validatsiya qoidalari (Form Request) tubdan farq qiladi (`engine.horsepower` bilan `tires.tread_percent` solishtirib bo'lmaydi). Bitta umumiy controller baribir ichida katta `match`ga majbur bo'lardi — bu `services-redesign.md`da tanqid qilingan "7 marta takrorlangan kod" muammosining aksi, ya'ni soxta soddalik. Shuning uchun har bir blok — o'zining kichik controlleri + Form Request + Action.
