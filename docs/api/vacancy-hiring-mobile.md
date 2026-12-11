# Vakansiyaga ariza: ishga olish bosqichlari — mobil ilovada nimani o'zgartirish kerak

> **Bu hujjat kim uchun:** Driver mobil ilovasi dasturchisi va uning AI yordamchisi uchun. Unda vakansiyaga
> berilgan ariza endi qanday bosqichlardan o'tishi, backend'da nima o'zgargani va ilovada qaysi ekranlarni
> yangilash yoki qo'shish kerakligi yozilgan.
>
> Oxirgi yangilanish: 2026-10-09. Endpointlar, maydonlar va JSON namunalari kod va haqiqiy javoblar bilan
> solishtirilgan.
>
> Qisqa texnik ro'yxat: `docs/postman/POSTMAN_CHANGELOG.md` (2026-10-09 yozuvi).

---

## 0. Qisqacha: nima qilish kerak

**Majburiy (ilova buzilmasligi uchun):**

1. Ariza statuslari ro'yxatini yangilang: `invited` endi kelmaydi, uning o'rniga `interview` keladi. Yana 6 ta
   yangi status qo'shildi (3-bo'lim).
2. "Arizani o'chirish" tugmasini "Arizani qaytarib olish"ga aylantiring. Ariza o'chmaydi, ro'yxatda
   `withdrawn` statusi bilan qoladi (4.4-bo'lim).
3. Noma'lum status yoki bildirishnoma turi kelsa, ilova yiqilmasin (default ko'rinish ko'rsating).

**Yangi imkoniyatlar (ekranlar):**

4. "Mening arizalarim": Faol / Yopilgan tablari, har bir arizada bosqich progressi (6.1).
5. Ariza tafsiloti: bosqichlar, suhbat kartochkasi, so'ralgan hujjatlarni yuklash, taklifni qabul qilish yoki rad
   etish, tarix (6.2).
6. Vakansiya sahifasida talablar: guvohnoma toifasi, staj, hududlar, kerakli hujjatlar (6.3).
7. Rezyumeda guvohnoma toifalari (6.4).
8. 15 ta bildirishnoma turi va bosilganda qaysi ekran ochilishi (7-bo'lim).

To'liq vazifalar ro'yxati 10-bo'limda.

---

## 1. Nima o'zgardi va nega

Avval ariza faqat uch holatda bo'lardi: kutilmoqda (`pending`), suhbatga taklif (`invited`), rad etildi
(`rejected`). Kompaniya haydovchini qanday tekshirayotganini haydovchi ko'rmasdi, hujjatlar chat orqali
yuborilardi, ish taklifi esa og'zaki berilardi.

Endi ariza **bosqichma-bosqich** o'tadi va haydovchi har bir qadamni ilovada ko'radi:

```
Yangi → Saralash → Suhbat → Hujjatlar → (Sinov) → Taklif → Qabul qilindi ✅
   ↘         ↘         ↘          ↘          ↘        ↘
            Rad etildi  /  Qaytarib oldi  /  Zaxirada
```

- Kompaniya **hujjat so'raydi**, haydovchi ularni **ilovadan yuklaydi**. Kompaniya hujjatni tasdiqlaydi yoki izoh
  bilan qaytaradi.
- Kompaniya **ish taklifini** (maosh, boshlash sanasi) ilova orqali yuboradi. Haydovchi uni **qabul qiladi yoki
  rad etadi**. Qabul qilsa, avtomatik ravishda kompaniyaning xodimiga aylanadi.
- Har bir o'zgarish haqida haydovchiga **bildirishnoma** keladi.

---

## 2. Endpointlar ro'yxati

Hammasi `Authorization: Bearer {driver_token}` bilan, base: `{API_URL}/api`.

| Metod | Yo'l | Nima qiladi | Holati |
|---|---|---|---|
| GET | `/driver/applications` | Mening arizalarim | o'zgardi (yangi maydonlar, `group` filtri) |
| GET | `/driver/applications/{id}` | Ariza tafsiloti | o'zgardi (hujjatlar, suhbat, taklif, tarix) |
| POST | `/driver/applications/{vacancy_id}/apply` | Ariza berish | o'zgardi (qaytarib olgandan keyin qayta ariza) |
| PUT | `/driver/applications/{id}` | Ariza xabarini o'zgartirish | o'zgarmadi |
| DELETE | `/driver/applications/{id}` | ~~O'chirish~~ → qaytarib olish | **xatti-harakati o'zgardi** |
| POST | `/driver/applications/{id}/withdraw` | Arizani qaytarib olish | **yangi** |
| POST | `/driver/applications/{id}/documents/{document_id}` | So'ralgan hujjatni yuklash | **yangi** |
| POST | `/driver/applications/{id}/offer/accept` | Taklifni qabul qilish | **yangi** |
| POST | `/driver/applications/{id}/offer/decline` | Taklifni rad etish | **yangi** |
| GET | `/driver/vacancies`, `/driver/vacancies/{id}` | Vakansiyalar | o'zgardi (talablar, hududlar; `my_application` tuzatildi) |
| GET / POST / PATCH | `/driver/resume/me`, `/driver/resume` | Rezyume | o'zgardi (`license_categories`) |

---

## 3. Statuslar

| `status` | Ilovada nomi | Kim o'tkazadi | Haydovchi nima qiladi |
|---|---|---|---|
| `pending` | Yangi / Ko'rib chiqilishi kutilmoqda | haydovchi (ariza berganda) | kutadi; qaytarib olishi mumkin |
| `screening` | Saralash | kompaniya | kutadi |
| `interview` | Suhbat | kompaniya | `interview` kartochkasini ko'radi (sana, joy) |
| `documents` | Hujjatlar | kompaniya | **so'ralgan hujjatlarni yuklaydi** |
| `trial` | Sinov | kompaniya (faqat vakansiyada yoqilgan bo'lsa) | sinov reysi yoki sinov haydash |
| `offer` | Taklif | kompaniya | **taklifni qabul qiladi yoki rad etadi** |
| `hired` | Qabul qilindi ✅ | **faqat haydovchi** (taklifni qabul qilganda) | — |
| `rejected` | Rad etildi | kompaniya, yoki haydovchi taklifni rad etganda | `rejection_reason` ni ko'radi |
| `withdrawn` | Qaytarib olindi | **faqat haydovchi** | qayta ariza berishi mumkin |
| `reserve` | Zaxirada | kompaniya | kutadi (kompaniya keyin oqimga qaytarishi mumkin) |

**Qoidalar:**

- Yakuniy statuslar: `hired`, `rejected`, `withdrawn`. Ulardan hech qayerga o'tilmaydi.
- Bosqichlar faqat oldinga yuradi. Kompaniya bosqichni o'tkazib yuborishi mumkin (masalan, suhbatsiz hujjatlarga),
  shuning uchun ilovada barcha bosqichlarni majburiy deb ko'rsatmang. Qaysi bosqichlardan o'tilganini `events`
  (tarix) dan oling.
- `trial` faqat vakansiyada `has_trial: true` bo'lsa ishlatiladi. `has_trial: false` bo'lsa, progressda sinov
  bosqichini ko'rsatmang.

> ⚠️ **`invited` endi kelmaydi.** Bazadagi eski `invited` arizalar `interview` ga o'tkazilgan. Ilovada `invited`
> bo'yicha shart yozilgan bo'lsa, uni `interview` ga almashtiring. Filtr `?status=invited` hali ham ishlaydi
> (suhbat bosqichidagilarni qaytaradi), lekin yangi kodda `?status=interview` dan foydalaning.

---

## 4. Endpointlar batafsil

### 4.1 `GET /driver/applications`: mening arizalarim

| Parametr | Qiymat |
|---|---|
| `group` | `active` (yakuniy bo'lmaganlar, zaxira ham) yoki `closed` (`hired`, `rejected`, `withdrawn`) |
| `status` | bitta status (3-bo'lim) |
| `vacancy_id` | shu vakansiyaga berilgan ariza (bildirishnomadan ochish uchun, 7-bo'lim) |
| `search` | vakansiya nomi bo'yicha |
| `per_page` | 1–100, default 15 |

**Javob 200** (haqiqiy javobdan, qisqartirilgan):

```json
{
  "success": true,
  "message": "Applications loaded successfully.",
  "data": [
    {
      "id": 200,
      "vacancy_id": 690,
      "driver_id": 8017,
      "status": "documents",
      "status_changed_at": "2026-10-09 15:36:17",
      "stage_deadline_at": "2026-10-13 15:36:17",
      "is_late": false,
      "message": "6 yil tajribam bor",
      "rejection_reason": null,
      "interview": {
        "at": "2026-10-10 10:00:00",
        "format": "office",
        "address": "Toshkent, Sergeli 12",
        "note": "Guvohnoma asl nusxasini olib keling"
      },
      "offer": null,
      "applied_at": "2026-10-09 15:36:17",
      "created_at": "2026-10-09 15:36:17",
      "updated_at": "2026-10-09 15:36:17",
      "documents_summary": { "total": 2, "approved": 0, "to_review": 0, "to_send": 2 },
      "vacancy": {
        "id": 690,
        "title": "Xalqaro reyslar uchun haydovchi (CE)",
        "employment_type": null,
        "salary_from": 15000000,
        "salary_to": 22000000,
        "salary_currency": "UZS",
        "status": "published",
        "published_at": "2026-10-09 15:36:17",
        "carrier": { "id": 4724, "company_name": "EGS Group LLC" }
      }
    }
  ],
  "pagination": { "current_page": 1, "last_page": 1, "per_page": 15, "total": 1, "from": 1, "to": 1, "links": { "...": "..." } }
}
```

`documents_summary.to_send` — haydovchi hali yuborishi kerak bo'lgan hujjatlar soni (so'ralgan yoki qaytarilgan).
Ro'yxatda "2 ta hujjat kerak" kabi belgini shundan chiqaring.

### 4.2 `GET /driver/applications/{id}`: ariza tafsiloti

Ro'yxatdagi maydonlarga qo'shimcha ravishda `documents[]` va `events[]` keladi:

```json
{
  "success": true,
  "message": "Application loaded successfully.",
  "data": {
    "id": 200,
    "status": "documents",
    "...": "4.1 dagi maydonlar",
    "documents": [
      {
        "id": 31,
        "type": "passport",
        "status": "requested",
        "comment": null,
        "uploaded_at": null,
        "reviewed_at": null,
        "file": null
      },
      {
        "id": 32,
        "type": "medical_certificate",
        "status": "returned",
        "comment": "Muddati o‘tgan, yangisini yuklang",
        "uploaded_at": null,
        "reviewed_at": "2026-10-09 15:36:17",
        "file": null
      }
    ],
    "events": [
      { "id": 104, "from_status": null, "to_status": "pending", "note": null,
        "actor": { "type": "driver", "id": 8017, "name": "Jasur Karimov" }, "created_at": "2026-10-09 15:36:17" },
      { "id": 105, "from_status": "pending", "to_status": "screening", "note": null,
        "actor": { "type": "carrier", "id": 4724, "name": "EGS Group LLC" }, "created_at": "2026-10-09 15:36:17" },
      { "id": 106, "from_status": "screening", "to_status": "interview", "note": "Guvohnoma asl nusxasini olib keling",
        "actor": { "type": "carrier", "id": 4724, "name": "EGS Group LLC" }, "created_at": "2026-10-09 15:36:17" },
      { "id": 107, "from_status": "interview", "to_status": "documents", "note": null,
        "actor": { "type": "carrier", "id": 4724, "name": "EGS Group LLC" }, "created_at": "2026-10-09 15:36:17" }
    ],
    "vacancy": { "id": 690, "title": "Xalqaro reyslar uchun haydovchi (CE)", "...": "...", "carrier": { "id": 4724, "company_name": "EGS Group LLC" } }
  }
}
```

**Maydonlar:**

| Maydon | Ma'nosi |
|---|---|
| `status_changed_at` | joriy bosqichga qachon o'tgan |
| `stage_deadline_at` | kompaniya shu bosqichda qachongacha javob berishi kutiladi; yakuniy statuslarda `null`. Haydovchiga ko'rsatish shart emas |
| `is_late` | kompaniya bosqich muddatidan oshib ketgan. Haydovchiga ko'rsatish shart emas |
| `interview` | suhbat belgilangan bo'lsa: `at` (`Y-m-d H:i:s`), `format` (`phone` / `office` / `online`), `address` (manzil yoki havola), `note`. Aks holda `null` |
| `offer` | taklif yuborilgan bo'lsa (4.6), aks holda `null` |
| `rejection_reason` | rad etilganda kompaniya yozgan sabab, yoki haydovchi taklifni rad etganda yozgan izoh |
| `documents[]` | kompaniya so'ragan hujjatlar (5-bo'lim) |
| `events[]` | tarix, eskisidan yangisiga. `actor.type`: `driver` yoki `carrier`; `note` — izoh (masalan suhbat uchun ko'rsatma) |

Haydovchi javobida `match` va `warnings` maydonlari **bo'lmaydi**, ular faqat kompaniya uchun.

### 4.3 `POST /driver/applications/{vacancy_id}/apply`: ariza berish

O'zgarmadi, bitta farqi bor: haydovchi arizasini **qaytarib olgan** (`withdrawn`) bo'lsa, qayta ariza bera oladi.
Bunda o'sha ariza (o'sha `id`) yana `pending` bo'ladi va tarixi saqlanib qoladi. Boshqa statuslarda avvalgidek
**409** `You have already applied for this vacancy.` qaytadi (rad etilgan haydovchi ham qayta ariza bera olmaydi).

### 4.4 Arizani qaytarib olish

```
POST /driver/applications/{id}/withdraw        { "note": "Boshqa ish topdim" }   ← note ixtiyoriy, ≤ 1000
```

Javob: 4.2 dagi to'liq ariza, `status: "withdrawn"`. Kompaniyaga bildirishnoma boradi.

> ⚠️ **`DELETE /driver/applications/{id}` endi o'chirmaydi.** Eski ilova versiyalari buzilmasligi uchun endpoint
> qoldirilgan, lekin u arizani `withdrawn` qiladi va javobi `data: null`. Ariza ro'yxatda qolaveradi.
> Ilovada "O'chirish" o'rniga **"Arizani qaytarib olish"** tugmasini ko'rsating va `POST …/withdraw` ni chaqiring.
> Tugmani faqat yakuniy bo'lmagan statuslarda ko'rsating.

### 4.5 So'ralgan hujjatni yuklash

```
POST /driver/applications/{id}/documents/{document_id}
```

`document_id` — `documents[].id` (4.2). Ikki usul bor:

**a) Yangi fayl** (`multipart/form-data`):

| Maydon | Qoida |
|---|---|
| `file` | `jpg`, `jpeg`, `png`, `webp`, `heic`, `pdf`; **10 MB gacha** |

**b) Haydovchida allaqachon bor hujjat** (`application/json`):

```json
{ "driver_file_id": 512 }
```

Masalan, haydovchi verifikatsiya uchun pasport yuklagan bo'lsa, uni qayta yuklamasdan biriktirish mumkin.
`driver_file_id` — haydovchining o'z hujjati: `GET /driver/my-documents` ro'yxatidagi `id` (pasport,
guvohnoma, texpasport). Begona fayl yoki rad etilgan fayl → **403**.

**Javob 200:** 4.2 dagi to'liq ariza; shu hujjat `status: "uploaded"` bo'ladi va `file` to'ldiriladi.
Kompaniyaga bildirishnoma boradi.

**Qachon yuklash mumkin:** hujjat `requested` yoki `returned` bo'lganda, ariza yakuniy bo'lmaganda.
Aks holda **422** `response.vacancy_application.document_not_expected` (8-bo'lim).

> Arizaga yuklangan yangi fayllar haydovchining **verifikatsiya hujjatlariga qo'shilmaydi** va `is_verified`
> holatiga ta'sir qilmaydi.

### 4.6 Taklifga javob berish

`status: "offer"` bo'lganda `offer` maydoni to'ladi:

```json
"offer": {
  "salary": 18000000,
  "currency": "UZS",
  "pay_period": "monthly",
  "start_date": "2026-10-19",
  "expires_at": "2026-10-14 15:36:17",
  "is_expired": false,
  "note": "Mashina: Volvo FH 2021",
  "responded_at": null
}
```

| Maydon | Ma'nosi |
|---|---|
| `salary`, `currency` | maosh (son) va valyuta kodi |
| `pay_period` | `monthly` (oylik), `weekly` (haftalik), `daily` (kunlik), `hourly` (soatbay) |
| `start_date` | ish boshlash sanasi (`Y-m-d`) yoki `null` |
| `expires_at` | taklif shu vaqtgacha amal qiladi; `null` — muddatsiz |
| `is_expired` | muddat o'tgan: tugmalarni o'chirib qo'ying |
| `note` | qo'shimcha shartlar (mashina, kunlik va h.k.) |
| `responded_at` | haydovchi javob bergan vaqt |

Kompaniya javob berilmagan taklifni yangilashi mumkin (yangi bildirishnoma keladi). Shuning uchun taklifni
ko'rsatishdan oldin arizani qayta yuklang.

```
POST /driver/applications/{id}/offer/accept                                   ← body yo'q
POST /driver/applications/{id}/offer/decline   { "note": "Maosh kam" }         ← note ixtiyoriy, ≤ 1000
```

- **Qabul qilish** → `status: "hired"`. Haydovchi kompaniyaning xodimlari ro'yxatiga qo'shiladi (maosh, davr va
  boshlash sanasi taklifdan olinadi). Kompaniyaga bildirishnoma boradi.
- **Rad etish** → `status: "rejected"`, `rejection_reason` = haydovchining izohi. Kompaniyaga bildirishnoma boradi.
- Muddati o'tgan taklif → **422** `response.vacancy_application.offer_expired`.
- Ariza `offer` da bo'lmasa → **422** `response.vacancy_application.no_open_offer`.

"Qabul qilaman" bosilishidan oldin tasdiqlash oynasini ko'rsating, chunki bu qadamni bekor qilib bo'lmaydi.

### 4.7 Vakansiya: talablar va hududlar

`GET /driver/vacancies` va `GET /driver/vacancies/{id}` javobidagi har bir vakansiyada yangi maydonlar bor:

```json
"license_categories": ["CE"],
"min_experience_years": 5,
"required_documents": ["passport", "medical_certificate", "international_license"],
"has_trial": true,
"states": [ { "id": 2536, "name": "Tashkent" }, { "id": 2544, "name": "Samarqand" } ]
```

| Maydon | Ma'nosi |
|---|---|
| `license_categories` | talab qilinadigan guvohnoma toifalari (bo'sh bo'lsa, talab yo'q) |
| `min_experience_years` | minimal staj (yil), `0` — talab yo'q |
| `required_documents` | "Hujjatlar" bosqichida so'raladigan hujjatlar (5-bo'lim) |
| `has_trial` | sinov bosqichi bormi |
| `states` | ishga olish hududlari (viloyatlar); bo'sh bo'lsa, hudud ko'rsatilmagan |

> **Tuzatildi:** `my_application` avval vakansiyaga berilgan **birinchi** arizani qaytarardi, ya'ni haydovchi
> boshqa haydovchining arizasini ko'rishi mumkin edi. Endi u faqat joriy haydovchining o'z arizasi yoki `null`.

### 4.8 Rezyume: guvohnoma toifalari

`POST/PATCH /driver/resume` yangi maydonni qabul qiladi, `GET /driver/resume/me` uni qaytaradi:

```json
"license_categories": ["C", "CE"]
```

Qiymatlar: `B`, `BE`, `C`, `C1`, `CE`, `C1E`, `D`, `DE`. Boshqa qiymat → 422 (`license_categories.N`).
Kompaniya nomzodning vakansiyaga mosligini (foizda) shu maydon bo'yicha hisoblaydi. Toifalar kiritilmagan bo'lsa,
moslik hisoblanmaydi, shuning uchun haydovchini toifalarni to'ldirishga undang.

> **Tuzatildi:** transport turi tanlangan rezyume `GET/POST /driver/resume` da **500** qaytarardi. Endi ishlaydi,
> ilovada o'zgartirish shart emas.

---

## 5. Hujjatlar

**Turlari** (`documents[].type`, `required_documents[]`):

| `type` | O'zbekcha | Ruscha |
|---|---|---|
| `passport` | Pasport / ID karta | Паспорт / ID-карта |
| `driving_license` | Haydovchilik guvohnomasi | Водительское удостоверение |
| `medical_certificate` | Tibbiy ma'lumotnoma | Медицинская справка |
| `criminal_record` | Sudlanmaganlik haqida ma'lumotnoma | Справка о несудимости |
| `international_license` | Xalqaro haydovchilik guvohnomasi | Международное водительское удостоверение |
| `adr_certificate` | ADR guvohnomasi | Свидетельство ДОПОГ (ADR) |

**Holatlari** (`documents[].status`) va ilovada nima ko'rsatish kerak:

| `status` | Ko'rinish | Tugma |
|---|---|---|
| `requested` | ⏳ Yuklash kerak | **Yuklash** |
| `uploaded` | Yuborildi, kompaniya tekshirmoqda | — |
| `approved` | ✅ Tasdiqlandi | — |
| `returned` | ❌ Qaytarildi + `comment` (sababi) | **Qayta yuklash** |

Ariza `documents` bosqichiga o'tganda vakansiyadagi `required_documents` avtomatik so'raladi. Kompaniya boshqa
bosqichda ham qo'shimcha hujjat so'rashi mumkin, shuning uchun `documents[]` ni status qaysi bo'lishidan qat'i
nazar ko'rsating.

---

## 6. Ekranlar

### 6.1 "Mening arizalarim"

- Tablar: **Faol** (`?group=active`) va **Yopilgan** (`?group=closed`).
- Har bir kartochkada: vakansiya nomi, `vacancy.carrier.company_name`, joriy bosqich nomi, progress chizig'i
  (`pending` → `offer` gacha 6 bo'lak; `has_trial` ni bilish uchun vakansiya kerak bo'lsa, sinovni sanamasdan 5
  bo'lak ham qilsa bo'ladi).
- Kartochkada **harakat kerak** belgisi:
  - `documents_summary.to_send > 0` → "N ta hujjat kerak";
  - `status = offer` va `offer.is_expired = false` → "Sizga taklif keldi";
  - `interview` bor va `status = interview` → "Suhbat: 11.10, 10:00".

### 6.2 Ariza tafsiloti

Yuqoridan pastga:

1. **Bosqichlar** (stepper): o'tilganlar ✓, joriysi ajratilgan, tashlab ketilganlari (`events` da yo'q) xira.
   `rejected` / `withdrawn` / `reserve` bo'lsa, stepper o'rniga yoki ustida holat bloki va `rejection_reason`.
2. **Hozir nima qilish kerak** bloki (statusga qarab):

   | `status` | Blok |
   |---|---|
   | `pending`, `screening` | "Kompaniya arizangizni ko'rib chiqmoqda" |
   | `interview` | Suhbat kartochkasi: sana va vaqt, format, manzil/havola (`address`), izoh (`note`) |
   | `documents` | Hujjatlar ro'yxati (5-bo'lim) yuklash tugmalari bilan |
   | `trial` | "Sizni sinov bosqichiga taklif qilishdi"; sinov tafsilotlari `events` dagi oxirgi `note` da bo'lishi mumkin |
   | `offer` | Taklif kartochkasi (4.6): **Qabul qilaman** / **Rad etaman** |
   | `hired` | "Siz ishga qabul qilindingiz" |
   | `reserve` | "Arizangiz zaxirada. Joy bo'shasa, siz bilan bog'lanishadi" |

3. **Hujjatlar** (agar `documents[]` bo'sh bo'lmasa).
4. **Tarix** (`events[]`): har bir qatorda bosqich nomi, kim (`actor.name`), vaqt, izoh.
5. Pastda: **Arizani qaytarib olish** (yakuniy bo'lmagan statuslarda) va kompaniyaga **chat** (mavjud chat
   oqimi orqali).

### 6.3 Vakansiya sahifasi

- Talablar bloki: toifalar (`license_categories`), "5+ yil staj" (`min_experience_years`), hududlar (`states`).
- "Kerakli hujjatlar" ro'yxati (`required_documents`), shunda haydovchi oldindan tayyorlaydi.
- Haydovchining rezyumesidagi toifalar talabga mos kelmasa, ogohlantirish ko'rsatish mumkin (ariza berish
  bloklanmaydi).
- `my_application` bo'lsa: "Ariza berilgan — {status}" va tafsilotga o'tish.

### 6.4 Rezyume formasi

- "Guvohnoma toifalari" — bir nechtasini tanlash mumkin bo'lgan chiplar: B, BE, C, C1, CE, C1E, D, DE.

---

## 7. Bildirishnomalar

Hammasi `notifiable_type: "vacancy"`, `notifiable_id` = **vakansiya** `id` si (ariza `id` si emas). Haydovchida
bitta vakansiyaga faqat bitta ariza bo'ladi, shuning uchun bildirishnoma bosilganda arizani shunday toping:

```
GET /driver/applications?vacancy_id={notifiable_id}   → data[0].id → ariza tafsiloti
```

Matn (`title`, `message`) haydovchining tilida tayyor keladi, ilovada tarjima qilish shart emas.

| `type` | Qachon | Ochiladigan joy |
|---|---|---|
| `vacancy_application_screening` | saralashga olindi | ariza tafsiloti |
| `vacancy_application_invited` | suhbat belgilandi (`interview` bosqichi; nomi eskisicha qoldi) | ariza → suhbat kartochkasi |
| `vacancy_application_interview_rescheduled` | suhbat vaqti o'zgardi | ariza → suhbat kartochkasi |
| `vacancy_application_documents_requested` | hujjatlar so'raldi | ariza → hujjatlar |
| `vacancy_application_document_returned` | hujjat izoh bilan qaytarildi | ariza → hujjatlar |
| `vacancy_application_trial` | sinov bosqichi | ariza tafsiloti |
| `vacancy_application_offer` | taklif keldi yoki yangilandi | ariza → taklif |
| `vacancy_application_reserve` | zaxiraga olindi | ariza tafsiloti |
| `vacancy_application_hired` | kompaniya to'g'ridan-to'g'ri ishga oldi | ariza tafsiloti |
| `vacancy_application_rejected` | rad etildi | ariza tafsiloti |

Kompaniyaga boradigan turlar (`_received`, `_document_uploaded`, `_offer_accepted`, `_offer_declined`,
`_withdrawn`) haydovchiga kelmaydi.

Noma'lum `type` kelsa, ariza tafsilotini oching (yoki bildirishnomalar ro'yxatida qoldiring), yiqilmang.

---

## 8. Xatolar

Biznes-xatolar avvalgidek `message.key` + `message.params` ko'rinishida keladi:

```json
{ "success": false, "message": { "key": "response.vacancy_application.no_open_offer", "params": [] } }
```

| HTTP | `message.key` | Qachon | Foydalanuvchiga matn (uz) |
|---|---|---|---|
| 422 | `response.vacancy_application.no_open_offer` | ariza `offer` da emas | Bu ariza bo'yicha javob kutayotgan taklif yo'q |
| 422 | `response.vacancy_application.offer_expired` | taklif muddati o'tgan | Taklif muddati tugagan |
| 422 | `response.vacancy_application.closed` (`params.status`) | ariza yakuniy statusda | Bu ariza yopilgan |
| 422 | `response.vacancy_application.document_not_expected` (`params.status`) | hujjat so'ralmagan yoki allaqachon yuborilgan | Bu hujjatni hozir yuklab bo'lmaydi |
| 422 | `response.vacancy_application.invalid_transition` (`params.from`, `params.to`) | bosqichni o'zgartirib bo'lmaydi | Bu amalni hozir bajarib bo'lmaydi |
| 422 | `response.employee.already_active` | haydovchi shu kompaniyada allaqachon ishlaydi | Siz bu kompaniyada allaqachon ishlaysiz |
| 422 | validatsiya (`errors.file`, `errors.driver_file_id`, `errors.note`, `errors.license_categories.N`) | noto'g'ri ma'lumot | maydon xatosi |
| 409 | `"You have already applied for this vacancy."` (oddiy matn) | qayta ariza (qaytarib olinmagan) | Siz bu vakansiyaga ariza bergansiz |
| 403 | `"Forbidden."` | boshqa haydovchining arizasi yoki fayli | — |
| 404 | — | hujjat bu arizaga tegishli emas | — |

Xatodan keyin arizani qayta yuklang (`GET /driver/applications/{id}`), chunki kompaniya shu vaqtda statusni
o'zgartirgan bo'lishi mumkin.

---

## 9. Eski ilova versiyalari bilan moslik

Yangilanmagan ilova:

- `invited` o'rniga `interview` statusini oladi. Ilova uni bilmasa, noma'lum status sifatida ko'rsatadi.
- "O'chirish" bosilganda ariza o'chmaydi, `withdrawn` bo'ladi va ro'yxatda qoladi.
- Suhbatga taklif bildirishnomasi avvalgidek `vacancy_application_invited` turi bilan keladi.
- Yangi bildirishnoma turlari keladi. Ilova ularni bilmasa, umumiy ko'rinishda ko'rsatadi.
- Hujjat yuklash va taklifga javob berish imkoni bo'lmaydi.

---

## 10. Vazifalar ro'yxati

**Ma'lumot qatlami**

- [ ] Ariza statusi enum'i: 10 ta qiymat (3-bo'lim), `invited` ni olib tashlash yoki `interview` ga map qilish.
- [ ] Ariza modeli: `status_changed_at`, `stage_deadline_at`, `is_late`, `interview`, `offer`,
      `documents_summary`, `documents[]`, `events[]`, `vacancy.carrier`.
- [ ] Hujjat modeli: `type`, `status`, `comment`, `file`; tur va holat nomlari 4 tilda (5-bo'lim).
- [ ] Vakansiya modeli: `license_categories`, `min_experience_years`, `required_documents`, `has_trial`, `states`.
- [ ] Rezyume modeli: `license_categories`.

**API**

- [ ] `GET /driver/applications?group=active|closed`.
- [ ] `POST /driver/applications/{id}/withdraw` (DELETE o'rniga).
- [ ] `POST /driver/applications/{id}/documents/{document_id}` — multipart `file` yoki `driver_file_id`.
- [ ] `POST /driver/applications/{id}/offer/accept`, `…/offer/decline`.
- [ ] Rezyume saqlashda `license_categories[]`.

**Ekranlar**

- [ ] "Mening arizalarim": Faol / Yopilgan tablari, progress, "harakat kerak" belgilari (6.1).
- [ ] Ariza tafsiloti: stepper, holat bloki, suhbat kartochkasi, hujjatlar, taklif, tarix (6.2).
- [ ] Hujjat yuklash: kamera/galereya/fayl, yoki mavjud hujjatni tanlash; yuklash progressi; qayta yuklash.
- [ ] Taklif: tasdiqlash oynasi bilan qabul qilish; rad etishda ixtiyoriy izoh.
- [ ] "Arizani qaytarib olish" tasdiqlash oynasi bilan.
- [ ] Vakansiya sahifasi: talablar, hududlar, kerakli hujjatlar (6.3).
- [ ] Rezyume: toifalar chiplari (6.4).

**Bildirishnomalar**

- [ ] 10 ta driver turini qayta ishlash va `?vacancy_id=` orqali arizani ochish (7-bo'lim).
- [ ] Noma'lum tur va statuslarda yiqilmaslik.

**Tekshirish**

- [ ] To'liq yo'l: ariza → saralash → suhbat → hujjat yuklash → qaytarilgan hujjatni qayta yuklash → taklif →
      qabul qilish → "Qabul qilindi".
- [ ] Taklifni rad etish va muddati o'tgan taklif.
- [ ] Qaytarib olish → qayta ariza berish (o'sha ariza `pending` ga qaytadi).
