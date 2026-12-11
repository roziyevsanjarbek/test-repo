# Support chat: frontend uchun qo'llanma

> **Bu hujjat kim uchun:** Driver mobil ilovasi va Admin panel frontend dasturchilari hamda ularning AI yordamchisi (Claude) uchun. Unda driverning support (qo'llab-quvvatlash) xizmatiga yozishi va adminlarning javob berishi bo'yicha hamma narsa bor.
>
> Support chat umumiy chat tizimi ustiga qurilgan. Xabar yuborish, o'qildi belgisi, real-time va boshqalar oddiy chatdagidek ishlaydi. Bu hujjatda support'ga xos narsalar va ularga kerakli umumiy chat endpointlari yozilgan.

---

## 0. Claude uchun ko'rsatma

1. **Mavjud chat kodini toping.** Ilovada chat ekrani bo'lsa (`/api/chat/...`), support uchun **yangi ekran yasamang**, o'sha ekranni qayta ishlating. Support'ning farqi faqat suhbat qanday ochilishida ([2.1](#21-support-suhbatini-ochish)).
2. **Driver ilovasi:** "Supportga yozish" tugmasi → `POST /api/chat/support` → javobdagi suhbatni mavjud chat ekranida ochish.
3. **Admin panel:** chat ro'yxatida `type: "support"` bo'lgan suhbatlarni ajratib ko'rsating ([3-bo'lim](#3-admin-panel)). Real-time bildirishnomalarni ulang ([3.4](#34-real-time)).
4. **Shartnomaga amal qiling.** Endpoint, maydon va event nomlari backenddagi bilan aynan bir xil. Yo'q narsani o'ylab topmang.
5. Oxirida [5-bo'lim](#5-qabul-mezonlari)dagi qabul mezonlarini tekshiring.

---

## 1. Qanday ishlaydi

```
DRIVER                                   ADMINLAR (admin, superadmin)
  │
  │ "Supportga yozish"
  │ POST /api/chat/support ──► support suhbati (yaratiladi yoki borisi qaytadi)
  │
  │ POST /api/chat/conversations/{id}/messages  "Salom, yordam kerak"
  │                         ───────────────►  HAR BIR admin real-time xabar oladi,
  │                                           ticket hammaning ro'yxatida
  │                                           (nomi: driverning ismi)
  │
  │                                   Admin A javob yozadi ──► ticket Admin A'niki
  │ ◄─────────────── "Eshitaman"               (boshqa adminlarda yo'qoladi)
  │
  │ Keyingi xabarlar faqat Driver ↔ Admin A o'rtasida
```

**Asosiy qoidalar:**
- **Har bir driverda bitta support suhbati bor.** U birinchi `POST /api/chat/support` chaqiruvida yaratiladi, keyin doim o'sha suhbat qaytadi.
- **Egasiz ticket:** hali hech bir admin javob bermagan suhbat. Uni barcha adminlar ro'yxatda ko'radi, ocha oladi va driver yozgan har bir xabar haqida real-time xabar oladi.
- **Ticketni olish:** birinchi javob yozgan admin suhbatga qo'shiladi va ticket **faqat uniki** bo'ladi. Boshqa adminlar uni ro'yxatda ko'rmaydi, ocholmaydi va unga yoza olmaydi (403).
- **Adminlar faqat support suhbatlarini ko'radi.** Driverning carrier bilan shaxsiy suhbatlari adminlarga ko'rinmaydi va ochilmaydi.

---

## 2. Driver ilovasi

Barcha so'rovlarda header: `Authorization: Bearer <driver token>`, `Accept: application/json`.

### 2.1 Support suhbatini ochish

```
POST /api/chat/support
```

Body kerak emas. Javob oddiy suhbatni ochgandagi (`GET /api/chat/conversations/{id}`) bilan bir xil:

```json
{
  "conversation": {
    "id": 12,
    "type": "support",
    "name": "Qo‘llab-quvvatlash xizmati",
    "avatar": null,
    "status": "open"
  },
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 301,
        "conversation_id": 12,
        "sender_type": "driver",
        "sender_id": 52,
        "type": "text",
        "message": "Salom, yordam kerak",
        "file_url": null,
        "audio_url": null,
        "created_at": "2026-09-29T10:15:00.000000Z",
        "sender": { "id": 52, "type": "driver", "name": "Rahimov Umudjon", "avatar": { "id": 7, "url": "https://…" } },
        "reply_to": null,
        "is_read": false
      }
    ],
    "per_page": 30,
    "total": 1
  }
}
```

- `data.data`dagi xabarlar **eskisidan yangisiga** tartiblangan, sahifada 30 tadan. Eskiroq xabarlar uchun `GET /api/chat/conversations/{id}?page=2`.
- Tugma har bosilganda `POST /api/chat/support` ni chaqirish xavfsiz: ikkinchi suhbat hech qachon yaralmaydi.
- `avatar` admin javob bergandan keyin o'sha adminning rasmi bo'ladi, unga qadar `null`.
- Driver va Carrier foydalana oladi — har birining o'z support suhbati bo'ladi. Admin chaqirsa, 403 `response.chat.support_not_for_admins` qaytadi.

### 2.2 Xabar yuborish

```
POST /api/chat/conversations/{id}/messages
```

| `type` | Body | Qo'shimcha |
|---|---|---|
| `text` | `{ "type": "text", "message": "..." }` | `message` 5000 belgigacha |
| `image` | multipart: `type=image`, `file=<rasm>`, ixtiyoriy `message` | jpg, jpeg, png, gif, webp. 20 MB gacha |
| `audio` | multipart: `type=audio`, `file=<audio>` | mp3, wav, m4a, ogg, aac, webm, mp4. 20 MB gacha |
| `location` | `{ "type": "location", "latitude": 41.31, "longitude": 69.25 }` | |

- Ixtiyoriy `reply_to_id` maydoni bilan biror xabarga javob tarzida yozish mumkin.
- Javob: **201**, `{ "data": <xabar> }`.

### 2.3 O'qildi belgisi va o'qilmaganlar soni

| Metod | Endpoint | Nima uchun |
|---|---|---|
| POST | `/api/chat/conversations/{id}/read` | Suhbatdagi xabarlarni o'qilgan deb belgilaydi. Suhbat ekrani ochilganda va yangi xabar kelganda chaqiring |
| GET | `/api/chat/unread-stats` | `{ "data": { "total": 3, "unread_by_conversation": { "12": 3 } } }` |

### 2.4 Xabarni tahrirlash va o'chirish

| Metod | Endpoint | Qoida |
|---|---|---|
| PUT | `/api/chat/messages/{messageId}` | `{ "message": "..." }`. Faqat o'z xabari va faqat `text` turidagi xabar |
| DELETE | `/api/chat/messages/{messageId}` | Faqat o'z xabari |

### 2.5 Real-time va push

**Suhbat ekrani ochiq bo'lsa**, `private-support.{conversationId}` kanaliga ulaning. Avtorizatsiya `POST /api/broadcasting/auth` orqali, bearer token bilan. Batafsil: `docs/api/notifications-frontend.md`, 4.1-bo'lim.

| Event (Echo'da oldiga nuqta qo'ying) | Payload | Nima qilish kerak |
|---|---|---|
| `.support.message.sent` | `{ id, type, message, file_url, audio_url, latitude, longitude, sender_type, sender_id, sender_name, sender_avatar, created_at }` | Xabarni ekranga qo'shing va `/read` ni chaqiring |
| `.support.message.edited` | `{ id, message, edited_at, sender_type, sender_id }` | Xabar matnini yangilang |
| `.support.message.deleted` | `{ id, conversation_id }` | Xabarni ro'yxatdan olib tashlang |
| `.message.read` | `{ conversation_id }` | Suhbatdosh o'qidi: o'z xabarlaringizga "o'qildi" belgisini qo'ying |

```ts
echo.private(`support.${conversationId}`)
  .listen('.support.message.sent', (m) => { appendMessage(m); markRead(conversationId); })
  .listen('.support.message.edited', (m) => updateMessage(m.id, m.message))
  .listen('.message.read', () => markMyMessagesRead());
```

Xabar yuborayotganda so'rovga `X-Socket-ID` headerini qo'shing (`echo.socketId()`). Shunda o'zingiz yuborgan xabar sizga real-time orqali qaytib kelmaydi.

**Ilova yopiq yoki suhbat ochiq bo'lmasa:** admin yozganda driver **push** oladi, driverning tilida:
- `title`: *"Qo‘llab-quvvatlash chati"*. Carrier bilan oddiy suhbatda esa yozgan odamning ismi;
- `body`: xabar matni. Fayl bo'lsa: `📷 Rasm`, `🎤 Ovozli xabar` yoki `📍 Lokatsiya`;
- `data: { "type": "chat", "conversation_id": 12 }`.

Push bosilganda suhbatni oching. Support suhbati uchun buni `POST /api/chat/support` bilan ham qilish mumkin.

**Chat ro'yxati va badge:** `private-driver.{driverId}` kanalidagi `.chat.unread.updated` eventi:

```json
{ "conversation": { "id": 12, "unread_count": 2, "last_message": "Eshitaman", "created_at": "..." }, "total_unread": 2 }
```

### 2.6 UI tavsiyasi

```
Profil / Yordam
┌──────────────────────────────────────┐
│ 💬  Supportga yozish            (2) ›│  ← unread_by_conversation[supportId]
└──────────────────────────────────────┘

Qo‘llab-quvvatlash xizmati
┌──────────────────────────────────────┐
│            Salom, yordam kerak   10:15│  ← driver xabari (o'ngda, #083451)
│ Eshitaman, qanday yordam kerak? 10:17│  ← admin xabari (chapda, kulrang)
│                                      │
│ [📎] [ Xabar yozing...        ] [➤]  │
└──────────────────────────────────────┘
```

- Suhbat bo'sh bo'lsa, yordamchi matn ko'rsating: *"Savolingizni yozing, operatorlarimiz tez orada javob berishadi."*
- Admin hali javob bermagan bo'lsa, ya'ni `conversation.avatar === null` va xabarlar faqat driverniki bo'lsa, xabarlar ostida *"Operator javobini kuting"* deb yozish mumkin.

---

## 3. Admin panel

Barcha so'rovlarda header: `Authorization: Bearer <admin token>`.

### 3.1 Chat ro'yxati

```
GET /api/chat/conversations?per_page=20&type=support
```

```json
{
  "data": [
    {
      "id": 12,
      "type": "support",
      "name": "Rahimov Umudjon",
      "avatar": null,
      "status": "open",
      "last_message": "Salom, yordam kerak",
      "last_message_at": "2026-09-29T10:15:00.000000Z",
      "is_muted": false,
      "muted_until": null,
      "is_pinned": false,
      "pinned_at": null
    }
  ],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 20, "total": 1 }
}
```

- **Ro'yxatda nima bor:** hamma **egasiz** support ticketlar va admin o'zi olgan ticketlar. Boshqa admin olgan ticketlar ko'rinmaydi.
- **Nomi:** support suhbatining `name` maydonida **driverning ismi** turadi. Driver o'zida esa "Qo'llab-quvvatlash xizmati" ko'radi.
- **Filter:** `?type=support` faqat support suhbatlarini qaytaradi. Filtersiz so'rovda adminning boshqa suhbatlari ham keladi (masalan, adminlar guruhi).
- **Tavsiya:** support suhbatlarini "Support" belgisi bilan ko'rsating.
- **Qidiruv:** `GET /api/chat/search?q=Rahimov` support ticketni driver ismi bo'yicha ham topadi.

### 3.2 Egasiz yoki olingan ticketni ajratish
Ro'yxat javobida "egasiz/olingan" maydoni yo'q. Uni suhbat ichidagi xabarlardan aniqlang: xabarlar orasida `sender_type: "admin"` bo'lgan xabar bo'lmasa, ticket hali egasiz.

UI tavsiyasi: ro'yxatda ikki tab qiling.
- **Yangi:** egasiz ticketlar, ya'ni hali hech kim javob bermagan.
- **Mening:** admin o'zi javob bergan ticketlar.

### 3.3 Ticketni ochish va olish

```
GET  /api/chat/conversations/{id}              ← ochish (xabarlar bilan)
POST /api/chat/conversations/{id}/messages     ← javob yozish = ticketni olish
POST /api/chat/conversations/{id}/read         ← o'qildi
```

- **Egasiz ticketni** istalgan admin ocha oladi va o'qiy oladi. Ochishning o'zi ticketni olmaydi.
- **Birinchi javob yozgan admin ticketni oladi.** Shundan keyin boshqa adminlar uchun `GET` va `POST messages` so'rovlari **403** `response.chat.not_a_participant` qaytaradi.
- **Ikki admin bir vaqtda javob yozsa**, ikkalasi ham suhbatga qo'shilishi mumkin. Buning oldini olish uchun admin panelda ticketni kim ochib turganini ko'rsatish mumkin, lekin bu majburiy emas.
- **UI:** 403 kelsa, *"Bu ticketni boshqa operator oldi"* deb ko'rsating va ro'yxatni yangilang.

### 3.4 Real-time

| Kanal | Event | Qachon | Nima qilish kerak |
|---|---|---|---|
| `private-recipient.admin.{adminId}` | `.chat.message.received` | Driver **egasiz** ticketga yozganda **har bir** admin oladi. Admin olgan ticketda faqat o'sha admin oladi | Toast: "Rahimov Umudjon: Salom, yordam kerak", ro'yxatni yangilash |
| `private-admin.{adminId}` | `.chat.unread.updated` | Yangi xabar yoki o'qildi belgisidan keyin | Chat badge'ini `total_unread` bilan yangilash |
| `private-support.{conversationId}` | `.support.message.sent`, `.support.message.edited`, `.message.read` | Suhbat ochiq turganda | Driver ilovasidagi kabi ([2.5](#25-real-time-va-push)) |

`.chat.message.received` payloadi:

```json
{
  "conversation_id": 12,
  "message_id": 301,
  "sender": { "type": "driver", "id": 52, "name": "Rahimov Umudjon" },
  "preview": "Salom, yordam kerak",
  "created_at": "2026-09-29T10:15:00.000000Z"
}
```

- `preview` fayl yuborilganda belgi bo'ladi: `📷 Rasm`, `🎤 Ovozli xabar` yoki `📍 Lokatsiya`.
- Egasiz ticket kanaliga (`support.{id}`) istalgan admin ulana oladi. Ticket olingach, faqat uni olgan admin ulana oladi.
- **O'qilmaganlar soni** (`GET /api/chat/unread-stats` va `.chat.unread.updated`) admin uchun **egasiz ticketlardagi xabarlarni ham** o'z ichiga oladi. Shuning uchun yangi ticket darhol badge'da ko'rinadi.
- `telegram_id`si bor adminlarga yangi support xabari **Telegram'ga** ham yuboriladi.
- Xabar faqat `admin` yoki `superadmin` rolidagi adminlarga boradi.

---

## 4. Xatolar

| Status | `message` | Qachon |
|---|---|---|
| 403 | `{ "key": "response.chat.support_not_for_admins" }` | Admin `POST /api/chat/support` ni chaqirdi |
| 403 | `{ "key": "response.chat.not_a_participant" }` | Suhbatga ruxsat yo'q: ticketni boshqa admin olgan yoki begona suhbat |
| 403 | `{ "key": "response.chat.conversation_closed" }` | Suhbat yopilgan (`status: "closed"`) |
| 422 | validatsiya xatosi | `type` yo'q, fayl formati noto'g'ri yoki fayl 20 MB dan katta |
| 422 | `{ "key": "response.chat.only_text_messages_editable" }` | Rasm, audio yoki lokatsiya xabarini tahrirlashga urinildi |
| 401 | — | Token yo'q yoki eskirgan |

---

## 5. Qabul mezonlari

**Driver ilovasi**
- [ ] "Supportga yozish" tugmasi `POST /api/chat/support` orqali support suhbatini ochadi va u mavjud chat ekranida ko'rsatiladi.
- [ ] Tugma qayta bosilganda o'sha suhbatning o'zi ochiladi.
- [ ] Matn, rasm, audio va lokatsiya xabarlarini yuborish ishlaydi.
- [ ] Admin javob berganda xabar real-time keladi (suhbat ochiq bo'lsa) yoki push keladi (suhbat yopiq bo'lsa).
- [ ] Push bosilganda support suhbati ochiladi.
- [ ] Support tugmasida o'qilmaganlar soni ko'rinadi.

**Admin panel**
- [ ] Chat ro'yxatida support ticketlar driver ismi bilan va "Support" belgisi bilan ko'rinadi.
- [ ] "Yangi" va "Mening" tablari to'g'ri ajratadi.
- [ ] Driver egasiz ticketga yozganda barcha adminlarda toast chiqadi va badge oshadi.
- [ ] Javob yozgan admin ticketni oladi, boshqa adminlarda u ro'yxatdan yo'qoladi.
- [ ] Boshqa admin olgan ticketni ochishga urinilganda "Bu ticketni boshqa operator oldi" xabari chiqadi.
- [ ] Driver ismi bo'yicha qidiruv support ticketni topadi.
