# Truck Marketplace — e'lonni shikoyat qilish (moderatsiyaga tushirish)

> **Status: faqat taklif/reja hujjati.** Kodga hech qanday o'zgartirish kiritilmagan. Bu — `docs/architecture/truck-marketplace.md`da ochiq qoldirilgan "moderatsiya siyosati" qaroriga javob: **(b) erkin publish + shikoyat orqali moderatsiya** tanlandi (sotuvchi to'g'ridan-to'g'ri `faol` qila oladi, lekin xaridor uni yolg'on/fake deb shikoyat qilsa, e'lon moderatsiyaga tushadi).

## 0. Nega kerak

Hozir (`docs/architecture/truck-marketplace.md`, "Open decision" bandi): sotuvchi `.../publish` chaqirganda e'lon to'g'ridan-to'g'ri `faol` (active, xaridorlarga ko'rinadigan) holatga o'tadi — hech qanday admin tekshiruvi yo'q. Admin `approve`/`reject` endpointlari esa faqat `moderatsiyada` holatidagi e'lon uchun ishlaydi (`AdminTruckListingController::reject()` — status `IN_MODERATION` bo'lmasa `response.truck_listing.not_in_moderation` xatosini qaytaradi), lekin hech qanday kod e'lonni `moderatsiyada`ga o'tkazmaydi — bu holat "o'lik" (erishib bo'lmaydigan) edi.

**Qaror:** majburiy moderatsiya kiritilmaydi (sotuvchi erkin publish qila beradi). Buning o'rniga — xaridor tomonidan **shikoyat (report)** mexanizmi qo'shiladi: xaridor e'lonni "soxta/noto'g'ri ma'lumot" deb shikoyat qilsa, e'lon avtomatik `moderatsiyada`ga tushadi, admin ko'rib chiqib **rad etadi** (`reject` → `qoralama`ga qaytadi, sotuvchi ko'radi va tuzatishi mumkin) yoki **tasdiqlaydi** (`approve` → `faol`ga qaytadi, shikoyat asossiz bo'lgani uchun).

## 1. Qarorlar (shu suhbatda tasdiqlandi)

- ✅ Moderatsiya siyosati: **(b) erkin publish + shikoyat orqali moderatsiya** (majburiy pre-publish moderatsiya emas).
- ✅ Shikoyat sababi (`reason`): **erkin matn** — oldindan belgilangan variantlar ro'yxati (enum) kerak emas.
- ✅ Cheklov: **bitta xaridor (reporter) bitta e'lonni faqat bir marta** shikoyat qila oladi (takroriy shikoyat — `422`).
- ✅ Admin uchun tayyor infratuzilma allaqachon bor — yangi admin endpoint kerak emas, faqat mavjud `approve`/`reject` va `index(?status=moderatsiyada)` filtridan foydalaniladi.

## 2. Yangi jadval: `truck_listing_reports`

Loyihada tayyor generic "report/complaint" tizimi yo'q (`App\Models\Review` bor, lekin u reyting uchun — mos emas), shuning uchun `TruckMarket` domenining o'ziga xos, ixcham jadvali:

```php
Schema::create('truck_listing_reports', function (Blueprint $table) {
    $table->id();
    $table->foreignId('truck_listing_id')->constrained()->cascadeOnDelete();

    // Shikoyatchi — Driver | Carrier (Review'dagi
    // reviewer() morph patterniga o'xshab, ko'p-guard xaridor uchun)
    $table->morphs('reporter');

    $table->text('reason'); // erkin matn

    $table->timestamps();

    // Bitta reporter bitta listingni faqat bir marta shikoyat qiladi
    $table->unique(['truck_listing_id', 'reporter_id', 'reporter_type']);
});
```

## 3. Model: `App\Domain\TruckMarket\Models\TruckListingReport`

```php
class TruckListingReport extends Model
{
    protected $fillable = ['truck_listing_id', 'reason'];

    public function truckListing(): BelongsTo
    {
        return $this->belongsTo(TruckListing::class);
    }

    public function reporter(): MorphTo
    {
        return $this->morphTo();
    }
}
```

`TruckListing`ga qo'shiladigan relation (mavjud `trustScoreLogs()` patterniga o'xshab):

```php
public function reports(): HasMany
{
    return $this->hasMany(TruckListingReport::class);
}
```

## 4. Action: `App\Domain\TruckMarket\Actions\ReportListingAction`

```php
class ReportListingAction
{
    public function execute(TruckListing $listing, Model $reporter, string $reason): TruckListingReport
    {
        if ($listing->isOwnedBy($reporter)) {
            throw new ApiException('response.truck_listing.cannot_report_own_listing', [], 422);
        }

        if (! $listing->status->isPubliclyVisible()) {
            throw new ApiException('response.truck_listing.not_publicly_visible', [], 422);
        }

        if ($listing->reports()->where('reporter_id', $reporter->id)->where('reporter_type', $reporter->getMorphClass())->exists()) {
            throw new ApiException('response.truck_listing.already_reported', [], 422);
        }

        return DB::transaction(function () use ($listing, $reporter, $reason) {
            $report = $listing->reports()->create([
                'reporter_id' => $reporter->id,
                'reporter_type' => $reporter->getMorphClass(),
                'reason' => $reason,
            ]);

            $listing->update(['status' => ListingStatus::IN_MODERATION->value]);

            return $report;
        });
    }
}
```

## 5. Request validatsiyasi: `ReportTruckListingRequest`

```php
class ReportTruckListingRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
```

## 6. Route — mavjud guard tsikliga qo'shiladi

`routes/api/TruckMarket/truck-market.php`dagi mavjud `foreach (['driver', 'carrier'] as $guard)` blokiga:

```php
Route::post('/{id}/report', [TruckListingController::class, 'report'])->name('report');
```

(Nega `PublicTruckListingController`da emas — u auth'siz, shikoyatchi identifikatsiyasi shart, shuning uchun guardlangan `TruckListingController`da bo'ladi, sotuvchining o'z e'lonlarini boshqarish endpointlari joylashgan joyda.)

Controller metodi:

```php
public function report(ReportTruckListingRequest $request, int $id, ReportListingAction $reportListing): JsonResponse
{
    $listing = TruckListing::findOrFail($id);
    $reporter = $request->user(); // joriy guard'ning autentifikatsiya qilingan modeli

    $reportListing->execute($listing, $reporter, $request->validated('reason'));

    return $this->success(null, 'response.truck_listing.reported');
}
```

## 7. Admin tomoni — qo'shimcha kod deyarli kerak emas

- `AdminTruckListingController::index()` allaqachon `?status=` bo'yicha filtrlaydi — `?status=moderatsiyada` shikoyat qilingan e'lonlarni ko'rsatadi, hech qanday o'zgarish shart emas.
- `TruckListingResource::asOwner()` (admin ko'rinishi)ga `reports` (`whenLoaded('reports')`, har biri `reason` + kim shikoyat qilgani + sana) qo'shiladi — shu orqali admin nima uchun shikoyat qilinganini ko'radi.
- Admin qaror qabul qiladi: **`approve`** (shikoyat asossiz — e'lon qayta `faol`ga) yoki **`reject`** (shikoyat asosli, e'lon `qoralama`ga + `rejection_reason`) — ikkalasi ham allaqachon mavjud, o'zgarishsiz ishlatiladi.

## 8. Keyingi qadamlar (amalga oshirish paytida)

1. Migration + model + relation.
2. `ReportListingAction` + `ReportTruckListingRequest`.
3. Route + controller metodi (4 guard uchun).
4. `TruckListingResource::asOwner()`ga `reports` qo'shish.
5. `docs/api/truck-marketplace.md` + Postman collection yangilanadi.
6. `docs/architecture/truck-marketplace.md`dagi "Open decision" bandiga havola/eslatma qo'shiladi (qaror qabul qilingani haqida).
