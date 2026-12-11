# Bildirishnoma sozlamalari: push'larni yoqish va o'chirish — mobil ilovaga qo'shish

> **Bu hujjat kim uchun:** Driver mobil ilovasi dasturchisi va uning AI yordamchisi uchun. Unda haydovchi
> ilovasiga "Bildirishnomalar" sozlamalari ekranini qo'shish uchun kerakli hamma narsa bor: endpointlar,
> maydonlar, kategoriyalar, ekran mantiqi va tekshiruv ro'yxati.
>
> Oxirgi yangilanish: 2026-11-17 (yuk bozori olib tashlangach `cargo` kategoriyasi "Reyslar" bo'ldi). Endpointlar, maydonlar va xatolar kod bilan solishtirilgan.
>
> Qisqa texnik ro'yxat: `docs/postman/POSTMAN_CHANGELOG.md` (2026-11-17 yozuvi). Notification tizimining o'zi:
> `docs/api/notifications-frontend.md`.

---

## 0. Qisqacha: nima qilish kerak

1. Sozlamalarga **"Bildirishnomalar"** ekranini qo'shing: bitta umumiy switch va har bir kategoriya uchun
   alohida switch (4-bo'lim).
2. Ekran ochilganda `GET /api/driver/notifications/settings` ni chaqiring (2.1).
3. Switch bosilganda faqat o'zgargan qiymatni `PUT /api/driver/notifications/settings` ga yuboring (2.2).
4. Kategoriyalar ro'yxatini, nomlarini va izohlarini **serverdan oling**, ilovada qattiq yozib qo'ymang (3-bo'lim).
5. Telefonda bildirishnomaga ruxsat berilmagan bo'lsa, ekranda ogohlantirish ko'rsating (5-bo'lim).

---

## 1. Qanday ishlaydi

- Sozlama **serverda**, haydovchining akkauntida saqlanadi. Ilova qayta o'rnatilsa yoki boshqa telefondan
  kirilsa ham sozlama saqlanib qoladi.
- **Standart holatda hammasi yoqilgan.** Haydovchi hech narsa o'zgartirmasa, push'lar avvalgidek keladi.
- Sozlama faqat **push**ga (telefonga keladigan Expo xabariga) ta'sir qiladi:
  - o'chirilgan kategoriyadagi bildirishnoma baribir **saqlanadi**;
  - u `GET /api/driver/notifications` ro'yxatida chiqadi;
  - `undercount` (o'qilmaganlar soni) ham uni hisoblaydi;
  - faqat telefonga push kelmaydi.
- **Umumiy switch** (`push_enabled`) o'chirilsa, hech qanday push kelmaydi. Kategoriyalarning holati esa
  saqlanib qoladi: umumiy switch qayta yoqilsa, avval o'chirilgan kategoriyalar o'chiqligicha qoladi.
- Push faqat telefon Expo token'ini yuborgan bo'lsa keladi (`POST /api/driver/fcm-token`, bu endpoint
  o'zgarmagan). Token bor-yo'qligini `has_push_token` maydoni ko'rsatadi.

```
Hodisa (masalan, taklifingiz qabul qilindi)
   │
   ├─► bildirishnoma bazaga yoziladi ── ro'yxatda va o'qilmaganlar sonida ko'rinadi (har doim)
   │
   └─► push yuboriladimi?
         push_enabled = false            → yo'q
         kategoriya o'chirilgan          → yo'q
         Expo token yo'q                 → yo'q
         aks holda                       → ha
```

---

## 2. Endpointlar

Ikkalasi ham haydovchi token'i bilan ishlaydi: `Authorization: Bearer <driver token>`. Token bo'lmasa `401`.

| Metod | URL | Nima qiladi |
|---|---|---|
| `GET` | `/api/driver/notifications/settings` | Joriy sozlamalar |
| `PUT` | `/api/driver/notifications/settings` | Sozlamalarni o'zgartirish (faqat yuborilgan maydonlar) |

### 2.1 `GET /api/driver/notifications/settings`

Javob (`200`):

```json
{
  "success": true,
  "message": "Notification settings loaded successfully.",
  "data": {
    "push_enabled": true,
    "has_push_token": true,
    "categories": [
      {
        "key": "cargo",
        "enabled": true,
        "label": "Reyslar",
        "description": "Bir martalik reyslarga arizalaringiz natijasi, reysga tayinlanish yoki reysdan olinish"
      },
      {
        "key": "saved_search",
        "enabled": true,
        "label": "Saqlangan qidiruvlar",
        "description": "Saqlangan qidiruvingizga mos yangi transport e'loni chiqqanda"
      },
      {
        "key": "transport_offer",
        "enabled": true,
        "label": "Transport e'lonlari",
        "description": "E'loningizga kelgan so'rovlar, so'rovlaringiz natijasi va baholar"
      },
      {
        "key": "service",
        "enabled": true,
        "label": "Servislar va to'lovlar",
        "description": "Servis arizalari holati, to'lov tasdiqlanishi va tayyor hujjatlar"
      },
      {
        "key": "vacancy",
        "enabled": true,
        "label": "Vakansiyalar va ish",
        "description": "Vakansiyaga arizalaringiz bosqichlari, suhbatga taklif va ish taklifi"
      },
      {
        "key": "trip_declaration",
        "enabled": true,
        "label": "Reyslar va sovg'ali o'yin",
        "description": "Reys deklaratsiyasi tasdiqlanishi yoki rad etilishi, sovg'ali o'yin chiptalari"
      },
      {
        "key": "account",
        "enabled": true,
        "label": "Profil va hujjatlar",
        "description": "Profilingiz va hujjatlaringiz tekshiruvi natijasi"
      },
      {
        "key": "chat",
        "enabled": true,
        "label": "Chat xabarlari",
        "description": "Yangi chat xabarlari va support javoblari"
      }
    ]
  }
}
```

| Maydon | Tip | Ma'nosi |
|---|---|---|
| `push_enabled` | boolean | Umumiy switch. `false` bo'lsa hech qanday push kelmaydi |
| `has_push_token` | boolean | Serverda shu haydovchining Expo token'i bormi. `false` bo'lsa push umuman kelmaydi |
| `categories[]` | array | Har bir kategoriya. Tartibi ekrandagi tartib |
| `categories[].key` | string | Kategoriya kaliti, `PUT` da shu ishlatiladi |
| `categories[].enabled` | boolean | Shu kategoriyaning switch holati (umumiy switch'dan qat'i nazar) |
| `categories[].label` | string | Ekrandagi nomi |
| `categories[].description` | string | Nom ostidagi kichik izoh |

**`label` va `description` haydovchining tilida keladi** — `PUT /api/driver/update-language` da tanlangan til
(`uz`, `uz_cyrillic`, `ru`, `en`). Til o'zgartirilgandan keyin ekranni qayta yuklang (`GET` ni qayta chaqiring).

### 2.2 `PUT /api/driver/notifications/settings`

**Qisman yangilash:** faqat yuborilgan maydonlar o'zgaradi, qolgani avvalgidek qoladi. Ikkala maydon ham
ixtiyoriy.

| Maydon | Tip | Ma'nosi |
|---|---|---|
| `push_enabled` | boolean | Umumiy switch |
| `categories` | object | `{ "<key>": true/false }` — faqat o'zgargan kategoriyalar |

Misollar:

```json
// Umumiy switch'ni o'chirish
{ "push_enabled": false }

// Chat push'larini o'chirish
{ "categories": { "chat": false } }

// Bir nechtasini birga
{ "categories": { "chat": false, "saved_search": true } }
```

Javob (`200`) — `GET` bilan **aynan bir xil** shakl, o'zgarishdan keyingi holat bilan,
`"message": "Notification settings saved successfully."`. Ekranni shu javob bilan yangilang, alohida `GET`
qilish shart emas.

---

## 3. Kategoriyalar

Qaysi bildirishnoma qaysi kategoriyaga kirishi:

| `key` | Ichidagi bildirishnomalar (`type`) |
|---|---|
| `cargo` | Reyslar: `cargo_trip_application_accepted/rejected/lost`, `cargo_trip_job_cancelled`, `cargo_trip_assigned`, `cargo_trip_unassigned` (kalit tarixiy sabab bilan `cargo` deb qolgan) |
| `saved_search` | `saved_search_match` (transport e'lonlari) |
| `transport_offer` | `transport_offer_request_*`, `review_received` |
| `service` | `services` (barcha servis arizalari va to'lovlari, eski servislar ham — navbat, KazEPI, UzEPI, sug'urta, kafolat va h.k.) |
| `vacancy` | `vacancy_application_*` (ishga olish bosqichlari) |
| `trip_declaration` | `trip_declaration_approved`, `trip_declaration_rejected` |
| `account` | `driver_profile` (profil va hujjatlar tekshiruvi) |
| `chat` | Chat va support xabarlari (`data.type = "chat"` bo'lgan push'lar). Suhbatning o'zidagi "ovozsiz" (mute) sozlamasi avvalgidek ishlaydi |

**Qoidalar:**

- Kategoriyalar ro'yxatini **ilovada qattiq yozmang** — serverdagi `categories` massivini aylanib chiqib
  chizing. Keyinchalik yangi kategoriya qo'shilsa, ilova yangilanmasdan ham u ekranda chiqadi.
- Hech qaysi kategoriyaga kirmaydigan yangi turdagi bildirishnoma qo'shilsa, u faqat umumiy switch'ga
  bo'ysunadi.
- `PUT` da faqat `GET` qaytargan `key`larni yuboring. Boshqa kalit `422` qaytaradi.

---

## 4. Ekran

**Joyi:** Sozlamalar → "Bildirishnomalar" (yoki profil menyusida).

```
┌─────────────────────────────────────────┐
│ ←  Bildirishnomalar                     │
├─────────────────────────────────────────┤
│ ⚠ Telefonda bildirishnomalarga ruxsat   │  ← faqat ruxsat yo'q bo'lsa (5-bo'lim)
│   berilmagan.          [Sozlamalarni och]│
├─────────────────────────────────────────┤
│ Push-bildirishnomalar             [ ● ] │  ← push_enabled
│ Barcha bildirishnomalarni telefonga     │
│ yuborish                                │
├─────────────────────────────────────────┤
│ KATEGORIYALAR                           │
│ Reyslar                           [ ● ] │  ← categories[0]
│ Bir martalik reyslarga arizalaringiz... │
│ Saqlangan qidiruvlar              [ ● ] │
│ Saqlangan qidiruvingizga mos ...        │
│ ...                                     │
│ Chat xabarlari                    [ ○ ] │
│ Yangi chat xabarlari va support ...     │
├─────────────────────────────────────────┤
│ Bildirishnomalar o'chirilgan bo'lsa ham │
│ ular ilovadagi ro'yxatda ko'rinadi.     │
└─────────────────────────────────────────┘
```

Mantiq:

1. **Yuklash:** ekran ochilganda `GET`. Yuklanayotganda skeleton yoki loader ko'rsating; xato bo'lsa
   "Qayta urinish" tugmasini ko'rsating.
2. **Umumiy switch o'chiq bo'lsa** (`push_enabled: false`), kategoriya switch'larini **xira va bosilmaydigan**
   qiling, lekin ularning holatini (`enabled`) o'zgartirmasdan ko'rsating. Umumiy switch qayta yoqilganda ular
   avvalgi holatiga qaytadi — backend ham shunday ishlaydi.
3. **Switch bosilganda (optimistik yangilash):**
   - switch'ni darhol yangi holatga o'tkazing;
   - faqat o'zgargan qiymatni yuboring: `{ "categories": { "chat": false } }` yoki `{ "push_enabled": false }`;
   - javob kelgach ekranni javobdagi `data` bilan almashtiring;
   - xato bo'lsa switch'ni oldingi holatiga qaytaring va toast ko'rsating ("Saqlab bo'lmadi, qayta urinib ko'ring").
   - So'rov ketayotganda shu switch'ni qayta bosishni bloklang (yoki so'rovlarni ketma-ket yuboring), aks holda
     javoblar aralashib ketishi mumkin.
4. **"Saqlash" tugmasi kerak emas** — har bir switch darhol saqlanadi.
5. Pastda kichik izoh: "Bildirishnomalar o'chirilgan bo'lsa ham ular ilovadagi ro'yxatda ko'rinadi."

---

## 5. Telefon ruxsati va Expo token

Serverdagi sozlama va telefonning o'zidagi ruxsat — **ikki alohida narsa**. Push kelishi uchun ikkalasi ham
yoqilgan bo'lishi kerak.

| Holat | Nima ko'rsatish kerak |
|---|---|
| Telefonda ruxsat yo'q (`expo-notifications` → `getPermissionsAsync()` holati `granted` emas) | Ekran tepasida ogohlantirish va "Sozlamalarni ochish" tugmasi (`Linking.openSettings()`). Switch'lar ishlayveradi |
| Ruxsat bor, lekin `has_push_token: false` | Token'ni qayta oling (`getExpoPushTokenAsync`) va `POST /api/driver/fcm-token` ga yuboring, keyin `GET` ni qayta chaqiring |
| Haydovchi umumiy switch'ni **yoqdi**, lekin telefonda ruxsat yo'q | Avval `requestPermissionsAsync()` bilan ruxsat so'rang |

Ilova telefondagi ruxsatni o'zgartira olmaydi — faqat foydalanuvchini telefon sozlamalariga yo'naltiradi.

---

## 6. TypeScript tiplari

```ts
export type NotificationCategoryKey =
  | 'cargo'
  | 'saved_search'
  | 'transport_offer'
  | 'service'
  | 'vacancy'
  | 'trip_declaration'
  | 'account'
  | 'chat'
  | (string & {}) // keyin qo'shiladigan kategoriyalar uchun

export interface NotificationCategorySetting {
  key: NotificationCategoryKey
  enabled: boolean
  label: string
  description: string
}

export interface NotificationSettings {
  push_enabled: boolean
  has_push_token: boolean
  categories: NotificationCategorySetting[]
}

export interface NotificationSettingsResponse {
  success: true
  message: string
  data: NotificationSettings
}

export interface UpdateNotificationSettingsBody {
  push_enabled?: boolean
  categories?: Partial<Record<NotificationCategoryKey, boolean>>
}

// Misol
export const getNotificationSettings = () =>
  api.get<NotificationSettingsResponse>('/driver/notifications/settings')

export const updateNotificationSettings = (body: UpdateNotificationSettingsBody) =>
  api.put<NotificationSettingsResponse>('/driver/notifications/settings', body)
```

---

## 7. Xatolar

| Kod | Qachon | Nima qilish kerak |
|---|---|---|
| `401` | Token yo'q yoki eskirgan | Odatdagidek — login ekraniga |
| `422` | `push_enabled` yoki `categories.<key>` boolean emas; `categories` da noma'lum kalit | Switch'ni oldingi holatiga qaytaring. Bu ilovadagi xato — faqat `GET` qaytargan kalitlarni yuboring |

`422` javob namunasi:

```json
{
  "message": "The categories field must be an object of {category: boolean} with keys: cargo, saved_search, transport_offer, service, vacancy, trip_declaration, account, chat.",
  "errors": {
    "categories": ["The categories field must be an object of {category: boolean} with keys: cargo, saved_search, transport_offer, service, vacancy, trip_declaration, account, chat."]
  }
}
```

---

## 8. Tekshiruv ro'yxati

- [ ] Sozlamalarda "Bildirishnomalar" ekrani bor, `GET` bilan yuklanadi.
- [ ] Kategoriyalar serverdagi ro'yxatdan chiziladi, nom va izohlar haydovchining tilida.
- [ ] Switch bosilganda faqat o'zgargan qiymat `PUT` bilan ketadi va ekran javob bilan yangilanadi.
- [ ] Xato bo'lsa switch oldingi holatiga qaytadi va toast chiqadi.
- [ ] Umumiy switch o'chiq bo'lsa, kategoriya switch'lari xira va bosilmaydi, lekin holatini saqlaydi.
- [ ] Telefonda ruxsat yo'q bo'lsa, ogohlantirish va "Sozlamalarni ochish" tugmasi bor.
- [ ] `has_push_token: false` bo'lsa, token qayta olinib `POST /api/driver/fcm-token` ga yuboriladi.
- [ ] Til o'zgartirilgandan keyin ekran qayta yuklanadi.
- [ ] Sinov: `chat` ni o'chiring → chatga xabar keladi, push kelmaydi, lekin ro'yxatda xabar va o'qilmaganlar
      soni bor. Yana yoqing → push keladi.
- [ ] Sinov: umumiy switch'ni o'chiring → hech qanday push kelmaydi, bildirishnomalar ro'yxatda chiqaveradi.
