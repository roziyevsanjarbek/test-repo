# Xaritalar: EGS yuklari, zapravkalar, chegaralar — mobil ilova uchun

> **Bu hujjat kim uchun:** Driver mobil ilovasi dasturchisi va uning AI yordamchisi uchun. Bu
> `road-map-backend.md` va `fuel-stations-map.md` (mobil tomondan yozilgan topshiriqlar) ga backend javobi:
> nima qilindi, endpointlar, javob namunalari, cheklovlar va tekshiruv ro'yxati.
>
> Oxirgi yangilanish: 2026-12-04. Backend commit: `faa60b9` (`feature/cargo-logistics`), `frontend` branchga
> ham merge qilingan.

---

## 0. Qisqacha

| # | Qatlam | Endpoint | Holat |
|---|---|---|---|
| 1 | EGS yuklari | `GET /api/loads/map` | ✅ Yangi |
| 1 | EGS yuklari | `GET /api/loads/{id}` | ✅ Yangi |
| 2 | Zapravkalar | `GET /api/fuel-stations/map` | ✅ Topshiriq shakliga keltirildi |
| 2 | Zapravkalar | `GET /api/fuel-stations/{id}` | ✅ Yangi |
| 3 | Chegaralar | `GET /api/checkpoints/statistics` | ✅ Yangi maydonlar qo'shildi, eskilari joyida |
| 4 | Stoyankalar | `/driver/parkings/*` | O'zgarish yo'q |
| 5 | Marketplace yuklari | `/driver/marketplace/cargos/map` | O'zgarish yo'q |

Ilovada nima qilish kerak:

1. EGS yuklari xaritasini `GET /api/loads?page=1` dan **`GET /api/loads/map`** ga o'tkazing; nuqta bosilganda
   kartochka — **`GET /api/loads/{id}`** (2-bo'lim).
2. Zapravka qatlamini **`GET /api/fuel-stations/map`** ga o'tkazing; kartochka — **`GET /api/fuel-stations/{id}`**
   (3-bo'lim). "Menga yaqin" ro'yxati hozirgidek `GET /api/fuel-stations?lat&lng&radius_km` dan.
3. Chegaralar xaritasida `/checkpoints/statistics` ning yangi maydonlaridan foydalaning: `date`, `in_queue`,
   `passed`, `canceled`, `country{}` (4-bo'lim).

---

## 1. Umumiy qoidalar

### 1.1. Avtorizatsiya

Hamma endpointlar haydovchi tokeni bilan (`Authorization: Bearer <token>`), boshqa driver endpointlari kabi.

### 1.2. Javob konverti

Yangi endpointlar har doim konvertda qaytadi:

```json
{ "success": true, "message": "…", "data": … }
```

### 1.3. Xarita endpointlari (loads/map, fuel-stations/map)

Stoyankalar (`/driver/parkings/map`) bilan **aynan bir xil mexanizm** — ilovadagi umumiy kodni ishlating.

**So'rov:**

| Parametr | Majburiy | Izoh |
|---|---|---|
| `min_lat`, `max_lat` | ha | Janub/shimol, `-90..90`, `max_lat ≥ min_lat` |
| `min_lng`, `max_lng` | ha | G'arb/sharq, `-180..180`, `max_lng ≥ min_lng` |
| `zoom` | yo'q | `0..20`, butun son. Standart `6` |
| qatlam filtrlari | yo'q | 3.1-bo'limga qarang (EGS yuklarida filtr yo'q) |

**Javob elementlari** — ikki turdan biri:

```json
{ "type": "cluster", "lat": 41.30311, "lng": 69.27957, "count": 42 }
{ "type": "load", "id": 5512, "lat": 41.2995, "lng": 69.2401, "title": "Sement, 20 t" }
```

**Klasterlash qoidalari:**

- **Zoom 12 va undan yuqori** — hamma nuqta alohida keladi, klaster yo'q.
- **Zoom 12 dan past** — grid: katak = `360 / 2^zoom / 4` gradus. Katakda 1 ta nuqta bo'lsa — nuqtaning o'zi,
  2 va undan ko'p bo'lsa — `cluster`.
- Klaster `lat`/`lng` — ichidagi nuqtalarning **o'rtachasi** (katak markazi emas), ya'ni klaster haqiqiy
  nuqtalar ustida turadi.
- `count` har doim `≥ 2` va **filtrdan keyingi** son.
- Bitta javobda **ko'pi bilan ~500 element**. Ko'p bo'lsa server katakni o'zi kattalashtiradi.
- Klaster ichini olish uchun alohida endpoint yo'q: klaster bosilsa zoom'ni `+2` qilib qayta so'rang.
- Hududda hech narsa bo'lmasa — `200`, `"data": []`.
- Koordinatalar har doim **son** (float).

> Eslatma: JSON'da butun koordinata `-35.0` emas, `-35` bo'lib keladi — bu ham son, `parseFloat` shart emas.

### 1.4. Xatolar

| Kod | Qachon | Javob |
|---|---|---|
| 401 | Token yo'q yoki eskirgan | `{"message": "Unauthenticated."}` |
| 404 | `{id}` topilmadi | `{"success": false, "message": "… not found", "data": null}` |
| 422 | Noto'g'ri bbox, zoom yoki filtr | Laravel validatsiya javobi, `errors` bilan |
| 502 | EGS CRM javob bermadi (faqat `/api/loads/*`) | `{"message": "EGS loads are unavailable right now"}` |

422 misoli — `?min_lat=50&max_lat=40&min_lng=60&max_lng=70&zoom=25&fuel_types[]=water`:

```json
{
  "message": "The max lat field must be greater than or equal to 50. (and 2 more errors)",
  "errors": {
    "max_lat": ["The max lat field must be greater than or equal to 50."],
    "zoom": ["The zoom field must be between 0 and 20."],
    "fuel_types.0": ["The selected fuel_types.0 is invalid."]
  }
}
```

### 1.5. Sanalar

Yangi va o'zgargan maydonlarda sanalar **millisekundgacha** (mikrosekund emas — Hermes uchun):

- `fuel_stations.last_synced_at` → `"2026-12-01T01:00:00.000+05:00"`
- `checkpoints/statistics … updated_at` → `"2026-11-30T04:30:00.000Z"` (UTC)

---

## 2. EGS yuklari

### 2.1. Ma'lumot qayerdan keladi — muhim

EGS yuklari bizning bazada emas, **tashqi Zanjeer CRM**'dan keladi. CRM'da o'n minglab yuk bor, ularning
ko'pi allaqachon eskirgan. Shuning uchun xarita:

- CRM'dan **eng yangi 300 ta** yukni oladi (carrier panelidagi EGS xaritasi bilan bir xil manba);
- ularni serverda **5 daqiqa** keshlaydi — xaritani surish CRM'ga qayta so'rov yubormaydi;
- **koordinatasi yo'q yoki noto'g'ri** (`null`, `0,0`) yuklarni xaritaga chiqarmaydi — hamma EGS yukida yuk
  olish koordinatasi bo'lavermaydi.

Natija: haydovchi endi 1-sahifani emas, oxirgi 300 ta yukning **hammasini** xaritada ko'radi.
"Klasterlar yig'indisi = CRM'dagi jami yuklar soni" degan tekshiruv **bajarilmaydi** — yig'indi = oxirgi 300 ta
ichidan koordinatasi bor va hududga tushganlar soni.

### 2.2. `GET /api/loads/map`

Parametrlar — 1.3-bo'limdagidek. Qo'shimcha filtr yo'q (hozirgi `GET /api/loads` da ham filtr yo'q).
Nuqta — yuk olish joyi.

```
GET /api/loads/map?min_lat=37&max_lat=46&min_lng=55&max_lng=74&zoom=6
```

```json
{
  "success": true,
  "message": "Loads loaded successfully.",
  "data": [
    { "type": "cluster", "lat": 41.31, "lng": 69.25, "count": 3 },
    { "type": "load", "id": 4, "lat": 39.65, "lng": 66.96, "title": "Paxta" }
  ]
}
```

| Maydon | Turi | Izoh |
|---|---|---|
| `type` | `"cluster"` \| `"load"` | |
| `lat`, `lng` | float | Klasterda — o'rtacha nuqta (6 xonagacha yaxlitlangan) |
| `count` | int | Faqat klasterda |
| `id` | int | Faqat yukda. Kartochka uchun `GET /api/loads/{id}` |
| `title` | string \| null | Faqat yukda. Yuk nomi (`/api/loads` dagi `title`) |

### 2.3. `GET /api/loads/{id}`

Bitta yuk — hozirgi `GET /api/loads` ro'yxat elementi bilan **bir xil maydonlar**, faqat koordinatalar **son**.

```
GET /api/loads/5512
```

```json
{
  "success": true,
  "message": "Load loaded successfully.",
  "data": {
    "database": "zanjeer_api",
    "id": 5512,
    "title": "Sement, 20 t",
    "from_lat": 41.2995,
    "from_lng": 69.2401,
    "cargo_address": "Tashkent",
    "to": "Almaty",
    "transport_type_name": "Тентованный прицеп",
    "count_of_cars": 1,
    "status_name": 1,
    "load_time_from": "2026-12-05",
    "load_time_to": null,
    "operator_phone_number": "+998901112233",
    "operator_fio": "Operator"
  }
}
```

- Yuk **xaritadagi 300 ta ichidan** qidiriladi. Xarita nuqtasidan ochilganda har doim topiladi. Topilmasa
  (yuk ro'yxatdan chiqib ketgan) — `404 {"success": false, "message": "Load not found", "data": null}`.
  Ilova "Yuk endi mavjud emas" deb kartochkani yopib, xaritani yangilashi mumkin.
- `transport_type_name` kartochkada aniq: tent bo'lmagan yukda `null`. (Eski `/api/loads` ro'yxatida u har doim
  "Тентованный прицеп" bo'lib keladi — bu eski xato, eski versiyalar uchun tegilmadi.)

### 2.4. `GET /api/loads` — o'zgarmadi

Eski ilova versiyalari uchun hech narsa o'zgarmadi: `from_lat`/`from_lng` u yerda hali ham **satr** (`"41.31"`).
Yangi endpointlarda ular son.

---

## 3. Zapravkalar

### 3.1. `GET /api/fuel-stations/map`

Parametrlar — 1.3-bo'limdagidek, qo'shimcha filtrlar:

| Parametr | Majburiy | Izoh |
|---|---|---|
| `fuel_types[]` | yo'q | Takrorlanadi: `fuel_types[]=diesel&fuel_types[]=methane`. **Kamida bittasi** bor zapravkalar qoladi |
| `country` | yo'q | ISO-2, masalan `KZ` (katta-kichik harf farqi yo'q) |

`fuel_types[]` qiymatlari: `octane_80`, `octane_91`, `octane_92`, `octane_95`, `octane_98`, `diesel`, `gas`,
`methane`, `propane`, `electric`. Boshqa qiymat — **422**. Vergul bilan (`fuel_types=diesel,methane`) — **422**.

OSM bir xil yoqilg'ini har xil yozadi, server buni o'zi hisobga oladi:

| Kalit | OSM'dagi qaysi yozuvlarni ham topadi |
|---|---|
| `electric` | `electric`, `electricity` |
| `methane` | `methane`, `metan`, `cng` |
| `gas` | `gas`, `lpg` |
| `propane` | `propane`, `propan` |

```
GET /api/fuel-stations/map?min_lat=37&max_lat=46&min_lng=55&max_lng=74&zoom=6&fuel_types[]=diesel
```

```json
{
  "success": true,
  "message": "Fuel stations loaded successfully.",
  "data": [
    { "type": "cluster", "lat": 41.30311, "lng": 69.27957, "count": 42 },
    { "type": "fuel_station", "id": 81234, "lat": 41.2995, "lng": 69.2401, "name": "UzGasOil", "brand": null }
  ]
}
```

| Maydon | Turi | Izoh |
|---|---|---|
| `type` | `"cluster"` \| `"fuel_station"` | Avval `"station"` edi — endi `"fuel_station"` |
| `lat`, `lng` | float | |
| `count` | int | Faqat klasterda |
| `id` | int | Faqat zapravkada. Kartochka uchun `GET /api/fuel-stations/{id}` |
| `name`, `brand` | string \| null | Faqat zapravkada. OSM'dan, ko'pincha `null` — ilova "Zapravka" deb yozadi |

Eski `fuel_type=diesel` (bitta qiymat) parametri ham hali ishlaydi, lekin yangi kodda `fuel_types[]` ishlating.

### 3.2. `GET /api/fuel-stations/{id}`

| Parametr | Majburiy | Izoh |
|---|---|---|
| `lat`, `lng` | yo'q (ikkalasi birga) | Berilsa — haydovchigacha `distance_km` (to'g'ri chiziq, 0.1 km aniqlikda) |

Javob — `GET /api/fuel-stations` ro'yxat elementi bilan **bir xil shakl**, `distance_km` har doim bor
(`lat`/`lng` berilmasa `null`):

```
GET /api/fuel-stations/81234?lat=41.31&lng=69.24
```

```json
{
  "success": true,
  "message": "Fuel station loaded successfully.",
  "data": {
    "id": 81234,
    "name": "UzGasOil",
    "brand": null,
    "country_code": "UZ",
    "country_name": "O'zbekiston",
    "country_flag": "https://flagcdn.com/w80/uz.png",
    "latitude": 41.2995,
    "longitude": 69.2401,
    "address": "Amir Temur ko'chasi, 12",
    "fuel_types": ["diesel", "octane_92", "methane"],
    "distance_km": 1.2,
    "last_synced_at": "2026-12-01T01:00:00.000+05:00"
  }
}
```

Topilmasa (OSM sinxronlashda o'chgan) — `404 {"success": false, "message": "Fuel station not found", "data": null}`.

### 3.3. `GET /api/fuel-stations?lat&lng&radius_km` — o'zgarmadi

"Menga yaqin" ro'yxati va eski versiyalar uchun shakl o'zgarmadi. U kodda har doim konvert bilan qaytadi
(`success`, `data`, `meta`). Yagona farq: `last_synced_at` endi millisekundgacha (1.5-bo'lim).

---

## 4. Chegaralar: `GET /api/checkpoints/statistics`

Har bir elementga `/driver/nearby` dagi shakl **qo'shildi**. Eski maydonlar olib tashlanmadi — eski versiyalar
ishlayveradi.

```
GET /api/checkpoints/statistics?date=2026-11-30
```

```json
{
  "success": true,
  "data": [
    {
      "checkpoint_id": 12,
      "checkpoint": "Yallama",
      "country_code": "UZ",
      "country_name": "O'zbekiston",
      "country_flag": "https://flagcdn.com/w80/uz.png",
      "latitude": 41.5,
      "longitude": 69.4,
      "total": 3,
      "updated_at": "2026-11-30T04:30:00.000Z",

      "id": 12,
      "name": "Yallama",
      "country": { "code": "UZ", "name": "O'zbekiston", "flag": "https://flagcdn.com/w80/uz.png" },
      "date": "2026-11-30",
      "in_queue": 3,
      "passed": 2,
      "canceled": 1
    }
  ],
  "meta": { "total_checkpoints": 1, "total_cars": 3 }
}
```

| Maydon | Holat | Izoh |
|---|---|---|
| `checkpoint_id`, `checkpoint`, `country_code`, `country_name`, `country_flag`, `latitude`, `longitude`, `total` | eski | O'zgarmadi |
| `distance_km` | eski | Faqat `lat`/`lng` berilganda |
| `updated_at` | o'zgardi | Endi millisekundgacha, UTC (`…000Z`) |
| `id`, `name` | **yangi** | `/driver/nearby` dagidek |
| `country` | **yangi** | `{ code, name, flag }`; davlati yo'q punktda `null` |
| `date` | **yangi** | Raqamlar qaysi kunga tegishli (`YYYY-MM-DD`) — so'ralgan `date`, berilmasa bugun |
| `in_queue`, `passed`, `canceled` | **yangi** | O'sha kun bo'yicha, `/driver/nearby` dagidek |

Eslatmalar:

- `date` parametri berilmasa, endpoint **bugungi** kunni oladi (avvalgidek). Bugun ma'lumot hali kelmagan bo'lsa,
  punkt ro'yxatda bo'lmaydi — eski navbat bugungidek ko'rinmaydi. `date` maydoni bilan ilova ma'lumot kunini
  aniq biladi.
- `total` — so'ralgan `status` bo'yicha son (standart `in_queue`), shuning uchun standart holatda `total = in_queue`.
- Chegaralar uchun bbox xarita endpointi yo'q — punktlar kam, ilova o'zi klasterlaydi (topshiriqdagidek).

---

## 5. Hali qilinmagani

| Talab | Holat |
|---|---|
| `congestion` (low / medium / high / critical) | Qilinmadi: punktlarning o'tkazish qobiliyati haqida ma'lumot yo'q. Ilova hozircha o'z chegaralari bilan hisoblaydi |
| Davlat nomini `Accept-Language` bo'yicha tarjima | Qilinmadi: `country.name` hozircha o'zbekcha. `country.code` (ISO-2) har doim bor — ilova o'zi tarjima qilsin |
| `/api/loads` da sonli koordinatalar | Eski versiyalar uchun ataylab o'zgartirilmadi; yangi `/api/loads/map` va `/api/loads/{id}` da son |
| Xarita javobini serverda keshlash | Zapravkalarda kerak bo'lmadi: `latitude, longitude` indeksi bor. EGS yuklari 5 daqiqa keshlanadi |

---

## 6. Savollaringizga javoblar

1. **Bazada nechta zapravka va EGS yuki bor?** Zapravkalar ~47 ming ta (OSM; RU, UZ, KZ, KG, TJ, TM, TR, CN, SG, LT, BY). EGS yuklari
   CRM'da o'n minglab, lekin xaritaga eng yangi 300 tasi chiqadi (2.1-bo'lim).
2. **`/api/loads/{id}` va `/api/fuel-stations/{id}` bormidi?** Yo'q edi — endi bor (2.3 va 3.2-bo'limlar).
3. **Hamma EGS yukida koordinata bormi?** Yo'q, ba'zilarida bo'sh yoki `0,0`. Bunday yuklar xaritaga chiqmaydi.
4. **Chegara navbati qanchalik tez yangilanadi?** Navbat ma'lumotini tashqi scraper yozadi; aniq oralig'ini
   backend jamoasidan alohida so'rang. Har 2 daqiqada so'rash ortiqcha emas — `updated_at` va `date` bo'yicha
   eski ma'lumotni belgilang.

---

## 7. Tekshiruv ro'yxati (QA)

- [ ] `/api/loads/map`, O'zbekiston (`37..46`, `55..74`, zoom 6): asosan klasterlar, ≤ 500 element.
- [ ] `/api/loads/map` zoom 13: faqat `"type": "load"`.
- [ ] Xaritadagi yuk bosilganda `/api/loads/{id}` kartochkani ochadi; `from_lat`/`from_lng` — son.
- [ ] `/api/fuel-stations/map` zoom 13 (Toshkent markazi): faqat `"type": "fuel_station"`.
- [ ] Klaster bosilganda zoom +2 bilan qayta so'rov, klaster ochiladi.
- [ ] `fuel_types[]=diesel&fuel_types[]=methane`: har bir natijada kamida bittasi bor.
- [ ] `country=KZ`: faqat Qozog'iston zapravkalari.
- [ ] `max_lat < min_lat`, `zoom=25`, `fuel_types[]=water`, `fuel_types=diesel,methane` — 422.
- [ ] Bo'sh hudud — 200, `"data": []`.
- [ ] `/api/fuel-stations/{id}?lat&lng` — `distance_km` to'ldirilgan; `lat`/`lng`siz — `null`.
- [ ] Mavjud bo'lmagan `{id}` — 404 (yuk ham, zapravka ham).
- [ ] `/checkpoints/statistics`: `date`, `in_queue`, `passed`, `canceled`, `country` bor; eski `total`,
      `checkpoint`, `country_flag` ham joyida.
- [ ] Eski `/api/loads`, `/api/fuel-stations`, `/checkpoints/statistics` eski versiyada ishlaydi.

Ma'lumot bor hududlar: zapravkalar OSM'dan shu davlatlar bo'yicha sinxronlanadi — RU, UZ, KZ, KG, TJ, TM, TR,
CN, SG, LT, BY (test serverda qaysi davlatlar sinxronlanganini backenddan so'rang; O'zbekiston bbox'i
`37..46`, `55..74` dan boshlang). EGS yuklari — oxirgi 300 ta yukka bog'liq, vaqt o'tishi bilan o'zgaradi.
