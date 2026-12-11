# Fura oldi-sotdi — mobil ilova uchun qadam-baqadam forma rejasi

> Bu hujjat `docs/architecture/truck-marketplace.md` (backend arxitektura) va
> `docs/api/truck-marketplace.md` (endpoint qo'llanmasi) asosida qurilgan —
> har bir ekran aynan qaysi endpointga bog'lanishini ko'rsatadi. Backend
> tomoni to'liq amalga oshirilgan va sinovdan o'tgan (ikkala hujjatga
> qarang); bu yerda faqat **mobil UI oqimi** tavsiya etiladi — dizayn
> jamoasi bilan kelishilgandan keyin o'zgartirilishi mumkin.

## Umumiy g'oya: 2 qism, 1 progress-bar

```
[QISM A: Tezkor e'lon — 3 ekran, MAJBURIY]
   |
   v
[E'lon yaratildi — 40% to'liq]  <-- shu yerdan e'lon allaqachon mavjud (qoralama holatida)
   |
   v
[QISM B: Batafsil ma'lumot — checklist ekran, IXTIYORIY, istalgan tartibda]
   |  (har qanday vaqtda "Chop etish" bosilishi mumkin)
   v
[QISM C: Chop etish -> Faol e'lon]
   |
   v
[QISM D: E'lonni boshqarish — Sotildi / Arxivlash / Tahrirlash]
```

Muhim printsip: **Qism A tugagandan so'ng e'lon allaqachon serverda
saqlangan** (`POST` chaqirilgan) — foydalanuvchi ilovani yopib ketsa ham,
"Mening e'lonlarim" bo'limida qoralama holatida qolaveradi va istalgan
vaqtda qaytib, Qism B'ni davom ettirishi mumkin. Bitta uzun forma emas —
har bir ekran/karta o'zining API chaqiruviga ega (`docs/api/
truck-marketplace.md` §6 dagi qarorga mos).

---

## QISM A — Tezkor e'lon (3 ekran, progress "1/3", "2/3", "3/3")

Maqsad: 2–3 daqiqada tugatish. Orqaga qaytish mumkin, lekin "Keyingi"
bosilmaguncha hech narsa serverga yuborilmaydi — faqat 3-ekran oxirida
BITTA `POST` chaqiriladi.

### Ekran 1/3 — Transport haqida
| Maydon | UI komponent | Eslatma |
|---|---|---|
| `transport_type_id` | Rasmli kartochkalar/picker (tyagach, samosval, bortli...) | `transport_types` lookup'idan |
| `brand` | Matn kiritish (avtomatik to'ldirish tavsiya) | majburiy |
| `model` | Matn kiritish | majburiy |
| `year_manufactured` | Yil picker | majburiy |
| `year_commissioned` | Yil picker | ixtiyoriy, "Bilmayman" tugmasi bilan o'tkazib yuborish mumkin |

### Ekran 2/3 — Manzil va narx
| Maydon | UI komponent | Eslatma |
|---|---|---|
| `country_id` → `state_id` → `city_id` | Kaskad picker (davlat → viloyat → shahar) | `country_id`/`city_id` majburiy, `state_id` ixtiyoriy |
| `price` | Raqamli input | majburiy |
| `currency_id` | Picker (UZS/USD/EUR/RUB) | majburiy, default — oxirgi tanlangan |
| `price_type` | Toggle: "Qat'iy narx" / "Kelishiladi" | default: kelishiladi |
| `barter_allowed`, `credit_allowed`, `installment_allowed` | 3 ta switch | ixtiyoriy |

### Ekran 3/3 — Probeg, holat va aloqa
| Maydon | UI komponent | Eslatma |
|---|---|---|
| `mileage_km` | Raqamli input (km) | majburiy |
| `mileage_status` | Picker | default: aniqlanmagan |
| `service_history_exists` | Ha/Yo'q/Bilmayman tugmalari | |
| `engine_condition_quick`, `transmission_condition_quick`, `tires_condition_quick` | 3 ta 4-darajali baho tanlagich (juda yaxshi/yaxshi/o'rtacha/ta'mir kerak) | "Tezkor baho" sifatida belgilash — batafsil baho Qism B'da |
| `had_accident_quick` | Ha/Yo'q/Bilmayman | |
| `vin` | Matn (17 belgi, ixtiyoriy) | |
| `plate_number` + `plate_hidden` | Matn + switch ("Xaridorlarga yashirish") | default: yashirilgan |
| `contact_phone` | Telefon input | majburiy, default — profil raqami |

**"E'lonni yaratish" tugmasi** → `POST /{guard}/truck-listings` (§1-band,
`docs/api/truck-marketplace.md`). Muvaffaqiyatli javobdan keyin:

→ **"E'loningiz yaratildi!"** ekrani: `completeness_percent` (40%) progress
bar bilan ko'rsatiladi + "Batafsil ma'lumot qo'shish" (Qism B'ga) va "Keyinroq"
(ro'yxatga qaytish) tugmalari.

---

## QISM B — Batafsil ma'lumot (checklist ekran, ixtiyoriy)

Bitta "checklist" ko'rinishidagi ekran — har bir qator alohida karta,
holati bilan (⚪ to'ldirilmagan / ✅ to'ldirilgan). Bosilganda shu blokning
o'z formasi (modal yoki alohida ekran) ochiladi, saqlangach checklist
ekraniga progress yangilangan holda qaytiladi. Tartib ixtiyoriy — foydalanuvchi
xohlagan bloqdan boshlashi mumkin.

Progress bar ustida doim: **"`{completeness_percent}`% to'liq —
ishonch balli: `{trust_score}`/100"**.

| # | Karta nomi | API | Asosiy maydonlar (qisqacha) |
|---|---|---|---|
| 1 | 📷 Rasm va video (kamida 5 ta tavsiya) | `POST .../media` (multipart) | fayl + kategoriya (old/orqa/motor/salon/vin...) |
| 2 | 🔧 Motor | `PUT .../engine` | hajm, ot kuchi, yoqilg'i turi, kapital ta'mir, moy almashtirish |
| 3 | ⚙️ Korobka (uzatmalar qutisi) | `PUT .../transmission` | turi, uzatmalar soni, ta'mirlangan/yo'q |
| 4 | 🔩 Most/reduktor | `PUT .../axle` | turi, nisbat, moy sizib chiqishi |
| 5 | 🛑 Tormoz tizimi | `PUT .../brakes` | ABS/EBS, kompressor, kolodkalar holati |
| 6 | 💻 Elektronika/diagnostika | `PUT .../electronics` | check-engine, xatolik kodlari, diagnostika sanasi |
| 7 | ⛽ Yoqilg'i tizimi | `PUT .../fuel-system` | bak hajmi, AdBlue, DPF |
| 8 | 🪑 Kabina jihozlari | `PUT .../cabin` | konditsioner, muzlatgich, multimedia va h.k. (checkbox ro'yxati) |
| 9 | 💥 Avariya tarixi | `PUT .../accident-history` | bo'lgan/bo'lmagan, qaysi qism, jiddiyligi |
| 10 | 🛞 Shinalar | `GET/POST .../tires` (1:N — har biri alohida qo'shiladi) | old/orqa/zapas, brend, protektor % |
| 11 | 🔗 Hodovoy qism | `GET/POST .../suspension-components` (1:N, komponent turi bo'yicha upsert) | amortizator, ressora, stupitsa... har biri uchun holat |
| 12 | 📋 Ta'mirlash tarixi | `GET/POST .../maintenance-records` (1:N) | qism nomi, nima qilingan, sana |
| 13 | ⚠️ Kamchiliklar (oshkoralik) | `GET/POST .../defects` (1:N) | **"Kamchilikni oshkor qilish ishonch ballini OSHIRADI, kamaytirmaydi"** — bu UI'da alohida tushuntirilishi kerak, aks holda foydalanuvchi bu bo'limni atayin bo'sh qoldiradi |
| 14 | 📄 Hujjatlar (tex-pasport va h.k.) | `POST .../documents` (multipart) | fayl + hujjat turi — UI'da "Bu hujjat administratorlar tomonidan tekshiriladi, xaridorga faqat tasdiqlangandan keyin ko'rinadi" degan izoh ko'rsatilishi kerak (`docs/api/truck-marketplace.md` §5) |

**Dizayn bo'yicha tavsiya:** 1-karta (rasm/video) va 13-karta (kamchiliklar)
eng yuqorida yoki alohida ajratib ko'rsatilsin — chunki ular ham
`trust_score`ga, ham xaridor ishonchiga eng ko'p ta'sir qiladi, lekin
odatda foydalanuvchilar "kamchilik" bo'limini his-tuyg'u sabab (kamsitilgan
his qilish) o'tkazib yuborishga moyil bo'ladi.

---

## QISM C — Chop etish

Checklist ekranining pastida doim ko'rinadigan tugma: **"E'lonni chop
etish"** — `completeness_percent`dan qat'i nazar bosilishi mumkin (Qism B
to'liq ixtiyoriy).

- Bosilganda → `POST .../publish`.
- Agar backend/mahsulot jamoasi moderatsiyani majburiy qilishga qaror
  qilsa (`docs/api/truck-marketplace.md`dagi "Open decision" bandiga
  qarang), tugma matni **"Ko'rib chiqishga yuborish"**ga o'zgaradi va
  natija ekrani "Sizning e'loningiz admin tomonidan ko'rib chiqilmoqda"
  bo'ladi — bu hozircha hal qilinmagan qaror, UI ikkala holatga ham tayyor
  bo'lishi mumkin (`status` maydoniga qarab matn tanlash: `faol` bo'lsa
  "Chop etildi!", `moderatsiyada` bo'lsa "Ko'rib chiqilmoqda").

---

## QISM D — Nashr etilgan e'lonni boshqarish

"Mening e'lonlarim" ro'yxatidagi har bir e'lon kartasida:

- **Tahrirlash** → Qism B checklist ekraniga qaytadi (istalgan blokni
  qayta tahrirlash mumkin — `PUT` bloklari har doim to'liq almashtiradi).
- **Sotildi** → `POST .../sold`.
- **Arxivlash** → `POST .../archive`.
- Agar `status: moderatsiyada` va `rejection_reason` bo'lsa (rad etilgan)
  — sabab ko'rsatiladi + "Tahrirlab qayta yuborish" tugmasi.

---

## Xulosa jadvali — ekran → API xaritasi

| Ekran | Metod + endpoint |
|---|---|
| Qism A, 3 ekran | `POST /{guard}/truck-listings` (bitta chaqiriq, oxirida) |
| Motor / Korobka / Most / Tormoz / Elektronika / Yoqilg'i / Kabina / Avariya | `PUT /{guard}/truck-listings/{id}/{blok}` |
| Shinalar / Hodovoy / Ta'mirlash / Kamchiliklar | `GET+POST /{guard}/truck-listings/{id}/{blok}` (+ `DELETE .../{blok}/{itemId}`) |
| Rasm/video | `POST /{guard}/truck-listings/{id}/media` (multipart) |
| Hujjatlar | `POST /{guard}/truck-listings/{id}/documents` (multipart) |
| Chop etish / Sotildi / Arxivlash | `POST .../publish` \| `.../sold` \| `.../archive` |
| Asosiy maydonlarni keyin tahrirlash | `PATCH /{guard}/truck-listings/{id}` |
