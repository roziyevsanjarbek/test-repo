# Stoyankalar (yuk mashinalari to'xtash joylari) — mobil ilovaga qo'shish

> **Bu hujjat kim uchun:** Driver mobil ilovasi dasturchisi va uning AI yordamchisi uchun. Unda haydovchi
> ilovasiga "Stoyankalar" bo'limini qo'shish uchun kerak bo'lgan hamma narsa bor: endpointlar, maydonlar,
> ekranlar, xarita mantiqi, tarjimalar va tekshiruv ro'yxati.
>
> Oxirgi yangilanish: 2026-11-16. Endpointlar va JSON namunalari lokal serverdagi haqiqiy javoblardan olingan.
>
> Qisqa inglizcha texnik qo'llanma: `docs/api/truck-parkings.md`. Postman: `docs/postman/POSTMAN_CHANGELOG.md`
> (2026-10-21 yozuvi).

---

## 0. Qisqacha: nima qilish kerak

1. Haydovchi ilovasiga **"Stoyankalar"** ekranini qo'shing: xarita (asosiy) va ro'yxat (5-bo'lim).
2. Xaritani **ko'rinib turgan hudud bo'yicha** yuklang: har pan/zoom'dan keyin `GET driver/parkings/map`
   (6-bo'lim).
3. **"Menga yaqin"** ro'yxati: GPS koordinata bilan `GET driver/parkings?lat&lng&radius_km` (7-bo'lim).
4. **Filtrlar:** davlat, xizmatlar (bir nechtasi birga), minimal xavfsizlik darajasi, qidiruv (8-bo'lim).
5. **Stoyanka kartochkasi** (bottom sheet): darajalar, xizmatlar, narx, telefon, marshrut, yaqin stoyankalar
   (9-bo'lim).
6. Har bir ekranda **"Manba: IRU TRANSPark"** yozuvini ko'rsating (majburiy).

To'liq vazifalar ro'yxati 13-bo'limda.

---

## 1. Bu nima va ma'lumot qayerdan keladi

Stoyankalar ma'lumoti **IRU TRANSPark** (https://transpark-app.iru.org/) katalogidan olinadi. Server uni har kecha
soat 01:00 da avtomatik yangilaydi. Ilova faqat **o'qiydi**, hech narsa yozmaydi va o'zgartirmaydi.

| Davlat | Stoyankalar soni (taxminan) |
|---|---|
| Rossiya (RU) | 3 200 |
| Qozog'iston (KZ) | 635 |
| Litva (LT) | 85 |
| Belarus (BY) | 83 |
| Qirg'iziston (KG) | 64 |
| Turkiya (TR) | 23 |
| Tojikiston (TJ) | 15 |
| O'zbekiston (UZ) | 3 |
| Turkmaniston (TM) | 1 |

Jami ~4 100 ta. **O'zbekistonda TRANSPark'da atigi 3 ta stoyanka bor**, asosiy foyda RU va KZ yo'nalishlarida.

**Ma'lumot to'liqligi haqida muhim:**

- Nomi, koordinata, xizmatlar va darajalar **hamma** stoyankada bor.
- Telefon, narx, joylar soni, email va sayt — faqat egasi kiritgan bo'lsa bor. Ko'p stoyankada ular `null`.
  Ilova `null`ni xatosiz ko'rsatishi shart ("Ko'rsatilmagan").
- Matnlar (nom, manzil, narx) **egasi qanday yozgan bo'lsa shunday** keladi: rus, qozoq, ingliz, litva tillarida.
  Ularni tarjima qilmang.

---

## 2. Endpointlar

Hammasi **haydovchi tokeni** bilan ishlaydi (`auth:driver`), boshqa driver endpointlari kabi:

```
Authorization: Bearer <driver_token>
Accept: application/json
```

| Metod | Yo'l | Vazifasi |
|---|---|---|
| GET | `/api/driver/parkings/summary` | Umumiy sonlar: davlatlar, xizmatlar, darajalar |
| GET | `/api/driver/parkings/map` | Xarita nuqtalari (klaster yoki bitta stoyanka) |
| GET | `/api/driver/parkings` | Sahifalangan ro'yxat, filtrlar, eng yaqinlari |
| GET | `/api/driver/parkings/{id}` | Bitta stoyanka + 50 km ichidagi 6 ta yaqini |

Javob formati (boshqa driver endpointlari bilan bir xil):

```json
{ "success": true, "message": "…", "data": … }
```

Ro'yxatda qo'shimcha `pagination` bor (5-bo'lim).

---

## 3. Stoyanka obyekti (Parking)

Ro'yxat qatori, kartochka va `nearby` elementlari — hammasi shu shaklda:

```json
{
  "id": 12751,
  "name": "Transport Agency \"Transinter\"",
  "company": null,
  "country": { "code": "KZ", "name": "Qozog'iston", "flag": "https://flagcdn.com/w80/kz.png" },
  "latitude": 43.2838455,
  "longitude": 76.9213076,
  "address": "103/6 Ryskulova str.",
  "nearest_town": "Almaty",
  "zip": null,
  "road": null,
  "security_level": null,
  "comfort_level": null,
  "assessment": null,
  "services": ["guard", "fences", "lighting", "fuel", "hotel", "cafe", "sanitary"],
  "slots": null,
  "tariff": { "hour": null, "day": "250", "currency": "KZT" },
  "contacts": { "phone": "(7272) 559 977", "email": null, "website": null },
  "distance_km": 5.6,
  "source": "IRU TRANSPark",
  "synced_at": "2026-10-21T11:39:36+05:00"
}
```

| Maydon | Turi | Izoh |
|---|---|---|
| `id` | int | Bizning ID. Kartochka uchun `GET /parkings/{id}` |
| `name` | string | Har doim bor. Kirill yoki lotin bo'lishi mumkin |
| `company` | string \| null | Egasi (kompaniya) |
| `country` | object \| null | `code` — ISO-2, `name` — **faqat o'zbekcha lotin**, `flag` — PNG havola |
| `latitude`, `longitude` | float | Har doim bor |
| `address`, `nearest_town`, `zip` | string \| null | Manzil qismlari |
| `road` | string \| null | Yo'l raqami, masalan `"A15, E85"`, `"М-41"` |
| `security_level` | int 0–5 \| null | Xavfsizlik darajasi. `null` = baholanmagan |
| `comfort_level` | int 0–5 \| null | Qulaylik darajasi. `null` = baholanmagan |
| `assessment` | string \| null | `self_assessed` (egasi baholagan), `certified` (sertifikatlangan), `null` |
| `services` | string[] | Xizmatlar kalitlari (4-bo'lim). Bo'sh massiv bo'lishi mumkin |
| `slots` | int \| null | Joylar soni |
| `tariff.hour`, `tariff.day` | string \| null | **Erkin matn** (10-bo'lim) |
| `tariff.currency` | string \| null | ISO valyuta kodi: `EUR`, `RUB`, `KZT`… (eski `LTL` ham uchraydi) |
| `contacts.phone` | string \| null | Har xil formatda: `"+370 315 71090"`, `"87273831783"`, `"(7272) 559 977"` |
| `contacts.email`, `contacts.website` | string \| null | Sayt `http` siz kelishi mumkin: `"www.durga.lt"` |
| `distance_km` | float \| null | Faqat ro'yxat `lat`+`lng` bilan so'ralganda va `nearby` ichida |
| `source` | string | Har doim `"IRU TRANSPark"` — ekranda ko'rsating |
| `synced_at` | ISO 8601 \| null | Oxirgi yangilanish |

> **Diqqat:** `country.name` server tomonidan faqat o'zbekcha keladi. Ilova tili rus/ingliz bo'lsa,
> davlat nomini `country.code` bo'yicha ilovaning o'zida tarjima qiling.

---

## 4. Xizmatlar (`services`)

13 ta kalit. Ro'yxat tartibi summary'da ham shu:

| Kalit | O'zbekcha | Ўзбекча | Русский | English | Ikonka taklifi (Material) |
|---|---|---|---|---|---|
| `guard` | Qo'riqlash 24/7 | Қўриқлаш 24/7 | Охрана 24/7 | 24/7 guard | `security` / `lock` |
| `fences` | To'siq | Тўсиқ | Ограждение | Fences | `fence` |
| `video` | Video kuzatuv | Видео кузатув | Видеонаблюдение | Video | `videocam` |
| `lighting` | Yoritish | Ёритиш | Освещение | Lighting | `light_mode` |
| `fuel` | Yoqilg'i | Ёқилғи | Топливо | Fuel | `local_gas_station` |
| `electricity` | Elektr ulanishi | Электр уланиши | Электричество | Electric hook-up | `electrical_services` |
| `dangerous_goods` | Xavfli yuk | Хавфли юк | Опасные грузы | Dangerous goods | `warning` |
| `cafe` | Kafe | Кафе | Кафе | Café | `local_cafe` |
| `hotel` | Mehmonxona | Меҳмонхона | Гостиница | Hotel | `hotel` |
| `sanitary` | Dush va hojatxona | Душ ва ҳожатхона | Душ и туалет | Showers & toilets | `shower` |
| `wash` | Yuvish | Ювиш | Мойка | Truck wash | `local_car_wash` |
| `repair` | Ta'mirlash | Таъмирлаш | Ремонт | Repair | `build` |
| `medical` | Tibbiy yordam | Тиббий ёрдам | Медпомощь | Medical aid | `medical_services` |

Noma'lum kalit kelsa (kelajakda qo'shilishi mumkin), ilova yiqilmasin — uni shunchaki ko'rsatmang.

---

## 5. Ro'yxat: `GET /api/driver/parkings`

| Parametr | Majburiy | Izoh |
|---|---|---|
| `lat`, `lng` | yo'q (birga) | Berilsa: **eng yaqini birinchi**, har qatorda `distance_km` |
| `radius_km` | yo'q | `lat`/`lng` bilan, `1..2000`. Tavsiya: 50 |
| `country` | yo'q | ISO-2, masalan `KZ` |
| `services[]` | yo'q | Takrorlanadi: `services[]=guard&services[]=video`. **Hammasi** bo'lishi shart |
| `min_security` | yo'q | `1..5` — kamida shu xavfsizlik darajasi |
| `min_comfort` | yo'q | `1..5` — kamida shu qulaylik darajasi |
| `search` | yo'q | Nom, kompaniya, manzil, shahar, yo'l raqami (`E30`, `М-5`) |
| `page` | yo'q | 1 dan |
| `per_page` | yo'q | `1..100`, standart 25 |

`lat`/`lng` berilmasa, tartib: avval darajasi borlar (yuqori daraja birinchi), keyin davlat va nom bo'yicha.

Namuna — Olmaotadan 100 km ichida, qo'riqlanadiganlar:

```
GET /api/driver/parkings?lat=43.2389&lng=76.8897&radius_km=100&services[]=guard&per_page=2
```

```json
{
  "success": true,
  "message": "Parkings loaded successfully.",
  "data": [
    { "id": 12751, "name": "Transport Agency \"Transinter\"", "distance_km": 5.6, "…": "3-bo'limdagi obyekt" },
    { "id": 12259, "name": "Керуен Сарай", "road": "А-2", "security_level": 3, "comfort_level": 2, "distance_km": 12, "…": "…" }
  ],
  "pagination": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 2,
    "total": 5,
    "from": 1,
    "to": 2,
    "links": {
      "first": "…/api/driver/parkings?page=1",
      "last": "…/api/driver/parkings?page=3",
      "prev": null,
      "next": "…/api/driver/parkings?page=2"
    }
  }
}
```

Cheksiz scroll uchun: `pagination.current_page < pagination.last_page` bo'lsa, keyingi sahifani so'rang.

---

## 6. Xarita: `GET /api/driver/parkings/map`

~4 100 nuqtani birdaniga chizib bo'lmaydi. Shuning uchun server **faqat ko'rinib turgan hudud** uchun nuqta
qaytaradi: uzoqdan qaralganda klasterlar, yaqinlashganda alohida stoyankalar.

| Parametr | Majburiy | Izoh |
|---|---|---|
| `min_lat`, `max_lat` | ha | Ko'rinib turgan hudud: janub/shimol (`-90..90`, `max ≥ min`) |
| `min_lng`, `max_lng` | ha | G'arb/sharq (`-180..180`, `max ≥ min`) |
| `zoom` | yo'q | `0..20`, Google/Mapbox zoom'i, **butun songa yaxlitlang**. Standart 6 |
| `country`, `services[]`, `min_security`, `min_comfort` | yo'q | Ro'yxatdagi filtrlar bilan bir xil |

Javobdagi har bir element ikki turdan biri:

```json
{ "type": "cluster", "lat": 42.90273666923, "lng": 74.56624207436, "count": 39 }
```

```json
{ "type": "parking", "id": 12259, "lat": 43.2272563, "lng": 76.7427584,
  "name": "Керуен Сарай", "security_level": 3, "comfort_level": 2 }
```

- **`cluster`** → raqamli doira (`count`). Bosilganda kamerani shu nuqtaga olib boring va zoom'ni +2 qiling.
  Klaster uchun alohida so'rov yo'q.
- **`parking`** → "P" pin. Bosilganda `GET /parkings/{id}` bilan kartochkani oching (9-bo'lim).
- **Zoom 12 va undan yuqori**da hamma nuqta `parking` bo'lib keladi (ko'pi bilan 500 ta).
- Pastroq zoom'da ham yolg'iz turgan stoyanka `parking` bo'lib kelishi mumkin — ikkala turni ham chizing.

**Qachon so'rash kerak:** kamera to'xtaganda (`onCameraIdle` / `onRegionChangeComplete`), **250–300 ms debounce**
bilan. Har yangi so'rovdan oldin eskisini bekor qiling (cancel token). Faqat ekran ochilganda bir marta so'ramang.

**Antimeridian:** ko'rinish 180° chiziqdan o'tsa (`west > east`), `min_lng=-180&max_lng=180` yuboring.

```dart
// Flutter + google_maps_flutter misoli
Future<void> onCameraIdle() async {
  _debounce?.cancel();
  _debounce = Timer(const Duration(milliseconds: 250), () async {
    final b = await mapController.getVisibleRegion();
    final zoom = (await mapController.getZoomLevel()).round();
    final wraps = b.southwest.longitude > b.northeast.longitude;
    _cancel?.cancel();
    _cancel = CancelToken();
    final res = await dio.get('/driver/parkings/map', cancelToken: _cancel, queryParameters: {
      'min_lat': b.southwest.latitude, 'max_lat': b.northeast.latitude,
      'min_lng': wraps ? -180 : b.southwest.longitude,
      'max_lng': wraps ? 180 : b.northeast.longitude,
      'zoom': zoom,
      if (filters.country != null) 'country': filters.country,
      if (filters.services.isNotEmpty) 'services[]': filters.services,
      if (filters.minSecurity != null) 'min_security': filters.minSecurity,
    });
    renderPoints(res.data['data']);
  });
}
```

> Dio'da massiv parametr `services[]` nomi bilan yuborilishi kerak: `services[]=guard&services[]=video`.
> `services=guard,video` (vergul bilan) server tomonidan **qabul qilinmaydi** (422).

---

## 7. "Menga yaqin"

1. Joylashuvga ruxsat so'rang. Ruxsat bo'lmasa, oddiy ro'yxat yoki xaritani ko'rsating va bir qatorli izoh bering.
2. `GET /api/driver/parkings?lat=..&lng=..&radius_km=50` — natija eng yaqinidan boshlab, `distance_km` bilan.
3. Radius tanlovi: 10 / 25 / 50 / 100 / 250 km. Natija bo'sh bo'lsa: "50 km ichida stoyanka topilmadi" va
   radiusni oshirish tugmasi.
4. Xaritada haydovchining o'z nuqtasini alohida belgi bilan ko'rsating, kamerani unga zoom 11 da qo'ying.

Haydovchi yo'lda ketayotgan bo'lsa, eng foydali stsenariy — **ekran ochilishi bilan "Menga yaqin"**
(ruxsat bo'lsa). Masofa to'g'ri chiziq bo'yicha hisoblanadi, yo'l bo'yicha emas.

---

## 8. Filtrlar

Bir xil filtrlar ro'yxatga ham, xaritaga ham yuboriladi. Bottom sheet ko'rinishida qiling:

- **Davlat** — summary'dagi `countries` ro'yxatidan chiplar (bayroq + nom + son). Bitta tanlanadi.
- **Xizmatlar** — 13 ta chip, **bir nechtasini** tanlash mumkin. Tanlanganlarning **hammasi** bor stoyankalar qoladi.
  Tez tanlov uchun yuqoriga qo'ying: Qo'riqlash, Video kuzatuv, Dush va hojatxona, Kafe.
- **Xavfsizlik darajasi** — "Har qanday" / "Kamida 1/5" … "Kamida 5/5" → `min_security`.
- **Qidiruv** (faqat ro'yxatda) — 300 ms debounce bilan `search`.
- "Filtrlarni tozalash" tugmasi. Filtr faol bo'lsa, filtr ikonkasida nuqta yoki son ko'rsating.

Filtr o'zgarganda: ro'yxat 1-sahifadan qayta yuklanadi, xarita joriy hudud uchun qayta so'raydi.

---

## 9. Stoyanka kartochkasi: `GET /api/driver/parkings/{id}`

3-bo'limdagi obyekt + `nearby` (50 km ichidagi 6 tagacha stoyanka, eng yaqini birinchi, har birida
`distance_km`). Topilmasa — `404`.

Kartochka tuzilishi (yuqoridan pastga):

1. **Sarlavha:** bayroq + davlat + yo'l raqami (`road`) chipi; `name` (katta); `company` (kichik, kulrang).
2. **Tugmalar:**
   - **Yo'l ko'rsatish** — tashqi navigatorni ochadi (Google Maps: `https://www.google.com/maps/dir/?api=1&destination=LAT,LNG`;
     Yandex Navigator o'rnatilgan bo'lsa: `yandexnavi://build_route_on_map?lat_to=LAT&lon_to=LNG`).
   - **Qo'ng'iroq qilish** — faqat `contacts.phone` bo'lsa. `tel:` ga raqamdan `+` va raqamlardan boshqa hamma
     belgini olib tashlab bering: `"(7272) 559 977"` → `tel:7272559977`.
3. **Uchta plitka:** Xavfsizlik (5 bo'lakli ko'rsatkich + `3/5`), Qulaylik (xuddi shunday), Joylar soni.
   Daraja `null` bo'lsa — "Baholanmagan".
4. **Baholash belgisi:** `self_assessed` → "Egasi baholagan" (ko'k), `certified` → "Sertifikatlangan" (yashil),
   `null` → "Baholanmagan" (kulrang). Ostida bir qator izoh (12-bo'limdagi matnlar).
5. **Xizmatlar** — ikonka + nom chiplari. Bo'sh bo'lsa: "Xizmatlar ko'rsatilmagan".
6. **Narx** — "Soatiga" / "Sutkasiga" (10-bo'lim). Ikkalasi ham `null` bo'lsa: "Narx ko'rsatilmagan".
7. **Aloqa** — telefon (`tel:`), email (`mailto:`), sayt (brauzer; `http` bo'lmasa `https://` qo'shing).
   Hammasi `null` bo'lsa: "Aloqa ma'lumoti ko'rsatilmagan".
8. **Joylashuv** — manzil (+ `zip`), eng yaqin shahar, yo'l, koordinata (nusxa olish mumkin), yangilangan sana.
9. **Yaqin atrofda (50 km)** — `nearby` ro'yxati: nom, xizmat ikonkalari, `distance_km`. Bosilsa — o'sha
   stoyanka kartochkasi ochiladi.
10. Eng pastda: **"Manba: IRU TRANSPark. Xizmatlar, narx va darajalarni stoyanka egasi o'zi kiritgan."**

> Telefon, email va sayt **stoyanka egasiga tegishli** ma'lumot. Ularni faqat ko'rsating va bosilganda
> oching — boshqa joyga saqlamang va ulashmang.

---

## 10. Narx (`tariff`) — erkin matn

Egasi narxni xohlagancha yozgan. Haqiqiy misollar:

| `tariff.hour` | `tariff.day` | `tariff.currency` |
|---|---|---|
| `"one hour is free"` | `"36h - 10 €"` | `"EUR"` |
| `"3 - MIN 10"` | `"15"` | `"EUR"` |
| `null` | `"250"` | `"KZT"` |
| `"2"` | `"487"` | `"LTL"` |

Ko'rsatish qoidasi (veb-paneldagi bilan bir xil):

- Matnni **o'zgartirmasdan** ko'rsating, raqamga aylantirishga urinmang.
- Matnda raqam bor, lekin valyuta belgisi (`€ $ ₽ ₸ £ ₺`) ham, valyuta kodi ham bo'lmasa, oxiriga `currency` ni
  qo'shing: `"250"` + `KZT` → `"250 KZT"`. `"36h - 10 €"` o'zgarmaydi.

```dart
String? tariffText(String? text, String? currency) {
  if (text == null || text.isEmpty) return null;
  final hasDigit = RegExp(r'\d').hasMatch(text);
  final hasSign = RegExp(r'[€$₽₸£₺]').hasMatch(text);
  if (currency != null && hasDigit && !hasSign && !text.contains(currency)) return '$text $currency';
  return text;
}
```

---

## 11. Umumiy sonlar: `GET /api/driver/parkings/summary`

Filtr ekranidagi davlat chiplari va sonlar uchun. Ma'lumot kuniga bir marta yangilanadi, shuning uchun ilova
sessiyasi davomida **keshlab qo'ying**.

```json
{
  "success": true,
  "message": "Parking summary loaded successfully.",
  "data": {
    "total": 4120,
    "with_details": 2570,
    "synced_at": "2026-10-21T13:44:20+05:00",
    "source": "IRU TRANSPark",
    "countries": [
      { "code": "RU", "name": "Rossiya", "flag": "https://flagcdn.com/w80/ru.png", "total": 3211 },
      { "code": "KZ", "name": "Qozog'iston", "flag": "https://flagcdn.com/w80/kz.png", "total": 635 }
    ],
    "services": [
      { "key": "guard", "count": 515 },
      { "key": "fences", "count": 451 }
    ],
    "security_levels": { "0": 154, "1": 269, "2": 27, "3": 23, "4": 2, "5": 3 }
  }
}
```

- `countries` — son bo'yicha kamayish tartibida. Chiplarni shu tartibda chiqaring.
- `services` — 13 ta, 4-bo'limdagi tartibda.
- `security_levels` — **har doim obyekt**, kalitlari `"0"`…`"5"` (satr). Qiymat — aynan shu darajadagi
  stoyankalar soni. Baholanmaganlar bu yerda sanalmaydi.
- `with_details` — telefon, narx kabi ma'lumoti allaqachon olingan stoyankalar soni.

---

## 12. Ekran matnlari

Ilovada 4 til bor. Veb-paneldagi matnlar bilan bir xil bo'lishi uchun shulardan foydalaning:

| Kalit | uz | uz_cyrillic | ru | en |
|---|---|---|---|---|
| Menyu | Stoyankalar | Стоянкалар | Стоянки | Truck parkings |
| Sarlavha | Yuk mashinalari stoyankalari | Юк машиналари стоянкалари | Стоянки для грузовиков | Truck parkings |
| Xarita / Ro'yxat | Xarita / Ro'yxat | Харита / Рўйхат | Карта / Список | Map / List |
| Menga yaqin | Menga yaqin | Менга яқин | Рядом со мной | Near me |
| Qidiruv | Nomi, kompaniya, shahar yoki yo'l | Номи, компания, шаҳар ёки йўл | Название, компания, город или трасса | Name, company, town or road |
| Barcha davlatlar | Barcha davlatlar | Барча давлатлар | Все страны | All countries |
| Har qanday xizmat | Har qanday xizmat | Ҳар қандай хизмат | Любые услуги | Any service |
| Kamida N/5 | Kamida {n}/5 | Камида {n}/5 | Не ниже {n}/5 | At least {n}/5 |
| Filtrlarni tozalash | Filtrlarni tozalash | Филтрларни тозалаш | Сбросить фильтры | Clear filters |
| Xavfsizlik | Xavfsizlik | Хавфсизлик | Охрана | Security |
| Qulaylik | Qulaylik | Қулайлик | Комфорт | Comfort |
| Joylar soni | Joylar soni | Жойлар сони | Мест | Slots |
| Baholanmagan | Baholanmagan | Баҳоланмаган | Без оценки | Not rated |
| Egasi baholagan | Egasi baholagan | Эгаси баҳолаган | Оценка владельца | Self-assessed |
| Sertifikatlangan | Sertifikatlangan | Сертификатланган | Сертифицирована | Certified |
| …egasi izohi | Darajalarni stoyanka egasining o'zi belgilagan. | Даражаларни стоянка эгасининг ўзи белгилаган. | Уровни указал сам владелец стоянки. | The levels were set by the parking owner. |
| …sertifikat izohi | Darajalar vakolatli tashkilot tomonidan tasdiqlangan. | Даражалар ваколатли ташкилот томонидан тасдиқланган. | Уровни подтверждены уполномоченной организацией. | The levels are confirmed by an authorised body. |
| …baholanmagan izohi | Xavfsizlik va qulaylik darajasi kiritilmagan. | Хавфсизлик ва қулайлик даражаси киритилмаган. | Уровни охраны и комфорта не указаны. | No security or comfort level given. |
| Yo'l ko'rsatish | Yo'l ko'rsatish | Йўл кўрсатиш | Проложить маршрут | Directions |
| Qo'ng'iroq qilish | Qo'ng'iroq qilish | Қўнғироқ қилиш | Позвонить | Call |
| Xizmatlar | Xizmatlar | Хизматлар | Услуги | Services |
| Narx | Narx | Нарх | Цена | Price |
| Soatiga / Sutkasiga | Soatiga / Sutkasiga | Соатига / Суткасига | За час / За сутки | Per hour / Per day |
| Narx yo'q | Narx ko'rsatilmagan | Нарх кўрсатилмаган | Цена не указана | No price given |
| Aloqa | Aloqa | Алоқа | Контакты | Contacts |
| Aloqa yo'q | Aloqa ma'lumoti ko'rsatilmagan | Алоқа маълумоти кўрсатилмаган | Контакты не указаны | No contacts given |
| Joylashuv | Joylashuv | Жойлашув | Расположение | Location |
| Manzil | Manzil | Манзил | Адрес | Address |
| Eng yaqin shahar | Eng yaqin shahar | Энг яқин шаҳар | Ближайший город | Nearest town |
| Yo'l | Yo'l | Йўл | Трасса | Road |
| Ko'rsatilmagan | Ko'rsatilmagan | Кўрсатилмаган | Не указан | Not given |
| Yaqin atrofda | Yaqin atrofda (50 km) | Яқин атрофда (50 км) | Рядом (50 км) | Nearby (50 km) |
| Yaqinda yo'q | 50 km ichida boshqa stoyanka yo'q | 50 км ичида бошқа стоянка йўқ | В радиусе 50 км других стоянок нет | No other parkings within 50 km |
| Bo'sh natija | Bu filtr bo'yicha stoyanka topilmadi | Бу филтр бўйича стоянка топилмади | По этому фильтру стоянок нет | No parkings match this filter |
| Radiusda yo'q | {n} km ichida stoyanka topilmadi | {n} км ичида стоянка топилмади | В радиусе {n} км стоянок нет | No parkings within {n} km |
| Manba | Manba: {source}. Xizmatlar, narx va darajalarni stoyanka egasi o'zi kiritgan. | Манба: {source}. Хизматлар, нарх ва даражаларни стоянка эгаси ўзи киритган. | Источник: {source}. Услуги, цены и уровни указал владелец стоянки. | Source: {source}. Services, prices and levels are given by the parking owner. |

Xizmat nomlari 4-bo'limda.

---

## 13. Vazifalar ro'yxati

**API qatlami**

- [ ] `ParkingRepository`: `summary()`, `list(filters, page)`, `map(bounds, zoom, filters)`, `get(id)`.
- [ ] `Parking`, `ParkingDetail` (+ `nearby`), `ParkingMapPoint` (`cluster` | `parking`), `ParkingSummary` modellari.
      `null` bo'lishi mumkin bo'lgan hamma maydon (3-bo'lim jadvali) nullable bo'lsin.
- [ ] `services[]` massiv parametr sifatida yuboriladi.
- [ ] Noma'lum `services` kaliti yoki `assessment` qiymati kelsa — yiqilmaslik.

**Ekranlar**

- [ ] Menyuga "Stoyankalar" bandi.
- [ ] Xarita: hudud bo'yicha yuklash, debounce, eski so'rovni bekor qilish, klaster va "P" pin, klaster bosilsa
      zoom +2, pin bosilsa kartochka.
- [ ] Ro'yxat: cheksiz scroll, qatorda nom, kompaniya, bayroq, xizmat ikonkalari (5–6 ta + "+N"), xavfsizlik
      darajasi, masofa ("Menga yaqin" rejimida).
- [ ] "Menga yaqin": GPS ruxsati, radius tanlovi, bo'sh natija holati.
- [ ] Filtr bottom sheet: davlat, xizmatlar (ko'p tanlov), minimal xavfsizlik, tozalash.
- [ ] Kartochka (bottom sheet yoki alohida ekran): 9-bo'limdagi 10 qism.
- [ ] Yo'l ko'rsatish (Google Maps / Yandex Navigator) va qo'ng'iroq (`tel:`).
- [ ] "Manba: IRU TRANSPark" — xarita/ro'yxat ekrani va kartochkada.
- [ ] 4 tilda matnlar (12-bo'lim), davlat nomlari `country.code` bo'yicha ilovada tarjima.

**Holatlar**

- [ ] Yuklanmoqda (skeleton), xato (qayta urinish tugmasi), bo'sh natija, internet yo'q.
- [ ] `401` → login ekrani (boshqa driver endpointlaridagidek).

---

## 14. Xatolar

| Kod | Qachon | Javob |
|---|---|---|
| `401` | Token yo'q yoki eskirgan | `{"message": "Unauthenticated."}` |
| `404` | `{id}` topilmadi (stoyanka TRANSPark'dan o'chirilgan bo'lishi mumkin) | `{"success": false, "message": "TruckParking not found"}` |
| `422` | Noto'g'ri filtr | `{"message": "…", "errors": {"services.0": […], "min_security": […], "lng": […]}}` |

`422` misoli — `?services[]=pool&min_security=9&lat=41`:

```json
{
  "message": "The min security field must be between 1 and 5. (and 2 more errors)",
  "errors": {
    "min_security": ["The min security field must be between 1 and 5."],
    "lng": ["The lng field is required when lat is present."],
    "services.0": ["The selected services.0 is invalid."]
  }
}
```

Stoyanka kartochkasi ochiq turganda `404` kelsa (kecha yangilanishda o'chgan), "Stoyanka endi mavjud emas"
deb yopib, xaritani yangilang.

---

## 15. Tekshiruv ro'yxati (QA)

- [ ] Ekran ochilganda xaritada klasterlar chiqadi; yaqinlashganda ular alohida "P" pinlarga bo'linadi.
- [ ] Xaritani surganda faqat to'xtagandan keyin bitta so'rov ketadi (debounce ishlaydi).
- [ ] "Qo'riqlash" + "Video kuzatuv" tanlansa, faqat ikkalasi ham bor stoyankalar qoladi (xaritada ham, ro'yxatda ham).
- [ ] "Kamida 3/5" — ro'yxatdagi hamma qatorda xavfsizlik ≥ 3.
- [ ] Olmaota yaqinida (43.24, 76.89) "Menga yaqin" 50 km — natija masofa bo'yicha o'sib boradi.
- [ ] Qidiruvda `E30` yoki `М-5` yozilsa, o'sha yo'ldagi stoyankalar chiqadi.
- [ ] Telefoni yo'q stoyankada "Qo'ng'iroq qilish" tugmasi ko'rinmaydi.
- [ ] Narx `"36h - 10 €"` o'zgarmasdan, `"250"` + `KZT` → `"250 KZT"` bo'lib ko'rinadi.
- [ ] Kirill nomli stoyanka (`"Керуен Сарай"`) to'g'ri ko'rinadi.
- [ ] `nearby` dagi stoyanka bosilsa, uning kartochkasi ochiladi.
- [ ] Rus tilida davlat nomlari ruscha (ilova tarjimasi), xizmatlar ruscha.
- [ ] "Manba: IRU TRANSPark" hamma joyda bor.
