# Yaqin atrofda: chegaralar, stoyanka, zapravka (mobil ilova)

> **Bu hujjat kim uchun:** haydovchi mobil ilovasi dasturchisi uchun. Bitta so'rov bilan haydovchi turgan
> joyga eng yaqin **3 ta chegara** (bugungi navbati bilan), **1 ta stoyanka** va **1 ta zapravka** olinadi.
>
> Oxirgi yangilanish: 2026-11-23. JSON namunasi lokal serverdagi haqiqiy javobdan olingan (Toshkent markazi).
>
> Batafsil ekranlar uchun: stoyankalar `docs/api/truck-parkings-mobile.md`, zapravkalar
> `docs/api/fuel-station-map-frontend.md`. Postman: `docs/postman/IziDriver_Mobile_API.postman_collection.json`
> → `1. Haydovchi → Yaqin atrofda`.

---

## 1. Endpoint

```
GET /api/driver/nearby?lat=41.311&lng=69.279
Authorization: Bearer {driver_token}
Accept: application/json
```

| Parametr | Majburiy | Ma'nosi |
|---|---|---|
| `lat` | ha | haydovchining kenglik koordinatasi (GPS), -90..90 |
| `lng` | ha | haydovchining uzunlik koordinatasi (GPS), -180..180 |

Koordinatani telefon GPS'idan oling. Server haydovchining saqlangan joylashuviga qaramaydi.

## 2. Javob

```json
{
  "success": true,
  "message": "Nearby places loaded successfully.",
  "data": {
    "location": { "lat": 41.311, "lng": 69.279 },
    "checkpoints": [
      {
        "id": 34,
        "name": "Капланбек - Навои",
        "country": { "code": "UZ", "name": "O'zbekiston", "flag": "https://flagcdn.com/w80/uz.png" },
        "latitude": 41.455849,
        "longitude": 69.206451,
        "in_queue": 0,
        "passed": 0,
        "canceled": 0,
        "updated_at": null,
        "date": "2026-09-11",
        "distance_km": 17.2
      },
      {
        "id": 33,
        "name": "Казыгурт - Майский",
        "country": { "code": "UZ", "name": "O'zbekiston", "flag": "https://flagcdn.com/w80/uz.png" },
        "latitude": 41.525128,
        "longitude": 69.406062,
        "in_queue": 258,
        "passed": 4,
        "canceled": 0,
        "updated_at": "2026-09-11T10:28:20+05:00",
        "date": "2026-09-11",
        "distance_km": 26.1
      },
      {
        "id": 32,
        "name": "Б. Конысбаева - Яллама",
        "country": { "code": "UZ", "name": "O'zbekiston", "flag": "https://flagcdn.com/w80/uz.png" },
        "latitude": 40.971184,
        "longitude": 68.72802,
        "in_queue": 101,
        "passed": 0,
        "canceled": 0,
        "updated_at": "2026-09-11T10:27:44+05:00",
        "date": "2026-09-11",
        "distance_km": 59.6
      }
    ],
    "parking": {
      "id": 12517,
      "name": "АЗC Ақжол",
      "company": null,
      "country": { "code": "KZ", "name": "Qozog'iston", "flag": "https://flagcdn.com/w80/kz.png" },
      "latitude": 41.4338872,
      "longitude": 69.1145157,
      "address": null,
      "nearest_town": null,
      "zip": null,
      "road": "М-32",
      "security_level": 1,
      "comfort_level": 1,
      "assessment": "self_assessed",
      "services": ["fuel", "hotel", "cafe", "sanitary"],
      "slots": null,
      "tariff": { "hour": null, "day": null, "currency": null },
      "contacts": { "phone": null, "email": null, "website": null },
      "distance_km": 19.4,
      "source": "IRU TRANSPark",
      "synced_at": "2026-10-21T11:39:36+05:00"
    },
    "fuel_station": {
      "id": 17288,
      "name": null,
      "brand": null,
      "country": { "code": "UZ", "name": "O'zbekiston", "flag": "https://flagcdn.com/w80/uz.png" },
      "latitude": 41.2944769,
      "longitude": 69.2907321,
      "address": null,
      "fuels": [],
      "fuel_types": [],
      "distance_km": 2.1,
      "synced_at": "2026-09-10T14:22:56+05:00"
    }
  }
}
```

| Kalit | Turi | Topilmasa |
|---|---|---|
| `checkpoints` | ro'yxat (3 tagacha), eng yaqini birinchi | `[]` |
| `parking` | bitta obyekt | `null` |
| `fuel_station` | bitta obyekt | `null` |

## 3. Maydonlar

### `checkpoints`: 3 ta eng yaqin chegara

| Maydon | Ma'nosi |
|---|---|
| `id`, `name` | chegara punkti |
| `country` | qaysi davlat tomonida: `code`, `name` (haydovchi tilida emas, o'zbekcha), `flag` (rasm URL) |
| `latitude`, `longitude` | xaritada ko'rsatish yoki marshrut uchun |
| `in_queue` | navbatda turgan mashinalar soni |
| `passed` | o'sha kuni o'tgan mashinalar soni |
| `canceled` | bekor qilinganlar |
| `date` | navbat ma'lumoti qaysi kunga tegishli. Bugun ma'lumot hali kelmagan bo'lsa, oxirgi ma'lumotli kun |
| `updated_at` | navbat oxirgi marta qachon yangilangan (o'sha kuni yozuv bo'lmasa `null`) |
| `distance_km` | haydovchidan to'g'ri chiziq bo'yicha masofa, km |

`date` bugungi kun bo'lmasa, navbat raqamini "eski ma'lumot" deb ko'rsating, masalan: "Navbat: 258 (11-sentabr holatiga)".

Haydovchi uchun foydali ko'rinish: 3 ta chegarani yonma-yon, masofa va navbat bilan ko'rsating. Shunda
haydovchi yaqinroq, lekin navbati katta chegara bilan sal uzoqroq, lekin bo'sh chegara o'rtasida tanlay oladi.

### `parking`: eng yaqin stoyanka

Obyekt `GET /api/driver/parkings` ro'yxatidagi element bilan bir xil. Maydonlar, xizmat ikonkalari va
darajalar `docs/api/truck-parkings-mobile.md` da yozilgan. Muhimlari:

- `distance_km`: masofa, km
- `security_level`, `comfort_level`: 0–5 yulduz
- `services`: xizmatlar ro'yxati
- `tariff`, `contacts`: ko'pincha `null`, bo'sh bo'lsa ko'rsatmang
- `source`: "IRU TRANSPark". Stoyanka ko'rsatilgan joyda manbani yozish majburiy

Kartochka bosilganda to'liq ma'lumot uchun `GET /api/driver/parkings/{id}`.

### `fuel_station`: eng yaqin zapravka

| Maydon | Ma'nosi |
|---|---|
| `name`, `brand` | nomi va brendi. OpenStreetMap'dan keladi, ko'pincha ikkalasi ham `null`. Unda "Zapravka" deb yozing |
| `fuels` | yoqilg'i guruhlari: `diesel`, `petrol`, `lpg`, `methane`, `adblue`, `electric`. Ko'pincha bo'sh `[]` |
| `fuel_types` | aniq turlar: `diesel`, `octane_92`, `lpg`... |
| `address` | ko'pincha `null` |
| `distance_km` | masofa, km |

## 4. Qanday ishlaydi

- Chegaralar masofa bo'yicha saralanadi, eng yaqini birinchi. Koordinatasi bor chegaralar orasidan tanlanadi.
- Stoyanka va zapravka avval 50 km ichidan, keyin 300 km ichidan, keyin cheklovsiz qidiriladi. Shuning uchun
  haydovchi hamma narsadan uzoqda bo'lsa ham eng yaqini keladi, faqat `distance_km` katta bo'ladi.
  Bazada umuman yo'q bo'lsagina `null` keladi.
- Stoyanka boshqa davlatda bo'lishi mumkin (masalan Toshkentdan eng yaqin stoyanka Qozog'iston tomonida).
  `country` ni ko'rsating.
- Masofa to'g'ri chiziq bo'yicha, yo'l bo'yicha emas. "~19 km" deb ko'rsatgan ma'qul.

## 5. Qachon chaqirish kerak

- "Yaqin atrofda" ekrani yoki bosh ekrandagi blok ochilganda.
- Haydovchi sezilarli joy o'zgartirganda (masalan 5 km dan ko'p). Har GPS yangilanishida chaqirmang.
- "Yangilash" (pull-to-refresh) bosilganda.

## 6. Xatolar

| Kod | Qachon |
|---|---|
| 401 | token yo'q yoki eskirgan: `POST /api/auth/refresh` |
| 422 | `lat` yoki `lng` yo'q yoki noto'g'ri. `errors.lat` / `errors.lng` |

GPS ruxsati berilmagan bo'lsa, so'rov yubormang. "Joylashuvga ruxsat bering" xabarini ko'rsating.

## 7. Ma'lumot qayerdan keladi

| Nima | Manba | Yangilanishi |
|---|---|---|
| Chegara navbati | chegara saytidan scraper | scraper ishlagan sayin |
| Stoyankalar | IRU TRANSPark | har kecha 01:00 (`transpark:sync`) |
| Zapravkalar | OpenStreetMap | qo'lda: `php artisan fuel-stations:sync` |
