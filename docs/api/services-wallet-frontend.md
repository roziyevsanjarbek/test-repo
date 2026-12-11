# Servislar va hamyon: frontend uchun qo'llanma

> **Bu hujjat kim uchun:** Driver mobil ilovasi va Admin panel frontend dasturchilari hamda ularning AI yordamchisi (Claude) uchun. Unda driver servislari (navbat, EPI, sug'urta, kafolat va boshqalar) va hamyon bo'yicha hozirgi backend mantig'i to'liq yozilgan.
>
> Oxirgi yangilanish: 2026-10-08. Endpointlar, maydonlar va xatolar kod bilan solishtirilgan.

**Tezkor navigatsiya:** [Asosiy tushunchalar](#1-asosiy-tushunchalar) · [Driver endpointlari](#2-driver-ilovasi) · [To'lov](#3-tolov) · [Notificationlar](#4-notificationlar) · [Admin panel](#5-admin-panel) · [Hamyon](#6-hamyon) · [Hujjat turlari](#7-hujjat-turlari) · [TypeScript tiplari](#8-typescript-tiplari) · [Xatolar](#9-xatolar) · [Checklist](#10-checklist) · [Backendda yo'q](#11-backendda-hali-yoq-narsalar)

---

## 1. Asosiy tushunchalar

### 1.1 Nima bu "servis"
Driver chegara yoki tranzit uchun xizmatga ariza beradi. U hujjatlarini yuklaydi, admin ularni tekshiradi, driver to'laydi, admin esa tayyor hujjatni (ruxsatnoma, polis, sertifikat) yuklaydi va driver uni yuklab oladi.

Hamma servislar **bitta API** orqali ishlaydi, servis turi URL'dagi `{type}` qismi bilan beriladi. Eski 7 ta alohida tizim (Queue, KazEPI, Uzepi va boshqalar) **ishlatilmaydi**, yangi ekranlarni faqat shu hujjatdagi endpointlarga quring.

### 1.2 8 ta servis turi

| `type` | Nomi (`type_label`) | Narx variantlari (`variant`) | Ariza yuborilgach darhol to'lanadimi? |
|---|---|---|---|
| `queue` | Navbat | `with_cmr` (CMR bilan), `without_cmr` (CMR siz) | Yo'q |
| `kazepi` | KazEPI | `default` | Yo'q |
| `uzepi` | UzEPI | `default` | Yo'q |
| `russia_queue` | Rossiya navbati | `default` | **Ha** |
| `insurance` | Sug'urta | `kazakhstan` (Qozog'iston), `russia` (Rossiya) | **Ha** |
| `guarantee` | Kafolat | `default` | Yo'q |
| `bakat` | Bakat | `default` | Yo'q |
| `kazavtajuli` | Kazavtajuli | `default` | Yo'q |

Bu hozirgi variantlar. **Admin yangi variant qo'sha oladi yoki mavjudini o'chira oladi** ([5.3](#53-narxlarni-boshqarish)), shuning uchun frontend variantlarni kodga qotirib yozmasin, har doim `pricing` ro'yxatidan olsin.

`russia_queue` va `insurance` arizalarida "to'lov kutilmoqda" bosqichi **yo'q**. Driver ariza yuborgan zahoti to'lashi mumkin.

### 1.3 Holatlar (status)

```
                    ┌──── russia_queue, insurance: shu bosqichdan to'g'ridan-to'g'ri to'lov ────┐
                    │                                                                            ▼
pending_review ──► waiting_payment ──► payment_approved ──► approved
(Ko'rib chiqilmoqda) (To'lov kutilmoqda)   (To'lov tasdiqlandi)   (Tasdiqlandi)

Istalgan yakunlanmagan holatdan: ──► rejected (Rad etildi) / cancelled (Bekor qilindi)
```

| `status` | `status_label` | Kim o'tkazadi | Driver nima qila oladi |
|---|---|---|---|
| `pending_review` | Ko'rib chiqilmoqda | ariza yaratilganda | Kutadi. `russia_queue` va `insurance` uchun **to'lash** mumkin |
| `waiting_payment` | To'lov kutilmoqda | admin | **To'laydi** (hamyon yoki Click) |
| `payment_approved` | To'lov tasdiqlandi | to'lov avtomatik o'tkazadi | Kutadi |
| `approved` | Tasdiqlandi | admin (tayyor hujjat bilan) | **Tayyor hujjatni yuklab oladi** |
| `rejected` | Rad etildi | admin (sabab bilan) | Sababni ko'radi, yangi ariza beradi |
| `cancelled` | Bekor qilindi | admin | Yangi ariza beradi |

- `approved`, `rejected` va `cancelled` **yakuniy** holatlar, ular boshqa o'zgarmaydi.
- To'lov **avtomatik tasdiqlanadi**, admin uni tasdiqlamaydi: hamyondan to'lash darhol, Click esa o'z serveridan xabar kelganda. Chek yuklab, admin tasdiqlaydigan eski yo'l **olib tashlangan**.

### 1.4 Bir turdagi faqat bitta ochiq ariza
Driverda har bir `type` bo'yicha **bir vaqtda faqat bitta yakunlanmagan ariza** bo'ladi. Ikkinchisini yaratishga urinish 422 (`response.service.already_active`) qaytaradi. Shuning uchun to'lov endpointlari `{id}` so'ramaydi: ular driverning shu turdagi ochiq arizasi bilan ishlaydi.

---

## 2. Driver ilovasi

- **Base:** `{API_URL}/api`.
- **Headerlar:** `Authorization: Bearer <driver token>`, `Accept: application/json`.
- **Muvaffaqiyatli javob konverti:** `{ "success": true, "message": "...", "data": ... }`.

| Metod | Endpoint | Nima uchun |
|---|---|---|
| GET | `/driver/services/{type}` | Shu turdagi ochiq ariza **yoki** narxlar |
| GET | `/driver/services` | **Barcha arizalar tarixi** (yangi) |
| GET | `/driver/services/{id}` | Bitta ariza, ID bo'yicha, istalgan holatda (yangi) |
| GET | `/driver/services/{type}/{id}` | Bitta ariza, tur va ID bo'yicha |
| POST | `/driver/services/{type}` | Ariza yaratish (multipart) |
| POST | `/driver/services/{type}/pay-from-wallet` | Hamyondan to'lash |
| GET | `/driver/services/{type}/click-link` | Click to'lov havolasi |

### 2.1 `GET /driver/services/{type}`: servis ekrani uchun
Servis ekraniga kirganda nima ko'rsatishni shu javob belgilaydi.

**Ochiq ariza yo'q** bo'lsa, narxlar va "Ariza berish" tugmasi ko'rsatiladi:

```json
{
  "success": true,
  "message": "success",
  "data": {
    "active": null,
    "pricing": [
      { "id": 1, "service_type": "queue", "variant": "with_cmr", "title": "Navbat — CMR bilan", "price": "130000.00", "currency": "UZS",
        "service_key": "queue", "condition": "with_cmr", "label": "Navbat — CMR bilan" },
      { "id": 2, "service_type": "queue", "variant": "without_cmr", "title": "Navbat — CMR siz", "price": "140000.00", "currency": "UZS",
        "service_key": "queue", "condition": "without_cmr", "label": "Navbat — CMR siz" }
    ]
  }
}
```

**Ochiq ariza bor** bo'lsa, arizaning holati ko'rsatiladi. Bu holda `pricing` bo'sh keladi:

```json
{
  "success": true,
  "message": "success",
  "data": {
    "active": { "id": 6, "type": "kazepi", "status": "waiting_payment", "status_label": "To'lov kutilmoqda", "price": "32000.00", "currency": "UZS", "documents": [ ... ], "status_history": [ ... ] },
    "pricing": []
  }
}
```

- `pricing`: shu servisning **faol** narx variantlari, `sort_order` bo'yicha tartiblangan. Hozir `queue` va `insurance`da 2 tadan variant, qolganlarida bittadan (`default`).
- `title` **driverning tilida** keladi (`uz`, `uz_cyrillic`, `ru`, `en`). Ekranda shuni ko'rsating.
- `price` o'nli son satri ko'rinishida (`"130000.00"`), `currency` esa valyuta kodi.
- Bir nechta variant bo'lsa, driverga tanlov bering (masalan segmented control), tanlangan qatorning `variant` qiymatini ariza bilan yuboring ([2.4](#24-post-driverservicestype-ariza-yaratish)).
- `service_key`, `condition` va `label` eski shakl, ular faqat eski ilova versiyalari uchun qoldirilgan. Yangi kodda ishlatmang.
- `active` ariza **yakunlangach** (`approved`, `rejected`, `cancelled`) bu javobda ko'rinmaydi. Unga tarix yoki ID orqali murojaat qilinadi.

### 2.2 `GET /driver/services`: arizalar tarixi (yangi)
Driverning **barcha** arizalari, eng yangisi birinchi. Istalgan tur va istalgan holat, yakunlanganlari ham kiradi.

| Parametr | Majburiy | Qiymat |
|---|---|---|
| `type` | Yo'q | 8 ta turdan biri |
| `status` | Yo'q | 6 ta holatdan biri |
| `per_page` | Yo'q | 1–50, standart qiymat 15 |
| `page` | Yo'q | Sahifa raqami |

```json
{
  "success": true,
  "message": "Operation successful",
  "data": [
    { "id": 57, "type": "kazepi", "type_label": "KazEPI", "status": "rejected", "status_label": "Rad etildi", "rejection_reason": "CMR noaniq", "price": "32000.00", "currency": "UZS", "documents": [ ... ], "created_at": "..." }
  ],
  "pagination": { "current_page": 1, "last_page": 1, "per_page": 15, "total": 2, "from": 1, "to": 2, "links": { "first": "...", "last": "...", "prev": null, "next": null } }
}
```

- Har bir arizada `documents` keladi, shuning uchun tasdiqlangan arizaning **tayyor hujjatini ro'yxatning o'zidan** yuklab olish mumkin.
- Noto'g'ri `type` yoki `status` yuborilsa, 422 (validatsiya xatosi) qaytadi.
- Bu ro'yxatda `status_history` kelmaydi. U kerak bo'lsa, arizani ID bo'yicha oching.

### 2.3 `GET /driver/services/{id}`: ariza ID bo'yicha (yangi)
Bitta ariza, istalgan holatda, servis turini bilish shart emas. Push notification bosilganda ham, tarixdan bosilganda ham shu endpoint ishlatiladi.

- Driver **faqat o'z arizasini** ocha oladi. Boshqaniki 404 qaytaradi: `{"success": false, "message": "Service not found"}`.
- Javob: `data: Service` ([8-bo'lim](#8-typescript-tiplari)).

`GET /driver/services/{type}/{id}` ham ishlaydi, lekin `type` arizaning haqiqiy turiga mos kelmasa, 404 qaytadi. Yangi kodda `/driver/services/{id}` ni ishlating.

### 2.4 `POST /driver/services/{type}`: ariza yaratish
#### Hujjatlarni oldindan yuklash

Bir arizaning hujjatlari 30–40 MB bo'lishi mumkin, shuning uchun fayllar arizaning ichida **yuborilmaydi**. Har bir fayl
alohida so'rov bilan oldindan yuklanadi, ariza esa faqat ularning `id`larini oladi. Shunda sekin internetda ham har bir
so'rov kichik bo'ladi, uzilib qolgan fayl esa yolg'iz o'zi qayta yuklanadi.

**`POST /driver/services/uploads`**: bitta fayl, `multipart/form-data`.

| Maydon | Majburiy | Qoida |
|---|---|---|
| `file` | Ha | `jpg`, `jpeg`, `png`, `heic`, `pdf`, `doc`, `docx`; **10 MB gacha** |

**Javob 201:**

```json
{
  "success": true,
  "message": "response.service.upload_created",
  "data": {
    "id": 15,
    "file_name": "cmr.pdf",
    "mime_type": "application/pdf",
    "extension": "pdf",
    "size": 845120,
    "created_at": "2026-10-08T10:00:00.000000Z",
    "expires_at": "2026-10-09T10:00:00.000000Z"
  }
}
```

- Fayl tanlangan zahoti yuklang va yuklanish jarayonini (progress) har bir fayl uchun alohida ko'rsating. Xato bo'lsa
  faqat shu faylni qayta yuklang.
- Rasmlarni yuborishdan oldin **siqing** (masalan, eng uzun tomoni 2000 px, JPEG sifati ~80%): telefondagi 5–8 MB
  rasm 300–800 KB bo'ladi.
- Arizaga bog'lanmagan fayl `expires_at` vaqtida (24 soatdan keyin) o'chiriladi. Ariza shu vaqtgacha yuborilmasa,
  fayllarni qaytadan yuklang.
- Bir driverda bir vaqtda ko'pi bilan **30 ta** bog'lanmagan fayl bo'lishi mumkin, oshsa 422
  `response.service.too_many_uploads` (`params.limit`).
- Daqiqasiga 60 tadan ortiq yuklash 429 qaytaradi.

**`DELETE /driver/services/uploads/{id}`**: foydalanuvchi faylni formadan olib tashlasa. Faqat o'z faylini o'chira
oladi, boshqasiniki yoki allaqachon arizaga bog'langani 404 `response.service.upload_not_found` qaytaradi.

#### Arizani yuborish

Ariza **JSON** ko'rinishida yuboriladi: fayllar oldindan yuklangan, bu yerda faqat ularning `id`lari beriladi.

| Maydon | Majburiy | Qoida |
|---|---|---|
| `border_name` | Yo'q | matn, 255 belgigacha |
| `service_date` | Yo'q | sana, `YYYY-MM-DD` |
| `time_from`, `time_to` | Yo'q | `HH:mm` |
| `variant` | Bir nechta variant bo'lsa, ha | `pricing` ro'yxatidan tanlangan qatorning `variant` qiymati. Narx shu variantdan olinadi. Yagona variantli servisda yuborilmasa ham bo'ladi (`default` olinadi) |
| `details[has_cmr]` | Eski | **Eski usul, yangi kodda ishlatmang.** `variant` yuborilmaganda `queue` uchun: `1` bo'lsa `with_cmr`, aks holda `without_cmr` |
| `details[country]` | Eski | **Eski usul.** `variant` yuborilmaganda `insurance` uchun: `russia` bo'lsa `russia`, aks holda `kazakhstan` |
| `document_types[i]` | Yo'q | hujjat turi ([7-bo'lim](#7-hujjat-turlari)) |
| `document_ids[i]`   | Yo'q | oldindan yuklangan faylning `id`si ([yuqorida](#hujjatlarni-oldindan-yuklash)). Ko'pi bilan 30 ta, takrorlanmaydi |

`document_types` va `document_ids` **parallel massivlar**: *i*-tur *i*-faylga tegishli, ikkalasining uzunligi teng bo'lishi shart. Ariza yaratilgach, fayllar arizaning hujjatlariga aylanadi va `uploads` ro'yxatidan chiqadi.

```
POST /api/driver/services/kazepi
Content-Type: application/json

{
  "border_name": "Jibek Joli",
  "service_date": "2026-10-05",
  "variant": "default",
  "document_types": ["cmr", "invoice"],
  "document_ids": [15, 16]
}
```

**Javob 201:** yaratilgan ariza, `status: "pending_review"`. Narx (`price`) va valyutasi (`currency`) tanlangan variantdan olinadi va arizaga **nusxalanadi**: keyin admin narxni o'zgartirsa ham, bu arizaning narxi o'zgarmaydi. Tanlangan variant `details.variant` maydonida saqlanadi.

**Ariza yaratilganda:**
- adminlarga real-time xabar boradi ([4.2](#42-adminga));
- xabar tranzaksiya tugagandan keyin yuboriladi.

**Xatolar:**
- driver profili tasdiqlanmagan bo'lsa (`is_verified` `completed` emas), 403 `response.service.driver_not_verified`.
  Ariza **yaratilmaydi**. Bunday driverga "Ariza berish" tugmasini bloklang va profilga yo'naltiring;
- shu turdagi ochiq ariza bor bo'lsa, 422 `response.service.already_active`;
- bu servis uchun ruxsat etilmagan hujjat turi yuborilsa, 422 `response.service.invalid_document_type`;
- `document_ids` ichida o'chirilgan, muddati o'tgan, boshqa driverniki yoki boshqa arizaga bog'langan fayl bo'lsa, 422
  `response.service.upload_not_found` (`params.document_ids`: topilmaganlari). Ariza **yaratilmaydi**, o'sha fayllarni
  qayta yuklang;
- `variant` mavjud bo'lmasa yoki o'chirilgan bo'lsa, 422 `response.service.invalid_variant`. `params.allowed` ichida ruxsat etilgan variantlar bo'ladi. Bu holatda ariza **yaratilmaydi**.

---

## 3. To'lov

To'lash mumkin bo'lgan holatlar:
- `waiting_payment`;
- `pending_review`, faqat `russia_queue` va `insurance` uchun.

Boshqa holatda to'lashga urinilsa, 422 `response.service.invalid_transition` qaytadi. To'lov **faqat bir usulda, to'liq summada**: qismini hamyondan, qismini karta bilan to'lash mumkin emas.

### 3.1 Hamyondan to'lash
```
POST /api/driver/services/{type}/pay-from-wallet
```
- Body kerak emas.
- Avval balansni `GET /driver/wallet` orqali tekshiring. Balans narxdan kam bo'lsa, bu variantni **o'chirib qo'ying**, faqat backend xatosiga tayanmang.
- **Muvaffaqiyatli bo'lsa:** darhol `status: "payment_approved"` bo'ladi, javobda yangilangan ariza keladi. Hamyondan pul yechiladi va tarixda `debit` yozuvi paydo bo'ladi.
- **Xatolar:**
  - balans yetmasa, 422 `response.service.insufficient_wallet_balance` (`params.balance`, `params.price`);
  - narx belgilanmagan bo'lsa, 422 `response.service.price_not_set`;
  - ochiq ariza yo'q bo'lsa, 404 `response.service.no_active_request`.

### 3.2 Click orqali to'lash
```
GET /api/driver/services/{type}/click-link?return_url=izidriver://services/{type}
```

```json
{ "success": true, "message": "success", "data": { "url": "https://my.click.uz/services/pay?...", "click_transaction_id": 42 } }
```

1. `data.url` ni ilova ichidagi brauzerda oching (`expo-web-browser`) yoki WebView'da. URL'ni o'zingiz yasamang.
2. **Tasdiqlash asinxron:** to'lovni Click o'z serveridan tasdiqlaydi. Brauzer yopilgach, "To'lov tekshirilmoqda…" deb ko'rsating va `GET /driver/services/{type}` ni har 3 soniyada, 60 soniyagacha so'rang, toki `status` `payment_approved` bo'lguncha.
3. Push notification kelganda ([4.1](#41-driverga)) yoki ilova fondan qaytganda ham darhol yangilang.
4. Vaqt tugasa: "To'lov hali tasdiqlanmadi. Birozdan so'ng tekshiring" deb yozing va "Yangilash" tugmasini qo'ying.

- `return_url` ixtiyoriy. U ilovaga qaytaradigan deep link bo'lishi kerak.
- Havolani qayta so'rash xavfsiz: har safar yangi urinish yaratiladi, cheklov yo'q.
- Click'da to'lov muvaffaqiyatsiz bo'lsa (karta rad etildi, foydalanuvchi bekor qildi), frontendga alohida xato kelmaydi: ariza holati shunchaki **o'zgarmaydi**. Driver qaytadan to'lashi mumkin.
- `click_transaction_id` oddiy oqim uchun kerak emas.

### 3.3 Tayyor hujjat
Admin arizani tasdiqlaganda tayyor hujjatni yuklaydi. U `documents` ichida qo'shimcha element bo'lib keladi:

```json
{ "id": 9, "document_type": "final_document", "uploaded_by_type": "admin", "file_name": "kazepi-ruxsatnoma.pdf", "status": "approved", "url": "https://.../storage/services/final-documents/....pdf", "created_at": "..." }
```

- `status === "approved"` bo'lganda `uploaded_by_type: "admin"` elementni toping va **"Hujjatni yuklab olish"** tugmasini ko'rsating (`url`).
- Driver o'zi yuklagan hujjatlarda ham `url` keladi va u **tokensiz** ochiladi: bu 60 daqiqa amal qiladigan imzolangan
  havola (`.../storage/services/documents/...?expires=...&signature=...`). Rasmni `<Image source={{ uri: url }}>` yoki
  `<img src>` ga to'g'ridan-to'g'ri bering, PDF'ni brauzerda oching. Havola eskirsa (403), arizani qayta oling: har bir
  javobda yangi havola keladi. Token bilan ishlaydigan `GET /driver/services/{id}/documents/{documentId}` ham saqlanib qolgan.
- Yakunlangan ariza `GET /driver/services/{type}` javobidan chiqib ketadi. Tayyor hujjatni tarixdan ([2.2](#22-get-driverservices-arizalar-tarixi-yangi)) yoki ID bo'yicha ([2.3](#23-get-driverservicesid-ariza-id-boyicha-yangi)) oling.

---

## 4. Notificationlar

Umumiy notification tizimi haqida batafsil: `docs/api/notifications-frontend.md`.

### 4.1 Driverga
Arizaning holati o'zgarganda driver **Expo push** oladi va notification ro'yxatiga yozuv tushadi.

| Hodisa | Push matni (driver tilida) |
|---|---|
| Admin to'lovga ruxsat berdi | «Navbat» so'rovingiz tasdiqlandi — to'lovni amalga oshiring. |
| To'lov tasdiqlandi (hamyon yoki Click) | «Navbat» uchun to'lovingiz muvaffaqiyatli tasdiqlandi. |
| Ariza tasdiqlandi | «Navbat» so'rovingiz muvaffaqiyatli yakunlandi. |
| Ariza rad etildi | «Navbat» so'rovingiz rad etildi. Sabab: … |
| Ariza bekor qilindi | «Navbat» so'rovingiz bekor qilindi. |

- Push'ning `data` maydoni: `{ "type": "services", "id": <ariza id>, "notifiable_type": "service" }`. Push bosilganda arizani `GET /driver/services/{id}` bilan oching.
- `type` hamma servis xabarlarida bir xil (`services`), chunki Driver ilovasi ularni bitta badge qilib sanaydi.
- Notification ro'yxatida servis xabarlarini filterlash: `GET /api/driver/notifications?filter=service`.
- Hamyonni to'ldirganda push bormaydi. Hamyon balansini polling bilan tekshiring.

### 4.2 Adminga
`admin` va `superadmin` rollaridagi har bir adminga `private-recipient.admin.{id}` kanali orqali real-time xabar boradi:

| `type` | Hodisa |
|---|---|
| `admin_service_submitted` | Driver yangi servis arizasi yubordi |
| `admin_service_paid` | Driver to'lov qildi. Xabarda Click yoki hamyon ekani yozilgan |

Admin notification bosganda arizani `GET /api/admin/services/{id}` bilan oching ([5.1](#51-endpointlar)). Filter: `GET /api/admin/notifications?filter=service`.

---

## 5. Admin panel

**Header:** `Authorization: Bearer <admin token>`.

### 5.1 Endpointlar

| Metod | Endpoint | Nima uchun |
|---|---|---|
| GET | `/admin/services/{type}` | Shu turdagi arizalar ro'yxati. Parametrlar: `search` (driver ismi, telefon raqami yoki `#ID`), `scope` (`active`: ishdagi arizalar, `finished`: yakunlanganlar), `status` (bitta yoki vergul bilan bir nechta: `rejected,cancelled`), `driver_id`, `date_from`, `date_to` (`service_date` bo'yicha), `per_page` (standart 20, ko'pi bilan 100). `scope=finished` da eng oxirgi yakunlangani birinchi |
| GET | `/admin/services` | **Barcha turlar** bo'yicha ro'yxat (servislar tarixi uchun). Parametrlari `/admin/services/{type}` bilan bir xil, qo'shimcha `type` (ixtiyoriy). Javobda har bir arizaning `type` maydoni bor |
| GET | `/admin/services/statistics` | Barcha turlar bo'yicha holatlar soni; `?type=` bilan bitta tur |
| GET | `/admin/services/{type}/statistics` | Holatlar bo'yicha soni: `{ "pending_review": 3, "approved": 12, … }` |
| GET | `/admin/services/{id}` | **Bitta ariza ID bo'yicha, tur kerak emas** (yangi). Notification bosilganda shu ishlatiladi |
| GET | `/admin/services/{type}/{id}` | Bitta ariza, hujjatlar va holatlar tarixi bilan |
| GET | `/admin/services/{type}/{id}/history` | Faqat holatlar tarixi, eng yangisi birinchi |
| GET | `/admin/services/{type}/{id}/documents/{documentId}` | Arizaning bitta faylini (driver yuklagan hujjat yoki tayyor hujjat) **inline** beradi: rasm va PDF brauzerda ochiladi. Admin token kerak, shuning uchun `<img src>` ga to'g'ridan-to'g'ri qo'yib bo'lmaydi: faylni token bilan `blob` qilib oling. Boshqa arizaning fayli so'ralsa 404 |
| GET | `/admin/services/{type}/{id}/documents/archive` | Arizaning **barcha** fayllari bitta `.zip` da, driverning profil hujjatlari `driver/` papkasida (`{type}-{id}-documents.zip`). Fayllar `01-cmr-<nom>.jpg` ko'rinishida raqamlangan. Hujjat bo'lmasa 404. Token kerak: `blob` qilib olib, yuklab oling |
| GET | `/admin/services/{type}/{id}/driver-documents/{fileId}` | Arizani yuborgan **driverning profil hujjati** (pasport, haydovchilik guvohnomasi, texpasport, kompaniya litsenziyasi) inline. Ro'yxat detal javobidagi `driver_documents` da (`id`, `type`, `file_name`, `status`, `comment`). Faqat shu driverning fayli, aks holda 404 |
| POST | `/admin/services/{type}/{id}/waiting-payment` | `pending_review → waiting_payment` |
| POST | `/admin/services/{type}/{id}/approve` | **multipart**, majburiy `document` maydoni (tayyor hujjat, 10 MB gacha) → `approved` |
| POST | `/admin/services/{type}/{id}/reject` | `{ "reason": "..." }` (majburiy, 1000 belgigacha) → `rejected` |
| POST | `/admin/services/{type}/{id}/cancel` | `{ "reason"?: "..." }` → `cancelled` |

- Ro'yxat javobi: `data: Service[]` va `pagination`, driver tarixidagi bilan bir xil shaklda.
- **Arizani kim yuborgani:** admin ro'yxatida va detalida (`/admin/services/{type}`, `/admin/services/{id}`, `/admin/services/{type}/{id}`) har bir arizada `driver` obyekti keladi:
  ```json
  "driver_id": 52,
  "driver": { "id": 52, "fio": "Rahimov Umudjon", "phone_number": "+998901234567" }
  ```
  Amal endpointlari (`approve`, `reject` va boshqalar) javobida `driver` obyekti yo'q, faqat `driver_id` bor.
- **Hujjat havolalari (admin):** detal javobida (`/admin/services/{id}`, `/admin/services/{type}/{id}`) har bir hujjatning `url`i
  **tokensiz** ochiladi: driver yuklagan fayl uchun 60 daqiqalik imzolangan havola, admin yuklagan yakuniy hujjat va
  `driver_documents[].url` (driverning profil hujjatlari) uchun ochiq `storage` havolasi. `<img src>` ga to'g'ridan-to'g'ri
  qo'yish mumkin. Havola eskirsa (403), detalni qayta so'rang.
- Amal endpointlari yangilangan arizani (`data: Service`) qaytaradi va driverga push yuboradi.

### 5.2 Qaysi holatda qaysi tugma
Backend faqat quyidagilarni tekshiradi, qolgan cheklovlar **frontend zimmasida**:

| Amal | Backend ruxsat beradi | Tavsiya etilgan UI qoidasi |
|---|---|---|
| To'lovga ruxsat (`waiting-payment`) | faqat `pending_review`, va `russia_queue`/`insurance` bo'lmasa | Shu holatda ko'rsating |
| **Tasdiqlash** (`approve`) | **faqat `payment_approved`** (to'lov tasdiqlangan) | Shu holatda ko'rsating |
| Rad etish (`reject`) | istalgan yakunlanmagan holat | `pending_review` va `waiting_payment` da ko'rsating |
| Bekor qilish (`cancel`) | istalgan yakunlanmagan holat | Yakunlanmagan holatlarda, tasdiqlash oynasi bilan |

To'lanmagan arizani tasdiqlab bo'lmaydi: `payment_approved` bo'lmagan holatda `approve` 422 `response.service.invalid_transition` qaytaradi, `params.from` joriy holatni, `params.expected` esa `payment_approved`ni bildiradi.

Yakunlangan arizada har qanday amal 422 `response.service.already_final` qaytaradi. Holatga mos kelmagan boshqa amallar ham 422 `response.service.invalid_transition` qaytaradi.

---

### 5.3 Narxlarni boshqarish
Narxlar `service_prices` jadvalida saqlanadi: har bir servis turi va varianti uchun bitta qator.

| Metod | Endpoint | Permission | Nima qiladi |
|---|---|---|---|
| GET | `/api/admin/service-prices?service_type=&is_active=` | `service-pricing.view` | Barcha narxlar (faolsizlari ham), tur va tartib bo'yicha |
| GET | `/api/admin/service-prices/{id}` | `service-pricing.view` | Bitta narx |
| POST | `/api/admin/service-prices` | `service-pricing.update` | Yangi variant qo'shish |
| PUT | `/api/admin/service-prices/{id}` | `service-pricing.update` | Narx, nomlar, valyuta, faollik va tartibni o'zgartirish |

Adminga javob hamma tillardagi nomlar bilan qaytadi:

```json
{
  "id": 11, "service_type": "queue", "variant": "priority",
  "title": "Navbat — tezkor",
  "titles": { "uz": "Navbat — tezkor", "ru": "Очередь — срочно" },
  "price": "250000.00", "currency": "UZS", "currency_id": 1,
  "is_active": true, "sort_order": 5, "updated_at": "..."
}
```

**Yangi variant qo'shish** (`POST`):

```json
{
  "service_type": "queue",
  "variant": "priority",
  "title": { "uz": "Navbat — tezkor", "uz_cyrillic": "Навбат — тезкор", "ru": "Очередь — срочно", "en": "Queue — priority" },
  "price": 250000,
  "currency_id": 1,
  "is_active": true,
  "sort_order": 5
}
```

- `variant`: kichik lotin harflari, raqamlar va `_`. Bitta servisda takrorlanmaydi, aks holda 422 qaytadi.
- `title.uz` majburiy, qolgan tillar ixtiyoriy. Boshqa tillar va bo'sh qiymatlar saqlanmaydi.
- `currency_id` ko'rsatilmasa, UZS olinadi. `is_active` standart qiymati `true`, `sort_order` esa `0`.
- Qo'shilgan variant driverning narxlar ro'yxatida **darhol** paydo bo'ladi.

**O'zgartirish** (`PUT`): `price`, `title`, `currency_id`, `is_active` va `sort_order` maydonlarining istalganini yuborish mumkin.
- `title` **birlashtiriladi**: faqat `{ "title": { "ru": "..." } }` yuborilsa, qolgan tillar saqlanadi.
- `service_type` va `variant` **o'zgartirib bo'lmaydi** (422), chunki eski arizalar shu variantga tayanadi.
- **O'chirish endpointi yo'q.** Narxni olib tashlash uchun `{ "is_active": false }` yuboring. Shunda driver uni ko'rmaydi va tanlay olmaydi, eski arizalar esa o'zgarmaydi.

**UI tavsiyasi:** servis turlari bo'yicha guruhlangan jadval: nomi, variant, narx, faollik tugmasi, tahrirlash. Tepada "Variant qo'shish" tugmasi, formada 4 til uchun nom maydonlari.

## 6. Hamyon

Driver va Carrier'ning har birida bittadan hamyon bo'ladi.

### 6.1 `GET /{guard}/wallet`: balans va tarix
`{guard}` bu `driver` yoki `carrier`.

```json
{
  "success": true,
  "message": "success",
  "data": {
    "balance": "75000.00",
    "transactions": {
      "current_page": 1,
      "data": [
        { "id": 15, "type": "credit", "amount": "20000.00", "source": "click", "status": "completed", "reason": null, "created_at": "..." },
        { "id": 14, "type": "debit", "amount": "32000.00", "source": "manual", "status": "completed", "reason": "Xizmat to'lovi: #6 (KazEPI)", "created_at": "..." }
      ],
      "per_page": 20,
      "total": 2
    }
  }
}
```

- `transactions` oddiy sahifalangan ro'yxat (`?per_page=`, standart 20), eng yangisi birinchi.
- Hamyon hali yaratilmagan bo'lsa, `balance: 0` va `transactions: []` keladi.
- `type` qiymatlari: `credit` (kirim) yoki `debit` (chiqim).
- `source` qiymatlari: `click` (Click orqali to'ldirilgan) yoki `manual` (admin qo'lda to'ldirgan yoki servis to'lovi). Ikonkani shunga qarab tanlash mumkin.

### 6.2 Click orqali hamyonni to'ldirish
```
GET /api/{guard}/wallet/click-link?amount=20000&return_url=izidriver://wallet
```
- `amount` majburiy, musbat son (so'mda). Javob servisdagi bilan bir xil: `data: { url, click_transaction_id }`.
- `data.url` ni oching. Keyin `GET /{guard}/wallet` ni polling qilib, `balance` oshganini va `source: "click"` bo'lgan yangi yozuv paydo bo'lganini kuting.
- Hamyon to'ldirilganda push bormaydi.

### 6.3 Admin: hamyonni boshqarish
`{type}` bu **foydalanuvchi turi** (`driver` yoki `carrier`), servis turi emas.

| Metod | Endpoint | Body |
|---|---|---|
| GET | `/admin/actors/{type}/{id}/wallet` | — |
| POST | `/admin/actors/{type}/{id}/wallet/top-up` | `{ "amount": 50000, "reason"?: "..." }` |
| POST | `/admin/actors/{type}/{id}/wallet/debit` | `{ "amount": 10000, "reason"?: "..." }` |

---

## 7. Hujjat turlari

`document_types[]` faqat shu servis uchun **ruxsat etilgan** turlardan iborat bo'lishi kerak, aks holda 422 qaytadi.

"Majburiy" ustuni UI uchun tavsiya: backend majburiy hujjatsiz ham arizani qabul qiladi, lekin admin to'liq bo'lmagan arizani rad etishi mumkin. Formada majburiylarni "Majburiy", qolganlarini "Ixtiyoriy" deb belgilang va majburiylar yuklanmaguncha yuborish tugmasini o'chirib turing.

| `type` | Majburiy (tavsiya) | Ixtiyoriy |
|---|---|---|
| `kazepi` | `cmr`, `invoice`, `packing_list`, `export_declaration`, `tir` | `ct1`, `fito`, `obshiy_forma`, `forma_a`, `other` |
| `uzepi` | `cmr`, `export_declaration`, `invoice`, `packing_list` | `ct1`, `fito`, `obshiy_forma`, `forma_a`, `ikr`, `conformity_certificate`, `additional_document`, `other` |
| `guarantee` | `cmr`, `invoice`, `packing_list`, `export_declaration` | `ct1`, `fito`, `obshiy_forma`, `forma_a`, `other` |
| `queue` | `polis`; `with_cmr` varianti tanlansa `cmr` ham | — |
| `insurance` | `insurance_certificate` (bitta fayl) | — |
| `russia_queue`, `bakat`, `kazavtajuli` | — | — (hujjat yuklash qismini yashiring) |

`queue` va `insurance` ro'yxatlari yakuniy, ular eski servislardagi bilan bir xil. `russia_queue`, `bakat` va `kazavtajuli` uchun hujjat yuklanmaydi.

**Hujjat nomlari:**

| Kalit | Nomi |
|---|---|
| `cmr` | CMR |
| `invoice` | Invoys |
| `packing_list` | Qadoqlash varaqasi |
| `export_declaration` | Eksport deklaratsiyasi |
| `tir` | TIR karnet |
| `ct1` | CT-1 |
| `fito` | Fitosanitar sertifikat |
| `obshiy_forma` | Umumiy shakl |
| `forma_a` | A shakli (Form A) |
| `ikr` | IKR |
| `conformity_certificate` | Muvofiqlik sertifikati |
| `additional_document` | Qo'shimcha hujjat |
| `other` | Boshqa |
| `polis` | Polis |
| `insurance_certificate` | Sug'urta litsenziyasi |
| `final_document` | Tayyor hujjat (faqat admin yuklaydi) |

---

## 8. TypeScript tiplari

```ts
export type ServiceType =
  | 'queue' | 'kazepi' | 'uzepi' | 'russia_queue'
  | 'insurance' | 'guarantee' | 'bakat' | 'kazavtajuli';

export type ServiceStatus =
  | 'pending_review' | 'waiting_payment' | 'payment_approved'
  | 'approved' | 'rejected' | 'cancelled';

export const FINAL_STATUSES: ServiceStatus[] = ['approved', 'rejected', 'cancelled'];
export const PAYS_RIGHT_AWAY: ServiceType[] = ['russia_queue', 'insurance'];

/** POST /driver/services/uploads → data */
export interface ServiceUpload {
    id: number;               // POST /driver/services/{type} → document_ids[]
    file_name: string;
    mime_type: string | null;
    extension: string | null;
    size: number;             // bayt
    created_at: string;
    expires_at: string;       // shu vaqtgacha arizaga bog'lanmasa, o'chiriladi
}

/** GET /driver/services/{type} → data.pricing[] */
export interface Pricing {
  id: number;
  service_type: ServiceType;
  variant: string;          // 'with_cmr' | 'without_cmr' | 'kazakhstan' | 'russia' | 'default' | … (admin qo'shishi mumkin)
  title: string;            // driverning tilida
  price: string;            // "130000.00"
  currency: string;         // "UZS"
  /** @deprecated eski ilovalar uchun */ service_key: string;
  /** @deprecated */ condition: string;
  /** @deprecated */ label: string;
}

/** Admin: /admin/service-prices */
export interface AdminServicePrice {
  id: number;
  service_type: ServiceType;
  variant: string;
  title: string;
  titles: Partial<Record<'uz' | 'uz_cyrillic' | 'ru' | 'en', string>>;
  price: string;
  currency: string;
  currency_id: number;
  is_active: boolean;
  sort_order: number;
  updated_at: string;
}

export interface ServiceDocument {
  id: number;
  document_type: string;               // 'final_document' bu admin yuklagan tayyor hujjat
  uploaded_by_type: 'driver' | 'admin';
  file_name: string;
  status: string;
  url: string;                         // tokensiz ochiladi: driver fayli 60 daqiqalik imzolangan havola, yakuniy hujjat ochiq havola
  created_at: string;
}

export interface ServiceStatusChange {
  id: number;
  from_status: ServiceStatus | null;
  to_status: ServiceStatus;
  to_status_label: string;
  comment: string | null;              // masalan "Click orqali to'landi", rad etish sababi
  changed_by: number | null;
  created_at: string;
}

export interface Service {
  id: number;
  driver_id: number;
  /** Faqat admin ro'yxati va detalida keladi */
  driver?: { id: number; fio: string | null; phone_number: string } | null;
  type: ServiceType;
  type_label: string;                  // "KazEPI"
  status: ServiceStatus;
  status_label: string;                // "To'lov kutilmoqda"
  border_name: string | null;
  service_date: string | null;         // YYYY-MM-DD
  time_from: string | null;            // HH:mm
  time_to: string | null;
  price: string | null;                // ⚠️ null bo'lishi mumkin
  currency: string | null;             // "UZS", narx bilan birga nusxalanadi; price null bo'lsa null
  details: { variant?: string; has_cmr?: boolean | string; country?: string } | null;
  rejection_reason: string | null;
  reviewed_at: string | null;
  paid_at: string | null;
  completed_at: string | null;
  documents?: ServiceDocument[];                 // ro'yxat va detalda keladi
  status_history?: ServiceStatusChange[];        // faqat detal va `active` javobida keladi
  created_at: string;
}

export interface Paginated<T> {
  success: true;
  message: string;
  data: T[];
  pagination: { current_page: number; last_page: number; per_page: number; total: number; from: number | null; to: number | null };
}

/** Driver: shu arizani hozir to'lash mumkinmi */
export const canPay = (s: Service) =>
  s.status === 'waiting_payment' || (s.status === 'pending_review' && PAYS_RIGHT_AWAY.includes(s.type));

/** Admin yuklagan tayyor hujjat (bo'lsa) */
export const finalDocument = (s: Service) =>
  s.documents?.find((d) => d.uploaded_by_type === 'admin' && d.url) ?? null;
```

---

## 9. Xatolar

Backend xatolari quyidagi ko'rinishda keladi: `{ "success": false, "message": { "key": "...", "params": { ... } } }`.

| `message.key` | Status | Qachon | Foydalanuvchiga |
|---|---|---|---|
| `response.service.driver_not_verified` | 403 | Driver profili tasdiqlanmagan (`params.is_verified`: joriy holat) | "Ariza berish uchun profilingiz tasdiqlangan bo'lishi kerak" |
| `response.service.already_active` | 422 | Shu turdagi ochiq ariza bor | "Sizda bu xizmat bo'yicha ochiq ariza bor" |
| `response.service.invalid_document_type` | 422 | Ruxsat etilmagan hujjat turi | "Bu xizmat uchun noto'g'ri hujjat turi" |
| `response.service.upload_not_found`      | 422/404 | Fayl `id`si topilmadi (o'chgan, muddati o'tgan, boshqaniki) | Faylni qayta yuklashni taklif qiling    |
| `response.service.too_many_uploads`      | 422 | Bog'lanmagan fayllar soni limitdan oshdi (`params.limit`) | "Juda ko'p fayl yuklandi", ortiqchasini o'chiring |
| `response.service.no_active_request` | 404 | To'lov yoki Click havolasi so'raldi, lekin ochiq ariza yo'q | "Avval ariza yarating" |
| `response.service.insufficient_wallet_balance` | 422 | Balans yetmaydi | "Hamyonda mablag' yetarli emas" |
| `response.service.price_not_set` | 422 | Narx belgilanmagan | "Narx hali belgilanmagan, admin bilan bog'laning" |
| `response.service.invalid_variant` | 422 | `variant` mavjud emas yoki o'chirilgan (`params.allowed`: ruxsat etilganlar) | "Bu variant hozir mavjud emas" va narxlarni qayta yuklang |
| `response.service.invalid_transition` | 422 | Amal joriy holatga mos emas, masalan to'lanmagan arizani tasdiqlash | "Bu amalni hozir bajarib bo'lmaydi" va ekranni yangilang |
| `response.service.already_final` | 422 | Yakunlangan arizaga amal (admin) | "Ariza allaqachon yakunlangan" |
| `response.service.skips_waiting_payment` | 422 | `russia_queue`/`insurance` uchun "To'lovga ruxsat" bosildi (admin) | Bu tugmani ko'rsatmang |
| Validatsiya (`errors` obyekti) | 422 | Maydon noto'g'ri | Maydon ostida ko'rsating |
| `"Service not found"` | 404 | Ariza yo'q yoki boshqa driverniki (`message` oddiy satr) | "Ariza topilmadi" |
| `"Route not found"` | 404 | URL'dagi `type` 8 ta qiymatdan biri emas yoki URL umuman noto'g'ri | Dasturiy xato: URL va `type`ni tekshiring |
| — | 401 | Token eskirgan | Login'ga qaytaring |

---

## 10. Checklist

**Driver ilovasi**
- [ ] Servislar ekrani 8 ta turni ko'rsatadi: ochiq ariza bo'lsa uning holati, bo'lmasa narxi.
- [ ] Har bir hujjat tanlangan zahoti `POST /driver/services/uploads` bilan alohida yuklanadi (rasmlar oldin siqiladi), progress va qayta urinish fayl bo'yicha.
- [ ] Ariza JSON bilan yuboriladi, `document_types`/`document_ids` parallel massivlar; formadan olib tashlangan fayl `DELETE /driver/services/uploads/{id}` bilan o'chiriladi.
- [ ] Variantlar `pricing` ro'yxatidan olinadi, kodga qotirib yozilmaydi. Nom sifatida `title` ko'rsatiladi.
- [ ] Bir nechta variant bo'lsa, tanlov narxni jonli o'zgartiradi va arizada `variant` yuboriladi.
- [ ] To'lov tugmasi faqat `canPay()` rost bo'lganda chiqadi.
- [ ] Balans yetmasa, hamyondan to'lash o'chiq.
- [ ] Click to'lovidan keyin polling orqali `payment_approved` kutiladi.
- [ ] Tasdiqlangan arizada "Hujjatni yuklab olish" ishlaydi (`finalDocument()`).
- [ ] "Arizalarim" ekrani `GET /driver/services` bilan ishlaydi: sahifalash, `status` va `type` filteri.
- [ ] Push bosilganda ariza `GET /driver/services/{id}` bilan ochiladi.
- [ ] `price: null` holati to'g'ri ko'rsatiladi.

**Admin panel**
- [ ] Har bir tur uchun ro'yxat, filterlar va statistika bor.
- [ ] "Tasdiqlash" tugmasi faqat `payment_approved` holatida chiqadi, yakuniy hujjat yuklash bilan.
- [ ] Ro'yxatda va detalda arizani yuborgan driverning ismi va telefoni ko'rinadi (`driver`).
- [ ] "To'lovga ruxsat" `russia_queue` va `insurance` uchun ko'rsatilmaydi.
- [ ] Rad etishda sabab majburiy.
- [ ] Notification bosilganda ariza `GET /admin/services/{id}` bilan ochiladi.
- [ ] Narxlar sahifasi: ro'yxat, variant qo'shish (4 tilda nom), narxni tahrirlash, faollashtirish/o'chirish.

---

## 11. Backendda hali yo'q narsalar

| Nima yo'q | Ta'siri | Vaqtinchalik yechim |
|---|---|---|
| Hamyon to'ldirilganda push | Balans o'zgarishini faqat polling bilan bilish mumkin | `GET /{guard}/wallet` ni polling qiling |
| `russia_queue`, `bakat`, `kazavtajuli` uchun hujjat turlari | Bu servislarda hujjat yuklab bo'lmaydi | Hujjat qismini yashiring |
