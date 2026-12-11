# Yuk bozori va Client olib tashlandi: driver ilovasida nimani o'zgartirish kerak

> **Bu hujjat kim uchun:** Driver mobil ilovasi dasturchisi va uning AI yordamchisi uchun. Unda backend'dan nima
> o'chirilgani, qaysi javoblar o'zgargani va ilovada qaysi ekranlarni olib tashlash yoki yangilash kerakligi yozilgan.
>
> Oxirgi yangilanish: 2026-11-17. Endpointlar kod va testlar bilan solishtirilgan.
>
> Qisqa texnik ro'yxat: `docs/postman/POSTMAN_CHANGELOG.md` (2026-11-17 yozuvi). Bir martalik reyslar bo'yicha
> to'liq qo'llanma: `docs/api/cargo-trip-jobs.md`.

---

## 0. Qisqacha: nima qilish kerak

**Nima bo'ldi:** platformada endi hech kim yuk joylamaydi. **Yuk bozori** (yuklar ro'yxati, xaritasi, takliflar)
va **Client** (yuk egasi) roli butunlay olib tashlandi. Driver uchun qolganlari:

- **bir martalik reyslar** — carrier e'lon qiladi, driver ariza beradi;
- **reyslar** (assignment) va ularning **tracking**i;
- transport e'lonlari, servislar, vakansiyalar, TruckMarket, chat va boshqa hamma narsa — o'zgarmagan.

**Majburiy (ilova buzilmasligi uchun):**

1. Yuk bozori ekranlarini olib tashlang: yuklar ro'yxati, yuk xaritasi, yuk tafsiloti, "Taklif yuborish",
   "Mening takliflarim", "Rozilik so'rovlari" (2-bo'lim). Bu endpointlar endi `404` qaytaradi.
2. Reys ekranidan **"Rad etish"** tugmasini va **10 daqiqalik tasdiqlash taymerini** olib tashlang (3.1).
3. `documents_collected` qadamida **fayl yuklashni** olib tashlang — qadam qoldi, lekin hujjat qabul qilinmaydi (3.2).
4. Reys, bir martalik reys va tracking javoblaridan o'chirilgan maydonlarga tayanmang (3-bo'lim).
5. Transport e'loniga **so'rov yuborish** va uni **qaytarib olish** tugmalarini olib tashlang (4-bo'lim).
6. Saqlangan qidiruvda **"Yuk"** turini olib tashlang — faqat transport e'lonlari qoldi (5-bo'lim).
7. Noma'lum bildirishnoma turi kelsa ilova yiqilmasin; o'chirilgan turlar endi kelmaydi (6-bo'lim).

---

## 1. Endi platformada yuk qayerdan keladi

Faqat **EGS yuklari** (Zanjeer CRM'dan). Ular carrier panelida ko'rinadi, driver ilovasida yuk ro'yxati yo'q.
Driver ish topadigan joylar:

| Qayerda | Endpoint |
|---|---|
| Bir martalik reyslar | `GET /api/driver/marketplace/trip-jobs` |
| Vakansiyalar | o'zgarmagan (`docs/api/vacancy-hiring-mobile.md`) |
| Transport e'lonlari | o'zgarmagan (`GET /api/transport-offers/browse`) |

---

## 2. O'chirilgan endpointlar

Hammasi endi `404` qaytaradi:

| Endpoint | Ekran |
|---|---|
| `GET driver/marketplace/cargos`, `.../cargos/map`, `.../cargos/{id}` | Yuklar ro'yxati, xaritasi, tafsiloti |
| `POST driver/marketplace/cargos/{id}/contact` | "Egasi bilan bog'lanish" |
| `POST driver/marketplace/cargos/{id}/offers` | "Taklif yuborish" |
| `GET driver/marketplace/offers`, `.../offers/{id}`, `POST .../offers/{id}/withdraw` | "Mening takliflarim" |
| `GET driver/marketplace/consent-requests`, `POST .../{id}/grant`, `POST .../{id}/decline` | "Rozilik so'rovlari" |
| `POST driver/marketplace/assignments/{id}/decline` | Reysni "Rad etish" |
| `POST transport-offers/{id}/requests` | Transport e'loniga so'rov yuborish |
| `POST transport-offer-requests/{id}/withdraw` | So'rovni qaytarib olish |
| `GET lookup/cargo-document-types` | Yuk hujjati turlari |
| `GET dashboard/cargos*` | Ommaviy yuk dashboardi (ilova ishlatgan bo'lsa) |

`GET dashboard/stats` javobidan `cargos` kaliti olib tashlandi.

---

## 3. Reyslar: nima qoldi, nima o'zgardi

**Qolgan endpointlar** (manzillar o'zgarmagan):

| Metod | URL | Nima qiladi |
|---|---|---|
| `GET` | `/api/driver/marketplace/assignments` | Mening reyslarim (`?active=1`) |
| `GET` | `/api/driver/marketplace/assignments/{id}` | Reys tafsiloti |
| `POST` | `/api/driver/marketplace/assignments/{id}/confirm` | Reysni tasdiqlash |
| `POST` | `/api/driver/marketplace/assignments/{id}/status` | Keyingi qadam |
| `GET` | `/api/driver/marketplace/assignments/{id}/tracking` | Tracking |
| `POST` | `/api/driver/marketplace/assignments/{id}/review` | Carrier'ga baho |
| `POST` | `/api/driver/marketplace/location` | GPS |
| `GET` | `/api/driver/marketplace/trip-jobs`, `/{id}` | Bir martalik reyslar |
| `POST` | `/api/driver/marketplace/trip-jobs/{id}/apply` | Ariza berish |
| `GET` | `/api/driver/marketplace/trip-job-applications`, `/{id}` | Mening arizalarim |
| `POST` | `/api/driver/marketplace/trip-job-applications/{id}/withdraw` | Arizani qaytarib olish |

Har bir reys endi **carrier'ning bir martalik reysidan** chiqadi: carrier arizangizni qabul qilganda yaratiladi.
Carrier keyin reysdagi haydovchini o'z xodimiga almashtirishi mumkin.

### 3.1 Reys tasdiqlash

- **"Rad etish" endpointi o'chdi.** Reysdan voz kechish kerak bo'lsa, haydovchi carrier bilan gaplashadi; carrier
  boshqa haydovchini qo'yadi (driver `cargo_trip_unassigned` bildirishnomasini oladi).
- **10 daqiqalik taymer yo'q.** `confirm` ixtiyoriy va muddatsiz; reys tasdiqlanmasa ham avtomatik bekor bo'lmaydi.
- Birinchi qadam (`status`) yuborilganda reys o'zi `started` holatiga o'tadi.

### 3.2 Holat qadamlari

Qadamlar zanjiri o'zgarmagan, `documents_collected` ham bor. Lekin:

- `POST .../status` endi **`documents[]` qabul qilmaydi** — oddiy JSON: `status`, `latitude`, `longitude`, `notes`,
  `metadata`. Multipart forma kerak emas.
- Javobdagi tarix yozuvida **`documents`** maydoni yo'q.
- Har bir qadam haqida endi **carrier'ga** bildirishnoma boradi (avval yuk egasiga borardi).

### 3.3 O'chirilgan maydonlar

| Javob | O'chirilgan maydonlar | O'rniga |
|---|---|---|
| Reys (`assignments`, `assignments/{id}`, `confirm`) | `cargo_id`, `cargo_offer_id`, `is_external_trip`, `cargo` | `cargo_trip_job_id`, `trip_job` (marshrut, yuk nomi, sanalar), `price` = bir martalik reys to'lovi |
| Tracking (`.../tracking`) | `cargo_id`, `required_documents` | `assignment_id`, `route.from`/`route.to` (bir martalik reysdan) |
| Tracking tarixi (`status_history[]`) | `documents` | — |
| Bir martalik reys (`trip-jobs`) | `type` (`internal`/`external`), `cargo_id`, `cargo` | `route` har doim to'ldirilgan |
| Bir martalik reyslar filtri | `?type=` | `from_country_id`, `from_city_id`, `to_country_id`, `to_city_id`, `transport_type_id`, `min_pay`, `max_pay`, `pay_currency_id`, `sort` (o'zgarmagan) |

Agar ilova `is_external_trip` bo'yicha shoxlanayotgan bo'lsa: endi **har doim** "tashqi" shakl — marshrutni
`trip_job.route` dan oling.

### 3.4 Baholar

Reys bo'yicha baho faqat **driver ↔ carrier**: `POST .../assignments/{id}/review` carrier'ga baho qo'yadi
(o'zgarmagan). Yuk egasiga (client) baho endi yo'q. Baho kategoriyalaridan `payment_punctuality` va
`accurate_cargo_info` olib tashlandi — ular faqat client uchun edi.

---

## 4. Transport e'lonlari

Driver e'lon joylaydi va unga kelgan so'rovlarni boshqaradi — **o'zgarmagan**:
`GET transport-offer-requests`, `POST .../{id}/accept`, `.../reject`, `.../complete`, `.../reviews`.

So'rovlarni avval client yuborardi. Endi bu endpointlar o'chdi; keyinchalik so'rovlar **boshqa ilovadan API orqali**
keladi. Hozircha yangi so'rov kelmaydi, shuning uchun ro'yxat bo'sh bo'lishi normal holat.

- E'lon kartochkasidan "So'rov yuborish" va "So'rovni qaytarib olish" tugmalarini olib tashlang.
- `GET transport-offer-requests/{id}/requester` (so'rovchi kartochkasi) o'chdi. So'rovchining asosiy ma'lumoti
  ro'yxatdagi har bir so'rovning `requester` maydonida bor: `type`, `id`, `name`, `rating`, `rating_count`.
  `type` endi `client` bo'lmaydi; noma'lum turni oddiy matn sifatida ko'rsating.

---

## 5. Saqlangan qidiruvlar

- `search_type` faqat **`transport_offer`**. `cargo` yuborilsa `422`.
- `filters.cargo_class` olib tashlandi.
- Ilovada "Yuk" turi va "Yuk klassi" filtrini olib tashlang. Eski `cargo` turidagi saqlangan qidiruvlar serverdan
  o'chiriladi.

---

## 6. Bildirishnomalar

**Endi kelmaydigan turlar:** `cargo_offer_accepted`, `cargo_offer_rejected`, `cargo_offer_lost`,
`cargo_offer_reopened`, `cargo_updated`, `cargo_cancelled`, `cargo_driver_reviewed`, `cargo_assignment_*`, rozilik
(consent) turlari. `notifiable_type` `cargo` yoki `cargo_offer` bo'lgan bildirishnomalar kelmaydi; eskilari
serverdan o'chiriladi.

**Qolgan reys turlari** (hammasi `notifiable_type: "cargo_trip_job"`):

| `type` | Qachon |
|---|---|
| `cargo_trip_application_accepted` | Carrier arizangizni qabul qildi — reys yaratildi |
| `cargo_trip_application_rejected` | Ariza rad etildi |
| `cargo_trip_application_lost` | Carrier boshqa haydovchini tanladi |
| `cargo_trip_job_cancelled` | Carrier bir martalik reysni bekor qildi |
| `cargo_trip_assigned` | Carrier sizni reysga qo'ydi (haydovchi almashtirilganda) |
| `cargo_trip_unassigned` | Carrier sizni reysdan olib, boshqasini qo'ydi |

Bosilganda qayerga o'tish:

| `type` | Ekran |
|---|---|
| `cargo_trip_application_accepted`, `cargo_trip_assigned` | "Mening reyslarim" (`GET driver/marketplace/assignments?active=1`) — reys shu yerda |
| `cargo_trip_application_rejected`, `cargo_trip_application_lost`, `cargo_trip_job_cancelled` | "Mening arizalarim" (`GET driver/marketplace/trip-job-applications`) |
| `cargo_trip_unassigned` | "Mening reyslarim" (reys ro'yxatda `cancelled` bo'ladi) |

`notifiable_id` — bir martalik reysning id'si. Lekin `GET driver/marketplace/trip-jobs/{id}` faqat **e'lon qilingan**
(`published`) ishni qaytaradi; qabul qilingan yoki bekor qilingan ish uchun `404` keladi — shuning uchun yuqoridagi
ro'yxatlarga o'ting.

**Push sozlamalari** (`docs/api/notification-settings-mobile.md`): `cargo` kategoriyasi kaliti o'zgarmadi, lekin
endi **"Reyslar"** deb ataladi va faqat yuqoridagi reys bildirishnomalarini qamraydi. Nom va izoh serverdan keladi —
ilovada hech narsa o'zgartirish shart emas.

---

## 7. Eski ilova versiyalari

Eski versiya o'chirilgan endpointni chaqirsa `404` oladi. Ilova bunda yiqilmasligi kerak: yuk bozori bo'limi
o'rnida "Bu bo'lim endi mavjud emas" kabi bo'sh holatni ko'rsating yoki bo'limni yashiring. Reys, tracking va
bir martalik reyslar eski versiyada ham ishlaydi — ular faqat ba'zi maydonlarni yo'qotdi (3.3).

---

## 8. Vazifalar ro'yxati

- [ ] Yuk bozori ekranlari va menyu bandlari olib tashlandi (ro'yxat, xarita, tafsilot, taklif, takliflarim, rozilik).
- [ ] Reys ekranida "Rad etish" tugmasi va 10 daqiqalik taymer yo'q.
- [ ] `documents_collected` qadamida fayl yuklash yo'q; `status` oddiy JSON bilan yuboriladi.
- [ ] Reys, tracking va bir martalik reys ekranlari `cargo`, `cargo_id`, `is_external_trip`, `type`,
      `required_documents`, `documents` maydonlarisiz ishlaydi; marshrut `trip_job.route` / `route` dan olinadi.
- [ ] Transport e'lonida "So'rov yuborish" va "Qaytarib olish" yo'q; so'rovchi kartochkasi `requester` maydonidan.
- [ ] Saqlangan qidiruvda faqat transport e'loni turi; `cargo_class` filtri yo'q.
- [ ] Bildirishnoma bosilganda reys turlari bir martalik reysga yoki "Mening reyslarim"ga olib boradi; noma'lum tur
      ilovani yiqitmaydi.
- [ ] Sinov: carrier bir martalik reys e'lon qiladi → driver ariza beradi → carrier qabul qiladi → driver
      `cargo_trip_application_accepted` oladi → "Mening reyslarim"da reys chiqadi → tasdiqlaydi → qadamlarni
      yuboradi → tracking ishlaydi → reys tugagach carrier'ga baho qo'yadi.
