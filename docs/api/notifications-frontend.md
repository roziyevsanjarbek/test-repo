# Notificationlar: frontend uchun to'liq qo'llanma

> **Bu hujjat kim uchun:** frontend dasturchi va uning AI yordamchisi (Claude) uchun. Unda notification tizimini frontendga ko'chirish uchun kerakli hamma narsa bor: backend shartnomasi (REST va real-time), TypeScript tiplari, har bir guard uchun barcha notification turlari, notification bosilganda qaysi sahifa ochilishi, amalga oshirish rejasi va tekshiruv ro'yxati.
>
> Backend: Laravel, `feature/cargo-logistics` branch'i. Hujjat oxirgi marta 2026-09-28 da yangilangan.

---

## 0. Claude uchun ko'rsatma (avval shuni o'qing)

Siz frontend repozitoriyasida ishlayapsiz va shu hujjat asosida notificationlarni amalga oshirasiz. Quyidagi tartibda ishlang:

1. **Avval frontend repoda mavjud narsalarni toping:**
   - API client (axios yoki fetch wrapper, base URL, token qo'shiladigan joy);
   - Laravel Echo yoki Pusher bor-yo'qligi;
   - state boshqaruvi (Redux, Zustand, Pinia, React Query va hokazo);
   - router, toast/notification UI komponenti;
   - mavjud notification kodi. Driver ilovasida `/api/driver/notifications` allaqachon ishlatilayotgan bo'lishi mumkin.

   Yangi kutubxona qo'shishdan oldin mavjudini ishlating.
2. **Qaysi ilovada ishlayotganingizni aniqlang:** Driver (mobil, Expo), Carrier (web) yoki Admin panel (web). Har birining farqi [1-bo'lim](#1-kontekst)da, o'ziga tegishli turlar [7-bo'lim](#7-har-bir-guard-uchun-notification-katalogi)da.
3. **Shartnomani o'zgartirmang.** Endpoint, maydon va event nomlari shu hujjatda qanday yozilgan bo'lsa, backendda ham aynan shunday. Yo'q endpointni o'ylab topmang. Kerakli narsa yo'q bo'lsa, [11-bo'lim](#11-backendda-hali-yoq-narsalar)ga qarang va foydalanuvchiga ayting.
4. **Rejaga amal qiling.** [8-bo'lim](#8-amalga-oshirish-rejasi)dagi bosqichlarni tartib bilan bajaring. Har bir bosqichdan keyin foydalanuvchiga nima qilinganini qisqacha ayting.
5. **Oxirida tekshiring.** [12-bo'lim](#12-qabul-mezonlari)dagi qabul mezonlarini birma-bir o'tkazing.

Eng muhim 6 ta qoida:
- `title` va `message` backenddan **tarjima qilingan holda** keladi. Ularni o'zingiz tarjima qilmang, qayta yozmang, shunchaki ko'rsating.
- Notification bosilganda qaysi yozuv ochilishini **`notifiable_type` + `notifiable_id`** belgilaydi. `type` faqat ikonka va matn uslubi uchun.
- Tanilmagan `type` kelsa, ilova **yiqilmasligi** kerak. Umumiy ikonka bilan ko'rsating.
- Echo'da event nomi **oldiga nuqta** qo'ying: `.recipient.push.notification`.
- Chat xabarlari notification ro'yxatiga **kirmaydi** va uning badge'ini o'zgartirmaydi.
- Badge'ni real-time event yangilaydi. O'qilgan deb belgilagandan keyin esa uni **o'zingiz** `undercount` orqali yangilaysiz.

---

## 1. Kontekst

Platforma logistika bilan shug'ullanadi: bir martalik reyslar (trip job) va ularni tashish, haydovchi servislari, bo'sh mashina e'lonlari va vakansiyalar. Unda 3 xil foydalanuvchi bor, backendda har biri alohida **guard**:

| Guard | Kim | Ilova | Yangi notification qanday keladi | Ro'yxat |
|---|---|---|---|---|
| `driver` | Haydovchi | **Mobil** (Expo) | **Expo push** va real-time badge | `/api/driver/notifications` |
| `carrier` | Tashuvchi kompaniya | **Web** | Real-time: `private-recipient.carrier.{id}` | `/api/carrier/notifications` |
| `admin` | Admin, super admin | **Web** (panel) | Real-time: `private-recipient.admin.{id}` | `/api/admin/notifications` |

- Uchala guard **bir xil endpointlar** va **bir xil JSON** bilan ishlaydi. URL'dagi `{guard}` qismi va token o'zgaradi, xolos.
- Carrier va Admin'ning mobil ilovasi yo'q, shuning uchun ularga push bormaydi. Ular faqat sayt ochiq turganda real-time xabar oladi. Keyinroq kirganda ro'yxatni REST orqali oladi.
- Admin xabarlari `admin` va `superadmin` rolidagi **har bir** adminga alohida boradi. O'qilgan-o'qilmaganlik har bir admin uchun alohida hisoblanadi.
- Tillar:
  - Driver notificationlari driver ilovada tanlagan tilda saqlanadi: `uz`, `uz_cyrillic`, `ru` yoki `en`.
  - Carrier va Admin notificationlari hozircha **doim o'zbekcha**, chunki ularning profilida til maydoni yo'q.
  - Matn notification yaratilgan paytda tayyorlanadi. Foydalanuvchi keyin tilni almashtirsa, eski notificationlar o'z tilida qolaveradi.

### 1.1 Umumiy sxema

```
  Backend hodisasi (masalan, driver reysga ariza berdi)
                │
                ▼
     notifications jadvaliga qator yoziladi
     (recipient, type, notifiable, title, message)
                │
      ┌─────────┴──────────────────────────────┐
      ▼                                        ▼
  Driver bo'lsa                        Carrier / Admin bo'lsa
  ├─ Expo push (title, body, data)     └─ Pusher: private-recipient.{guard}.{id}
  └─ Pusher: private-driver.{id}           ├─ .recipient.push.notification (badge)
       └─ .driver.push.notification        └─ .model.status.updated    (qaysi yozuv)
          (badge)
                │
                ▼
     Frontend ro'yxatni REST'dan oladi: GET /api/{guard}/notifications?filter=...
```

---

## 2. TypeScript tiplari

Bu tiplarni frontenddagi tiplar papkasiga, masalan `types/notifications.ts`ga ko'chiring. Ular backendning haqiqiy javoblariga mos.

```ts
// ─── Guard va filterlar ────────────────────────────────────────────────
export type Guard = 'driver' | 'carrier' | 'admin';

/** `?filter=` qiymati. Bu notificationning `notifiable_type` maydoni bilan bir xil. */
export type NotificationFilter =
  | 'cargo_trip_job'
  | 'service'
  | 'driver'
  | 'trip_declaration'
  | 'transport_offer'
  | 'vacancy';

// ─── Notification turlari (7-bo'limdagi katalog) ───────────────────────
export type TripJobNotificationType =
  | 'cargo_trip_application_received'
  | 'cargo_trip_application_withdrawn'
  | 'cargo_trip_application_accepted'
  | 'cargo_trip_application_rejected'
  | 'cargo_trip_application_lost'
  | 'cargo_trip_job_cancelled'
  | 'cargo_trip_assigned'
  | 'cargo_trip_unassigned'
  | 'cargo_status_updated';

export type AdminNotificationType =
  | 'admin_service_submitted'
  | 'admin_service_paid'
  | 'admin_driver_verification_submitted'
  | 'admin_trip_declaration_submitted'
  | 'admin_trip_declaration_resubmitted';

export type TransportOfferNotificationType =
  | 'transport_offer_request_created'
  | 'transport_offer_request_withdrawn'
  | 'transport_offer_request_accepted'
  | 'transport_offer_request_rejected'
  | 'transport_offer_request_completed'
  | 'review_received';

export type VacancyNotificationType =
  | 'vacancy_application_received'
  | 'vacancy_application_invited'
  | 'vacancy_application_rejected';

export type KnownNotificationType =
  | TripJobNotificationType
  | AdminNotificationType
  | TransportOfferNotificationType
  | VacancyNotificationType
  | 'saved_search_match'
  | 'services'                    // driver servislari, barcha holatlar uchun bitta tur
  | 'driver_profile'              // driver verifikatsiyasi
  | 'trip_declaration_approved'
  | 'trip_declaration_rejected';

/** Backend yangi tur qo'shishi mumkin, shuning uchun string ham qabul qilinadi. */
export type NotificationType = KnownNotificationType | (string & {});

// ─── Notification yozuvi ───────────────────────────────────────────────
export interface AppNotification {
  id: number;
  recipient_type: Guard;
  recipient_id: number;
  /** Eskidan qolgan maydon. Faqat Driver notificationlarida to'ldiriladi, unga tayanmang. */
  driver_id: number | null;
  /** Tarjima qilingan, ko'rsatishga tayyor matn. */
  title: string;
  /** Tarjima qilingan, ko'rsatishga tayyor matn. */
  message: string;
  type: NotificationType;
  /** Notification nima haqida. Bosilganda shu yozuv ochiladi. */
  notifiable_type: NotificationFilter | (string & {});
  notifiable_id: number;
  is_read: boolean;
  read_at: string | null;   // ISO 8601
  created_at: string;       // ISO 8601
  updated_at: string;
}

// ─── REST javoblari ────────────────────────────────────────────────────
/** GET /api/{guard}/notifications: Laravel'ning standart paginatori */
export interface NotificationPage {
  current_page: number;
  data: AppNotification[];
  first_page_url: string;
  from: number | null;
  last_page: number;
  last_page_url: string;
  links: { url: string | null; label: string; active: boolean }[];
  next_page_url: string | null;
  path: string;
  per_page: number;          // doim 20
  prev_page_url: string | null;
  to: number | null;
  total: number;
}

/** GET /api/{guard}/notifications/undercount */
export interface UnreadCountResponse {
  status: true;
  /** `service` nomi eskidan qolgan. Unda notificationning `type`i turadi. */
  data: { service: NotificationType; count: number }[];
  total: number;
}

/** PUT /{id}, POST /mark-all-as-read, POST /mark-as-read/{type} */
export interface MarkedAsReadResponse {
  message: { key: 'response.notification.marked_as_read'; params: [] };
}

// ─── Real-time eventlar ────────────────────────────────────────────────
/** private-recipient.{guard}.{id} → .recipient.push.notification */
export interface RecipientPushEvent {
  data: { service: NotificationType; count: number }[];
  unread_count: number;       // umumiy o'qilmaganlar soni (barcha filterlar bo'yicha)
}

/** private-recipient.{guard}.{id} → .model.status.updated */
export interface ModelStatusUpdatedEvent {
  model_type: NotificationFilter | (string & {});  // notifiable_type bilan bir xil
  model_id: number;                                // notifiable_id bilan bir xil
  status: NotificationType;                        // notificationning type'i
}

/** private-recipient.{guard}.{id} → .chat.message.received (faqat carrier/admin) */
export interface ChatMessageReceivedEvent {
  conversation_id: number;
  message_id: number;
  sender: { type: Guard; id: number; name: string | null };
  preview: string | null;     // matn yoki '📷 Rasm' / '🎤 Ovozli xabar' / '📍 Lokatsiya'
  created_at: string;
}

/** private-driver.{id} → .driver.push.notification (faqat Driver) */
export interface DriverPushEvent {
  data: { service: NotificationType; count: number }[];
  undercount: number;         // DIQQAT: bu yerda `unread_count` emas, `undercount`
}

/** Expo push'ning `data` maydoni (faqat Driver) */
export type DriverPushData =
  | { type: NotificationType; id: number; notifiable_type: NotificationFilter | (string & {}) }
  | { type: 'chat'; conversation_id: number };
```

---

## 3. REST endpointlar

- **Base:** `{API_URL}/api`.
- **Header:** `Authorization: Bearer <token>`, `Accept: application/json`.
- `{guard}` o'rniga `driver`, `carrier` yoki `admin` qo'ying.

| Metod | URL | Parametrlar | Javob | Nima qiladi |
|---|---|---|---|---|
| GET | `/api/{guard}/notifications` | `filter?`, `page?` | `NotificationPage` | Ro'yxat, eng yangisi birinchi, sahifada 20 tadan |
| GET | `/api/{guard}/notifications/undercount` | `filter?` | `UnreadCountResponse` | O'qilmaganlar soni |
| GET | `/api/{guard}/notifications/{id}` | | `AppNotification` | Bitta notification. **Uni o'qilgan deb ham belgilaydi.** |
| PUT | `/api/{guard}/notifications/{id}` | | `MarkedAsReadResponse` | Bittasini o'qilgan deb belgilaydi |
| POST | `/api/{guard}/notifications/mark-all-as-read` | `filter?` (query) | `MarkedAsReadResponse` | Hammasini yoki filterlanganlarini o'qilgan deb belgilaydi |
| POST | `/api/{guard}/notifications/mark-as-read/{type}` | | `MarkedAsReadResponse` | Bitta `type`dagilarning hammasini o'qilgan deb belgilaydi |

**Parametrlar haqida:**
- `filter` query parametr: `?filter=cargo_trip_job` yoki bir nechta bo'lsa `?filter=cargo_trip_job,vacancy`. POST endpointlarda ham u body'da emas, **query**da yuboriladi.
- Filter berilmasa, endpoint barcha notificationlarni hisobga oladi.
- Noma'lum filter qiymati xato emas, bo'sh natija qaytaradi.
- Driver ilovasidagi eski `?notifiable_type=` parametri ham ishlaydi va `?filter=` bilan bir xil.
- `mark-as-read/approve_service` chaqirilsa, `approve_service` va `reject_service` ikkalasi ham tozalanadi. Bu eski Driver badge'lari uchun.

**Xatolar:**

| Status | Qachon | Body |
|---|---|---|
| 401 | Token yo'q yoki boshqa guard'ning tokeni yuborilgan | `{"message":"Unauthenticated."}` |
| 404 | Notification mavjud emas yoki boshqa birovniki | `{"status":false,"message":"Notification not found"}` |

**Namuna javob** (`GET /api/carrier/notifications?filter=cargo_trip_job`):

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 812,
      "recipient_type": "carrier",
      "recipient_id": 14,
      "driver_id": null,
      "title": "Yangi ariza",
      "message": "Alisher Karimov Mebel reysiga ariza berdi.",
      "type": "cargo_trip_application_received",
      "notifiable_type": "cargo_trip_job",
      "notifiable_id": 311,
      "is_read": false,
      "read_at": null,
      "created_at": "2026-09-28T09:14:03.000000Z",
      "updated_at": "2026-09-28T09:14:03.000000Z"
    }
  ],
  "per_page": 20,
  "total": 37,
  "last_page": 2,
  "next_page_url": "https://.../api/carrier/notifications?filter=cargo_trip_job&page=2"
}
```

**Tayyor API funksiyalari** (loyihadagi http client'ga moslang):

```ts
const base = (guard: Guard) => `/api/${guard}/notifications`;
const q = (filter?: NotificationFilter[]) => (filter?.length ? { filter: filter.join(',') } : {});

export const notificationsApi = {
  list: (guard: Guard, page = 1, filter?: NotificationFilter[]) =>
    http.get<NotificationPage>(base(guard), { params: { page, ...q(filter) } }),

  unreadCount: (guard: Guard, filter?: NotificationFilter[]) =>
    http.get<UnreadCountResponse>(`${base(guard)}/undercount`, { params: q(filter) }),

  show: (guard: Guard, id: number) =>                    // o'qilgan deb ham belgilaydi
    http.get<AppNotification>(`${base(guard)}/${id}`),

  markRead: (guard: Guard, id: number) =>
    http.put<MarkedAsReadResponse>(`${base(guard)}/${id}`),

  markAllRead: (guard: Guard, filter?: NotificationFilter[]) =>
    http.post<MarkedAsReadResponse>(`${base(guard)}/mark-all-as-read`, null, { params: q(filter) }),

  markTypeRead: (guard: Guard, type: NotificationType) =>
    http.post<MarkedAsReadResponse>(`${base(guard)}/mark-as-read/${type}`),
};
```

---

## 4. Real-time

### 4.1 Ulanish

Backend **Pusher** orqali broadcast qiladi. `PUSHER_APP_KEY` va `PUSHER_APP_CLUSTER`ni backend jamoasidan oling.

Private kanallarni backend avtorizatsiya qiladi:

```
POST {API_URL}/api/broadcasting/auth
Authorization: Bearer <API uchun ishlatiladigan o'sha token>
```

```ts
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

(window as any).Pusher = Pusher;   // React Native'da: import Pusher from 'pusher-js/react-native'

export function createEcho(token: string) {
  return new Echo({
    broadcaster: 'pusher',
    key: PUSHER_APP_KEY,
    cluster: PUSHER_APP_CLUSTER,
    forceTLS: true,
    authEndpoint: `${API_URL}/api/broadcasting/auth`,
    auth: { headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' } },
  });
}
```

> ⚠️ Barcha eventlar maxsus nom bilan yuboriladi (`broadcastAs`). Echo'da **nom oldiga nuqta qo'ying**: `.listen('.recipient.push.notification', …)`. Nuqta bo'lmasa, Echo nomga `App\Events\` namespace'ini qo'shib yuboradi va listener hech qachon ishlamaydi.

### 4.2 Carrier, Admin: `private-recipient.{guard}.{id}`

Echo'da `echo.private(\`recipient.${guard}.${user.id}\`)`, bu yerda `guard` `carrier` yoki `admin`.

| Event | Payload | Qachon | Nima qilish kerak |
|---|---|---|---|
| `.recipient.push.notification` | `RecipientPushEvent` | Har bir yangi notificationda | Badge'ga `unread_count` qo'ying |
| `.model.status.updated` | `ModelStatusUpdatedEvent` | Har bir yangi notificationda, oldingisi bilan birga | Ro'yxatni yangilang. Agar `model_type` + `model_id` yozuvi ekranda ochiq bo'lsa, uni ham qayta yuklang. Toast ko'rsating |
| `.chat.message.received` | `ChatMessageReceivedEvent` | Yangi chat xabari kelganda ([6-bo'lim](#6-chat)) | Chat toast'ini ko'rsating |

**Muhim:**
- Real-time eventlarda **`title` va `message` yo'q**. Toast'da matn ko'rsatish uchun `GET /notifications?page=1` ni chaqirib, eng yangi qatorni oling.
- `unread_count` **barcha filterlar bo'yicha umumiy** son. Tab badge'lari kerak bo'lsa, `undercount?filter=...` ni chaqiring.
- `model_type` va `model_id` notificationning `notifiable_type` va `notifiable_id` maydonlari bilan bir xil. Masalan, `status` `cargo_status_updated` bo'lsa, ochiq turgan reys tracking sahifasini yangilang.

```ts
export function subscribeRecipient(echo: Echo, guard: Exclude<Guard, 'driver'>, userId: number, h: {
  onBadge: (n: number) => void;
  onChanged: (e: ModelStatusUpdatedEvent) => void;
  onChat: (e: ChatMessageReceivedEvent) => void;
}) {
  const channel = echo.private(`recipient.${guard}.${userId}`);
  channel
    .listen('.recipient.push.notification', (e: RecipientPushEvent) => h.onBadge(e.unread_count))
    .listen('.model.status.updated', (e: ModelStatusUpdatedEvent) => h.onChanged(e))
    .listen('.chat.message.received', (e: ChatMessageReceivedEvent) => h.onChat(e));
  return () => echo.leave(`recipient.${guard}.${userId}`);
}
```

### 4.3 Driver ilovasi

**Expo push.** Ilova Expo push tokenini `POST /api/driver/fcm-token` ga `{ "fcm_token": "ExponentPushToken[...]" }` ko'rinishida yuboradi. Keyin har bir notification push bo'lib keladi:

- `title` va `body` notificationning `title` va `message` maydonlari bilan bir xil;
- `data: DriverPushData`, masalan `{ "type": "cargo_trip_application_accepted", "id": 311, "notifiable_type": "cargo_trip_job" }`.
- `data.id` bu **notifiable'ning id'si**, notificationning o'z id'si emas. Push bosilganda `notifiable_type` + `id` bo'yicha kerakli ekranni oching ([5-bo'lim](#5-notification-bosilganda-qayerga-otish)).
- Chat push'i boshqacha: `{ "type": "chat", "conversation_id": 45 }`.

**Real-time badge.** Kanal `private-driver.{driverId}`, event `.driver.push.notification`, payload `DriverPushEvent`. Umumiy son `undercount` maydonida.

---

## 5. Notification bosilganda qayerga o'tish

Bosilgan notificationning `notifiable_type` va `notifiable_id` maydonlari qaysi yozuv ochilishini aytadi. Jadvalda har bir guard uchun o'sha yozuvni **backenddan olish endpointi** ko'rsatilgan. Frontend'dagi mos ekranni mavjud router'dan toping.

| `notifiable_type` | Driver | Carrier | Admin |
|---|---|---|---|
| `cargo_trip_job` | `GET /api/driver/marketplace/trip-jobs/{id}` (faqat e'lon ochiq turganda). `cargo_trip_assigned` va qabul qilingan ariza uchun reys: `GET /api/driver/marketplace/assignments` | `GET /api/carrier/trip-jobs/{id}` (arizalar: `/applications`). `cargo_status_updated` uchun reys: `GET /api/carrier/assignments` → `/{assignmentId}/tracking` | — |
| `service` | `GET /api/driver/services/{id}` | — | `GET /api/admin/services/{id}` |
| `driver` | Profil: `GET /api/driver/profile`, `GET /api/driver/my-documents` | — | `GET /api/admin/driver-verify/{id}` (driver va uning hujjatlari) |
| `trip_declaration` | `GET /api/driver/trip-declarations/{id}` | — | `GET /api/admin/trip-declarations/{id}` |
| `transport_offer` | E'lon egasi: `GET /api/transport-offers/{id}`. So'rov yuborgan: `GET /api/transport-offers/browse/{id}` | Driver bilan bir xil | — |
| `vacancy` | `GET /api/driver/vacancies/{id}` | `GET /api/carrier/vacancies/{id}`, arizalar: `GET /api/carrier/applications` | — |

Servis faqat ID bo'yicha ochiladi: `GET /api/driver/services/{id}` va `GET /api/admin/services/{id}`. Servis turini bilish shart emas. Javob `services/{type}/{id}` bilan bir xil `ServiceResource`, servis turi uning ichidagi `type` maydonida keladi. Driver faqat o'z servisini ocha oladi, boshqaniki 404 qaytaradi.

Admin verifikatsiya uchun `GET /api/admin/driver-verify/{id}` ni ishlating, bu yerda `id` notificationning `notifiable_id`si (driverning id'si). Javob `GET /api/admin/driver-verify` ro'yxatidagi bitta qator bilan bir xil shaklda: driver maydonlari va `documents` massivi. Ruxsat ham ro'yxatnikidek: `driver-verify.view`, ruxsat bo'lmasa 403 qaytadi. Tasdiqlash va rad etish mavjud endpointlar orqali qilinadi: `POST /api/admin/drivers/{id}/approve-documents`, `/incomplete`, `/cancelled-documents`.

Tanilmagan `notifiable_type` kelsa, sahifa ochmang, faqat notificationni o'qilgan deb belgilang.

```ts
export function resolveTarget(guard: Guard, n: Pick<AppNotification, 'notifiable_type' | 'notifiable_id' | 'type'>) {
  const id = n.notifiable_id;
  switch (n.notifiable_type) {
    case 'cargo_trip_job':   return { screen: 'TripJobDetail', id };      // guard'ga mos ekran
    case 'trip_declaration': return { screen: 'TripDeclarationDetail', id };
    case 'transport_offer':  return { screen: 'TransportOfferDetail', id };
    case 'vacancy':          return { screen: 'VacancyDetail', id };
    case 'service':          return { screen: 'ServiceDetail', id };      // GET /api/{driver|admin}/services/{id}
    case 'driver':           return guard === 'admin' ? { screen: 'DriverVerification', id } : { screen: 'Profile' };
    default:                 return null;                                 // hech narsa ochilmaydi
  }
}
```

---

## 6. Chat

Chat xabarlari notification sifatida **saqlanmaydi**. Ular `/notifications` ro'yxatiga kirmaydi va uning badge'iga qo'shilmaydi. Chat o'qilmaganlar sonini o'zi alohida hisoblaydi.

- **Carrier, Admin** o'z kanalida `.chat.message.received` oladi (`ChatMessageReceivedEvent`):
  ```json
  {
    "conversation_id": 45,
    "message_id": 9012,
    "sender": { "type": "carrier", "id": 7, "name": "Aziz Logistics" },
    "preview": "Salom, yuk tayyor",
    "created_at": "2026-09-28T09:20:11.000000Z"
  }
  ```
  - Undan *"Aziz Logistics: Salom, yuk tayyor"* kabi toast uchun foydalaning. Toast bosilganda suhbatni oching: `GET /api/chat/conversations/{conversation_id}`.
  - Foydalanuvchi mute qilgan suhbat bo'yicha va uning o'z xabarlari bo'yicha event **kelmaydi**.
  - Foydalanuvchi o'sha suhbatning ichida turgan bo'lsa, toast ko'rsatmang.
- **Driver** buning o'rniga push oladi: `data: { type: 'chat', conversation_id }`.
- Chat'ning o'qilmaganlar hisoblagichi avvalgidek chat'ning o'z kanallarida `chat.unread.updated` bo'lib kelaveradi. Bu qismda hech narsa o'zgarmadi.

---

## 7. Har bir guard uchun notification katalogi

Ustunlar:
- **Sarlavha:** `title`ning o'zbekcha ko'rinishi, UI namunasi uchun. Haqiqiy matn doim backenddan keladi.
- **Filter:** notificationning `notifiable_type`i.
- **Ikonka / rang:** tavsiya.
- **Harakat:** notification bosilganda nima qilish kerak.

### 7.1 Driver

| `type` | Filter | Sarlavha | Qachon | Ikonka / rang | Harakat |
|---|---|---|---|---|---|
| `cargo_trip_assigned` | cargo_trip_job | Yangi reys | Carrier driverni reysga tayinladi (driver almashtirildi) | 🚚 yashil | Reys (assignments) |
| `cargo_trip_unassigned` | cargo_trip_job | Reysdan olindingiz | Carrier reysga boshqa driverni qo'ydi | ➖ kulrang | Reys (assignments) |
| `saved_search_match` | transport_offer | Yangi mos e'lon | Saqlangan qidiruvga mos yangi e'lon chiqdi | 🔔 | E'lon |
| `cargo_trip_application_accepted` | cargo_trip_job | Ariza qabul qilindi | Carrier driverning arizasini qabul qildi | ✅ | Trip job |
| `cargo_trip_application_rejected` | cargo_trip_job | Ariza rad etildi | Carrier arizani rad etdi | ❌ | Trip job |
| `cargo_trip_application_lost` | cargo_trip_job | Boshqa haydovchi tanlandi | Carrier boshqa driverni tanladi | ➖ | Trip job |
| `cargo_trip_job_cancelled` | cargo_trip_job | Reys e'loni bekor qilindi | Carrier job'ni bekor qildi | ❌ | Trip job |
| `services` | service | So'rov tasdiqlandi / To'lov tasdiqlandi / So'rov rad etildi / So'rov bekor qilindi | Servis arizasining har bir holati. Xabarda servis nomi, rad etilganda sabab ham bor | 🧾 | Servis arizasi |
| `driver_profile` | driver | Haydovchi profili tasdiqlandi / rad etildi, Texnik pasport tasdiqlandi / rad etildi | Verifikatsiya natijasi | 🪪 | Profil / hujjatlar |
| `trip_declaration_approved` | trip_declaration | Reys tasdiqlandi | Deklaratsiya tasdiqlandi. Xabarda sovg'ali o'yin chiptasining kodi bor | 🎟️ yashil | Deklaratsiya |
| `trip_declaration_rejected` | trip_declaration | Reys rad etildi | Deklaratsiya rad etildi. Xabarda sabab bor | ❌ | Deklaratsiya (qayta yuborish) |
| `transport_offer_request_created` | transport_offer | Yangi so'rov | Driverning e'loniga so'rov keldi | 📩 | E'lon |
| `transport_offer_request_withdrawn` | transport_offer | So'rov qaytarib olindi | E'longa kelgan so'rov qaytarib olindi | ➖ | E'lon |
| `transport_offer_request_accepted` | transport_offer | So'rov qabul qilindi | Driverning so'rovi qabul qilindi | ✅ | E'lon |
| `transport_offer_request_rejected` | transport_offer | So'rov rad etildi | Driverning so'rovi rad etildi | ❌ | E'lon |
| `transport_offer_request_completed` | transport_offer | Bitim yakunlandi | Bitim tugadi | 🤝 | E'lon → baho qo'yish |
| `review_received` | transport_offer | Yangi baho | Bitim bo'yicha baho qoldirildi | ⭐ | E'lon |
| `vacancy_application_invited` | vacancy | Suhbatga taklif | Carrier driverni suhbatga chaqirdi | 📅 yashil | Vakansiya |
| `vacancy_application_rejected` | vacancy | Ariza rad etildi | Carrier arizani rad etdi | ❌ | Vakansiya |

### 7.2 Carrier

| `type` | Filter | Sarlavha | Qachon | Ikonka / rang | Harakat |
|---|---|---|---|---|---|
| `saved_search_match` | transport_offer | Yangi mos e'lon | Saqlangan qidiruvga mos e'lon chiqdi | 🔔 | E'lon |
| `cargo_trip_application_received` | cargo_trip_job | Yangi ariza | Driver job'ga ariza berdi (xabarda ismi bor) | 📩 | Trip job → arizalar |
| `cargo_trip_application_withdrawn` | cargo_trip_job | Ariza qaytarib olindi | Driver arizasini qaytarib oldi | ➖ | Trip job → arizalar |
| `cargo_status_updated` | cargo_trip_job | Reys holati | Driver reysning navbatdagi qadamini belgiladi ([7.4](#74-reys-qadamlari)) | 📍 ko'k | Reys tracking |
| `transport_offer_request_*` | transport_offer | (Driver jadvalidagi kabi) | Carrier'ning e'loni yoki so'rovi bo'yicha | | E'lon |
| `review_received` | transport_offer | Yangi baho | | ⭐ | E'lon |
| `vacancy_application_received` | vacancy | Yangi ariza | Driver vakansiyaga ariza berdi | 📩 | Vakansiya arizalari |

### 7.3 Admin

| `type` | Filter | Sarlavha | Qachon | Ikonka / rang | Harakat |
|---|---|---|---|---|---|
| `admin_service_submitted` | service | Yangi servis arizasi | Driver servis arizasi yubordi | 🧾 ko'k | Servis arizasi (ko'rib chiqish) |
| `admin_service_paid` | service | Servis to'landi | Driver to'lov qildi (Click yoki hamyon) | 💳 yashil | Servis arizasi (approve) |
| `admin_driver_verification_submitted` | driver | Verifikatsiya so'rovi | Driver barcha majburiy hujjatlarini yukladi | 🪪 sariq | Driver hujjatlari (tasdiqlash / rad etish) |
| `admin_trip_declaration_submitted` | trip_declaration | Yangi deklaratsiya | Driver deklaratsiya yubordi | 📄 ko'k | Deklaratsiya |
| `admin_trip_declaration_resubmitted` | trip_declaration | Deklaratsiya qayta yuborildi | Rad etilgan deklaratsiya tuzatilib qayta yuborildi | 📄 sariq | Deklaratsiya |

### 7.4 Reys qadamlari

`cargo_status_updated` har bir qadamda keladi va qadamning nomi `message` ichida bo'ladi, masalan *"Mebel yuki: Yo'lga chiqdi."* Qadamlar tartibi:

```
assigned → going_to_pickup → arrived_at_pickup → documents_collected → loaded → departed
  → [border_waiting → border_control → border_crossed]*   (xalqaro reysda, bir necha marta bo'lishi mumkin)
  → arrived_at_destination → unloading → delivered → completed
```

Progress bar yoki timeline'ni notification matnidan chiqarib olmang. Uni tracking endpointidan oling: Carrier uchun `GET /api/carrier/assignments/{assignmentId}/tracking`, Driver uchun `GET /api/driver/marketplace/assignments/{assignmentId}/tracking`. Notification faqat ekranni **yangilash** uchun signal.

---

## 8. Amalga oshirish rejasi

### 8.1 Web: Carrier, Admin

Ikkala panel bir xil kodni ishlata oladi, faqat `guard` farq qiladi.

1. **Tiplar va API:** 2-bo'limdagi tiplarni va 3-bo'limdagi `notificationsApi`ni qo'shing.
2. **Store** (Zustand, Redux, Pinia yoki React Query, loyihada qaysi bo'lsa):
   - `unreadTotal: number`, `unreadByType: Record<type, number>`;
   - `pages` (infinite list), `activeFilter`;
   - amallar: `loadFirstPage`, `loadNextPage`, `refreshUnread`, `markRead(id)`, `markAllRead(filter?)`.
3. **Real-time servisi:**
   - login'dan keyin `createEcho(token)` + `subscribeRecipient(guard, user.id, …)`;
   - logout'da `echo.leave(...)` va `echo.disconnect()`;
   - token yangilansa, Echo'ni qayta yarating.
4. **Qo'ng'iroqcha (bell) komponenti:**
   - ilova ochilganda `undercount` chaqiriladi, keyin badge real-time `unread_count` bilan yangilanadi;
   - bosilganda eng yangi 5–10 ta notificationdan iborat dropdown ochiladi, pastida "Hammasini ko'rish" havolasi.
5. **Notificationlar sahifasi:**
   - har bir tab bitta `filter`: Hammasi / Trip job / Vakansiya / … (guard'ga tegishlilari, 7-bo'lim);
   - har bir tab badge'i `undercount?filter=`dan olinadi;
   - infinite scroll, `page` orqali;
   - "Hammasini o'qilgan qilish" tugmasi joriy tab filteri bilan ishlaydi.
6. **Qator (item):**
   - `type` bo'yicha ikonka va rang (7-bo'lim), `title` qalin, `message`, nisbiy vaqt (`created_at`);
   - o'qilmagan qatorlar ajralib turadi.
7. **Bosilganda:**
   - optimistik tarzda `is_read = true` qo'ying va `markRead(id)`ni chaqiring;
   - `resolveTarget()` orqali kerakli sahifaga o'ting;
   - keyin `refreshUnread()`.
8. **Toast:**
   - `.model.status.updated` kelganda 1-sahifani qayta yuklang va eng yangi qatorning `title`/`message`ini toast'da ko'rsating;
   - ekranda ochiq turgan yozuv `model_type`/`model_id` ga mos kelsa, uni qayta yuklang.
9. **Chat toast'i:** `.chat.message.received` uchun alohida toast. Foydalanuvchi o'sha suhbatda bo'lsa, ko'rsatilmaydi.

### 8.2 Mobil: Driver

1. **Ro'yxat:** `/api/driver/notifications` ishlatilayotgan bo'lsa, `?filter=` qo'llab-quvvatlashini qo'shing. `?notifiable_type=` ham ishlayveradi.
2. **Push:**
   - `expo-notifications` bilan ruxsat so'rang, Expo push tokenini oling va `POST /api/driver/fcm-token` ga `{ fcm_token }` ko'rinishida yuboring (har login'da va token o'zgarganda);
   - push bosilganda `data` (`DriverPushData`) bo'yicha `resolveTarget` qiling;
   - `type === 'chat'` bo'lsa, suhbatni oching.
3. **Ilova ochiq turganda:** foreground push'ni in-app toast qilib ko'rsating.
4. **Badge:** `private-driver.{id}` → `.driver.push.notification` → `undercount`.
5. **Yangi turlar:**
   - `cargo_trip_assigned`, `cargo_trip_unassigned`;
   - `cargo_trip_application_accepted`, `_rejected`, `_lost`, `cargo_trip_job_cancelled`;
   - `vacancy_application_invited`, `vacancy_application_rejected`;
   - `transport_offer_request_withdrawn`.

---

## 9. Chekka holatlar

| Holat | To'g'ri xatti-harakat |
|---|---|
| Pusher uzilib, keyin qayta ulandi | Qayta ulanganda (`pusher.connection.bind('connected', …)`) `undercount` va 1-sahifani qayta yuklang, chunki uzilish vaqtidagi eventlar yo'qolgan |
| Brauzer tabi uzoq yopiq turgan | Tab qayta faollashganda (`visibilitychange`) `undercount` ni yangilang |
| Bir xil notification ikki marta keldi (real-time + refetch) | Ro'yxatni `id` bo'yicha dublikatlardan tozalang |
| `recipient.push.notification` va `model.status.updated` deyarli bir paytda keldi | Refetch'ni debounce qiling (~300 ms) |
| Tanilmagan `type` | Umumiy ikonka, `title`/`message`ni o'zgartirmasdan ko'rsating, ilova yiqilmasin |
| Tanilmagan `notifiable_type` | Bosilganda faqat o'qilgan deb belgilang, sahifa ochmang |
| Ochilgan yozuv o'chirilgan yoki ruxsat yo'q (404/403) | "Yozuv topilmadi" deb ko'rsating, notification ro'yxatda qolaversin |
| Admin panelda bir nechta admin | Har bir admin o'z nusxasini oladi, bir admin o'qigani boshqalarga ta'sir qilmaydi |
| Logout / boshqa akkauntga kirish | Kanaldan chiqing, store'ni tozalang, keyin yangi foydalanuvchi bilan qayta ulaning |
| 401 kelishi | Token eskirgan: loyihadagi odatiy re-login oqimi |
| Bitta reys bo'yicha ketma-ket ko'p `cargo_status_updated` keladi | Ro'yxatda hammasini ko'rsating. Toast'larni xohlasangiz bitta reys bo'yicha birlashtiring |

---

## 10. Qilmang

- ❌ `title`/`message`ni frontendda tarjima qilmang yoki `type` asosida o'zingiz matn yasamang.
- ❌ Badge'ni ro'yxatdagi `is_read === false` qatorlarni sanab hisoblamang: ro'yxat sahifalangan, 20 tadan. `undercount`dan foydalaning.
- ❌ Chat xabarlarini notification ro'yxatiga qo'shmang.
- ❌ `driver_id` maydoniga tayanmang, `recipient_type`/`recipient_id` ishlating.
- ❌ Echo'da event nomini nuqtasiz yozmang.
- ❌ `data.id` (Driver push) ni notificationning id'si deb o'ylamang. U notifiable'ning id'si.
- ❌ Progress bar yoki timeline'ni `cargo_status_updated` matnidan chiqarib olmang, tracking endpointidan oling.
- ❌ O'qilgan deb belgilagandan keyin real-time badge event kutmang. Backend uni yubormaydi, `undercount`ni o'zingiz chaqiring.

---

## 11. Backendda hali yo'q narsalar

Bular hozircha cheklov. Frontendda vaqtinchalik yechim bilan ishlang va backend jamoasiga ayting.

| Nima yo'q | Ta'siri | Vaqtinchalik yechim |
|---|---|---|
| Carrier va Admin'da til sozlamasi yo'q | Ularning notificationlari doim o'zbekcha | — |
| O'qilgan deb belgilanganda real-time event yuborilmaydi | Boshqa tab yoki qurilmadagi badge darhol yangilanmaydi | `undercount`ni qayta chaqiring, masalan tab qayta faollashganda |
| Real-time eventlarda `title`/`message` yo'q | Toast uchun qo'shimcha so'rov kerak | 1-sahifani qayta yuklang (8.1, 8-qadam) |

---

## 12. Qabul mezonlari

Har bir ilova uchun quyidagilarni tekshiring:

**Carrier / Admin (web)**
- [ ] Login'dan keyin bell badge `undercount.total` ni ko'rsatadi.
- [ ] Boshqa foydalanuvchi hodisa qilganda (masalan, driver reysga ariza berganda Carrier ekranida) badge **sahifa yangilanmasdan** oshadi va toast chiqadi.
- [ ] Notificationlar sahifasidagi har bir tab faqat o'z `filter`idagi qatorlarni ko'rsatadi, tab badge'lari to'g'ri.
- [ ] Qator bosilganda to'g'ri sahifa ochiladi (5-bo'lim), qator o'qilgan bo'ladi, badge kamayadi.
- [ ] "Hammasini o'qilgan qilish" faqat joriy tabdagilarni o'qilgan qiladi.
- [ ] Ochiq turgan reys sahifasi `cargo_status_updated` kelganda o'zi yangilanadi.
- [ ] Chat xabari kelganda chat toast'i chiqadi, notification badge'i esa o'zgarmaydi.
- [ ] Internet uzilib qayta ulanganda badge va ro'yxat to'g'ri holatga keladi.
- [ ] Logout'dan keyin eski foydalanuvchining eventlari kelmaydi.
- [ ] Tanilmagan `type` ilovani yiqitmaydi.

**Driver (mobil)**
- [ ] Ilova yopiq turganda push keladi, bosilganda to'g'ri ekran ochiladi.
- [ ] Ilova ochiq turganda push in-app toast bo'lib chiqadi.
- [ ] Badge real-time yangilanadi (`undercount` maydoni bo'yicha).
- [ ] Yangi turlar (8.2, 5-qadam) to'g'ri ikonka va ekran bilan ishlaydi.
- [ ] Chat push'i suhbatni ochadi.

---

## 13. Tezkor ma'lumotnoma

```
REST     GET  /api/{guard}/notifications?filter=cargo_trip_job,vacancy&page=1
         GET  /api/{guard}/notifications/undercount?filter=cargo_trip_job
         GET  /api/{guard}/notifications/{id}               (o'qilgan qiladi)
         PUT  /api/{guard}/notifications/{id}
         POST /api/{guard}/notifications/mark-all-as-read?filter=cargo_trip_job
         POST /api/{guard}/notifications/mark-as-read/{type}

Auth     POST /api/broadcasting/auth   (Bearer token)

Kanallar private-recipient.{carrier|admin}.{id}
           .recipient.push.notification  { data, unread_count }
           .model.status.updated         { model_type, model_id, status }
           .chat.message.received        { conversation_id, message_id, sender, preview, created_at }
         private-driver.{id}
           .driver.push.notification     { data, undercount }

Push     (Driver) data: { type, id, notifiable_type } | { type: 'chat', conversation_id }

Filter   cargo_trip_job | service | driver | trip_declaration | transport_offer | vacancy
```
