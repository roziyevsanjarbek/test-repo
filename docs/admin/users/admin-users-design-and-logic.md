# Admin Panel: Users Module — Design & Logic Specification

> **Who this is for.** A frontend team (and its AI assistant, e.g. Claude) building the **IziDriver admin panel** in their own codebase. Hand this whole file to the assistant and ask it to implement the module. It describes *what* to build down to the small details — layout, states, copy, behaviour, API contracts — and *why*, so the result matches the reference implementation in behaviour and quality while using **your own design system, colors and component library**.
>
> **Companion spec.** This module lives inside the same admin panel as the Services module. The design system (colors, type, spacing, tables, empty/loading/error states), the app shell (sidebar, top bar), the document viewer and the real-time notification store are already specified in **`docs/admin/services/admin-services-design-and-logic.md`** (§3, §4, §10, §12). This file references those sections instead of repeating them — build or reuse them first.
>
> **Reference implementation.** `frontend/` folder of the `izidriver-api` repo, branch `frontend` (Vue 3 + TypeScript + Element Plus + Pinia + vue-i18n + `@googlemaps/js-api-loader` + `@googlemaps/markerclusterer`). Key files: `src/views/admin/UsersView.vue`, `src/views/admin/DriversMapView.vue`, `src/components/users/*`, `src/api/users.ts`, `src/types/users.ts`, `src/i18n/locales/users.*.ts`. You do **not** need the same stack; every rule below is framework-agnostic.
>
> **Backend contracts** were checked against the code on branch `feature/cargo-logistics` (2026-10-06).

---

## Table of contents

1. [How to use this document](#1-how-to-use-this-document)
2. [Module scope & sitemap](#2-module-scope--sitemap)
3. [Design additions](#3-design-additions)
4. [Domain model you must understand](#4-domain-model-you-must-understand)
5. [The users page (one component, two modes)](#5-the-users-page-one-component-two-modes)
6. [Page: Verification](#6-page-verification)
7. [Pages: Drivers, Carriers lists](#7-pages-drivers-carriers-lists)
8. [Shared drawer frame](#8-shared-drawer-frame)
9. [Component: Driver drawer](#9-component-driver-drawer)
10. [Component: Carrier drawer](#10-component-carrier-drawer)
11. [Component: Reject-reason dialog](#11-component-reject-reason-dialog)
12. [Page: Driver map (Google Maps)](#12-page-driver-map-google-maps)
13. [Notifications, live refresh, permission refresh](#13-notifications-live-refresh-permission-refresh)
14. [API reference](#14-api-reference)
15. [TypeScript types](#15-typescript-types)
16. [Copy & i18n](#16-copy--i18n)
17. [Permissions](#17-permissions)
18. [Backend quirks you must handle](#18-backend-quirks-you-must-handle)
19. [Acceptance checklist](#19-acceptance-checklist)

---

## 1. How to use this document

**Instructions for the AI assistant implementing this:**

1. **Keep the behaviour, adapt the look.** Layout, hierarchy, states, interactions, copy and API usage must match this spec. Colors, fonts, radii and components come from the host project's design system (map the semantic tokens in §3 and in the Services spec §3).
2. **Never invent API fields.** Everything the backend returns is listed in §14–§15. If a field is not listed, it does not exist.
3. **Never offer an action the backend will refuse.** §9.4 and §10 give the exact enable rules; they mirror the backend.
4. **Build one users page, not three.** Verification and the two lists are the same component in two modes (§5). Likewise one drawer frame for two drawers (§8).
5. **All UI copy is translated** (uz, uz_cyrillic, ru, en). Uzbek (Latin) is the default. §16 gives the strings.
6. **Ask before deviating** from a rule marked **must**.

---

## 2. Module scope & sitemap

Sidebar group **"Foydalanuvchilar"** (Users), in this order:

| Menu item | Route | Page | Visible with permission (any of) |
|---|---|---|---|
| Haydovchilar | `/admin/drivers` | Users page, `list` mode, kind `drivers` | `driver.view`, `driver-verify.view` |
| Haydovchilar xaritasi | `/admin/drivers-map` | Driver map | `driver.view` |
| Verifikatsiya | `/admin/verification` | Users page, `verify` mode (2 tabs) | `driver-verify.view`, `carrier.view` |
| Tashuvchilar | `/admin/carriers` | Users page, `list` mode, kind `carriers` | `carrier.view` |

- A menu item whose permission the admin lacks is **hidden**, and its route redirects to the dashboard.
- The page title in the top bar is the menu label.
- Drawers open on top of the page they were opened from; their state lives in the URL (`?open=<id>`), so a reload or a shared link reopens the same drawer.

---

## 3. Design additions

Everything not listed here comes from the Services spec §3 (tokens, typography, tables, empty/loading/error, motion, theme) and §4 (shell).

### 3.1 Status colors (semantic → reference value)

One color per status, used for the status tag, the status card accent and its dot.

| Token | Used for | Reference |
|---|---|---|
| `--status-review` | driver `inprogress`, carrier `pending` (needs a decision) | `#d97706` amber |
| `--status-missing` | driver `pending` (documents missing) | `#3a6ff8` blue |
| `--status-incomplete` | driver `incomplete` | `#7c3aed` violet |
| `--status-ok` | driver `completed`, carrier `approved` | `#059669` green |
| `--status-bad` | driver/carrier `rejected` | `#dc2626` red |
| `--online` | online dot, online avatar, online map pin | `#10b981` |
| `--offline-pin` | offline avatar / map pin | `#94a3b8` slate |
| `--selected-pin` | selected map pin | `#3a6ff8` |

**Status tag:** pill, `3px 10px` (small: `2px 8px`, 12px text), 12.5px/600 text in the status color, background = status color at 12% opacity, a 6px dot in `currentColor` before the label. Never wraps.

### 3.2 Avatars

- Table avatar 36px, drawer avatar 52px, list/map avatar 34px; radius 10px (drawer 14px).
- Content: the logo/avatar image (`object-fit: cover`, white background) when the record has one, otherwise the first letter of the name, uppercase, white on the brand gradient (`#5b8cff → #2557e6`, 160°).
- Driver who `is_online`: a 10px `--online` dot with a 2px surface-colored ring at the avatar's bottom-right (tables), or a green gradient avatar (`#34d399 → #059669`, map list).

---

## 4. Domain model you must understand

### 4.1 Driver verification status (`is_verified`)

| Value | Label (uz) | Meaning | Who sets it |
|---|---|---|---|
| `pending` | Hujjatlar to'liq emas | Some required documents are missing | default; backend after a partial upload |
| `inprogress` | Tekshiruvda | All 3 required documents uploaded, **waiting for an admin** | backend, when the last required document arrives |
| `incomplete` | To'liq ro'yxatdan o'tmagan | Admin marked the profile as not fully registered; the driver only re-sends the tech passport | admin ("mark incomplete") |
| `rejected` | Rad etilgan | Admin rejected the pending documents (with a reason) | admin ("reject") |
| `completed` | Tasdiqlangan | Verified. Only now can the driver apply for services | admin ("approve") |

Transitions: `pending → inprogress` (driver uploads all) → `completed` (approve) or `rejected` (reject) → `inprogress` again when the driver re-uploads the rejected types. `incomplete` → `completed` on approve; reject keeps `incomplete`. Order the status cards: **inprogress, pending, incomplete, rejected, completed**.

### 4.2 Driver documents

- Types: `passport`, `driving_license`, `tex_passport` (all three **required**), `company_license` (optional).
- A driver may have several files of one type (e.g. two passport pages).
- File status: `pending` (amber "Kutilmoqda"), `approved` (green "Tasdiqlangan"), `rejected` (red "Rad etilgan", with `comment` = the reason).
- **Missing** types = required types with no file whose status is `pending` or `approved`.
- Files are private: they are fetched with the admin token as a Blob (§9.3), never by a public URL.

### 4.3 Carrier status (`status`)

`pending` (Kutilmoqda, needs a decision) → `approved` (Tasdiqlangan) or `rejected` (Rad etilgan, with `rejection_reason`). The backend allows any transition: a rejected account can be approved later, an approved one can be rejected ("revoke"). Card order: **pending, approved, rejected**.

### 4.4 Driver location

Each app ping stores a row; the backend returns each driver's newest one. `tracked_at` = time of that fix. `is_online` is a flag the driver app sets (the driver is in "working" mode); a driver can be online with an old fix. There is **no** real-time location event — the map polls (§12.6).

---

## 5. The users page (one component, two modes)

Props: `mode: 'verify' | 'list'`, `kind?: 'drivers' | 'carriers'` (list mode only).

### 5.1 Layout (top → bottom, max width 1400px, centered)

1. **Kind tabs** — verify mode only (§6.1).
2. **Status cards row** — one card per status of the current kind + an **"Hammasi"** (All) card last. Grid: `repeat(n, minmax(140px, 1fr))`, gap 10px; ≤1280px → 3 columns; ≤720px → 2 columns.
3. **Card** (surface, border, large radius, small shadow) containing:
   - **Toolbar:** search input (340px; full width ≤720px) with a search icon and clear button; spacer; round **refresh** icon button (tooltip "Yangilash", spins while loading).
   - Error alert (if the list request failed): translated message, not closable.
   - **Table** (§5.4).
   - **Footer** (only when total > 0): "Jami: {n}" left; pagination right (prev / pages / next, hidden when there is a single page).
4. The kind's drawer (§9–§10), bound to `?open`.

### 5.2 Status cards (they are the status filter)

- Each card: label row (7px colored dot + status label, 12.5px/500 muted, may wrap to two lines — "To'liq ro'yxatdan o'tmagan" is long), the count (22px/800 display font), and in verify mode on the default card a hint line **"Qaror kutmoqda"** (11.5px/600 in the status color).
- Selected card: border in its status color + 3px ring of that color at 18%. "Hammasi" uses the brand color.
- Click = filter by that status (resets to page 1). Counts come from the statistics endpoint and **ignore** the status filter but **respect** the search.

### 5.3 Search

Debounced **350ms** while typing (no button). Placeholders per kind: drivers "FIO, telefon, mashina raqami yoki ID"; carriers "Kompaniya, STIR, email yoki shahar". A new search resets to page 1 and reloads the counts.

### 5.4 Table

Rows are clickable (pointer cursor, hover tint), click opens the drawer (`?open=<id>`, pushed to history). Header: 12px/700 uppercase muted. Last column: a chevron-right icon (48px). Columns:

**Drivers**
| Column | Content |
|---|---|
| Haydovchi | avatar (+ online dot) · **fio** or "Nomsiz" / "ID {id}" |
| Telefon | `phone_number` (500) / `number` = plate (muted) |
| Hujjatlar | `documents_count` (600) + amber pill "{n} ta kutmoqda" when `pending_documents_count` > 0 |
| Holat | driver status tag (min width ~220px so the longest label fits) |
| Yangilangan | `updated_at`, date + time, muted |

**Carriers**
| Column | Content |
|---|---|
| Tashuvchi | logo or letter · **company_name** / "ID {id}" |
| STIR | `tin` (tabular numbers) or "—" |
| Email | `email` / "@{username}" muted |
| Holat | account status tag |
| Ro'yxatdan o'tgan | `created_at` |

**Empty state** (inside the table): bold "Hech narsa topilmadi" + one line:
- searching → "Qidiruvni o'zgartirib ko'ring."
- verify mode on the default status → "Navbat bo'sh, qaror kutayotgan hech kim yo'q."
- otherwise → "Bu holatda hech kim yo'q."

### 5.5 URL state

| Param | Meaning |
|---|---|
| `tab` | verify mode: `drivers` / `carriers` |
| `status` | a status value, or `all`; absent = the mode's default (§6.2, §7) |
| `search` | search text |
| `page` | page number (absent = 1) |
| `open` | id of the record whose drawer is open |

Filters use `replace` (no history entries); opening a drawer uses `push` (Back closes it). Selecting the default status removes `status` from the URL.

### 5.6 Data

- List: `per_page=20`, `page`, `status`, `search` (+ `has_documents=1` for drivers in verify mode). Reload on any change of tab / status / page / search.
- Statistics: reload on mount, tab change, search change and after every drawer action.
- A drawer action emits "changed" → reload list and counts.

---

## 6. Page: Verification

### 6.1 Kind tabs

Segmented control (fit-content width, scrolls horizontally if needed): **Haydovchilar · Tashuvchilar**. A tab is shown only if the admin has its permission: drivers `driver-verify.view`, carriers `carrier.view`. Unknown/forbidden `?tab` → first allowed tab. Switching tabs clears status, search, page and the open drawer. If no tab is allowed: a warning result "Bu bo'limni ko'rish uchun ruxsatingiz yo'q".

### 6.2 Defaults — open on what needs a decision

- Drivers: status **`inprogress`**, and only drivers who uploaded at least one verification document (`has_documents=1`, applied to list **and** counts).
- Carriers: status **`pending`**.
- The default card shows the hint "Qaror kutmoqda".

### 6.3 Live refresh

When a real-time event with `model_type === 'driver'` arrives (a driver finished uploading — Services spec §12), refresh the drivers tab (list + counts), debounced 400ms. The open driver drawer reloads itself (§9.6).

---

## 7. Pages: Drivers, Carriers lists

Same component, `list` mode:
- No kind tabs; the kind is fixed by the route.
- Default status is **All** (no `status` param); there is no "Qaror kutmoqda" hint.
- Drivers: **no** `has_documents` filter — every driver, including those who never uploaded anything.
- Same drawers and actions as verification (an admin can approve/reject from the list too, subject to permissions).

---

## 8. Shared drawer frame

Right-side drawer, **560px** (full width ≤600px), no built-in header, body padding 0. Structure:

1. **Header** (padding 24/24/20, bottom border): avatar (52px, §3.2) · eyebrow (12.5px/700 uppercase brand color: "HAYDOVCHI" / "TASHUVCHI") · title (22px/800, wraps anywhere) · meta row (status tag, "ID {id}", "Ro'yxatdan o'tgan: {date}") · close button (36px square, bordered, radius 10).
2. **Body** (scrolls, padding 20/24/24): skeleton (8 rows) while the first load runs; a warning result with the error ("Topilmadi" for 404); otherwise the content sections. Sections are separated by a top border with 24px spacing; section headings 13px/700 uppercase soft color with an optional count pill.
3. **Fact grid** inside sections: 2 columns (1 column ≤600px), gap 16/20, `dt` 12.5px muted, `dd` 500 weight. Empty values show "—". Phones are `tel:` links with a phone icon, emails `mailto:`, websites open in a new tab.
4. **Action footer** (only when at least one action is allowed): top border, padding 16/24, buttons in a row: primary action, then a "danger-soft" button (danger-colored text and border at 35%, 8% danger tint on hover), then optionally a text button pushed to the right.

After any action: show a success toast, **reload the record** from its show endpoint (action responses are not used for display — §18), emit "changed". On error: error toast with the translated message, and reload the record (its state may have changed).

---

## 9. Component: Driver drawer

Loads `GET /admin/drivers/{id}` (includes `documents` and `latest_location`).

### 9.1 Alerts (top of body, one at most)

- `is_verified === 'rejected'` and a rejected file has a `comment` → error alert "Rad etish sababi" with the newest such comment (by `reviewed_at`).
- else `is_verified === 'inprogress'` and there are pending files → warning alert "Barcha hujjatlar yuklangan, tekshiruvingizni kutmoqda."

### 9.2 Section "Ma'lumotlar"

Telefon · Mashina raqami (`number`) · Reyting ("★ 4.4 (5)" or muted "Baho yo'q") · Ilova tili (language name: O'zbekcha / Ўзбекча / Русский / English) · Oxirgi kirish (date + time) · Oxirgi lokatsiya: link with a pin icon, text = relative time of `latest_location.tracked_at` ("2 daqiqa oldin"), opens `https://www.google.com/maps?q={lat},{lng}` in a new tab; when `is_online` add "● Onlayn" in green; no location → muted "Lokatsiya yo'q".

### 9.3 Section "Hujjatlar" (gallery)

- Heading with count pill and, on the right, a small "Hammasini ko'rish" button (eye icon) that opens the viewer at the first file.
- Grid `repeat(auto-fill, minmax(140px, 1fr))`, gap 12. Each tile: 4:3 media box (border, radius) with the image thumbnail (cover) — or a spinner while loading, or a picture/document icon for non-images — and a status chip at top-right (green/amber/red, white 10.5px/700 text); below: document type label (13.5px/700, ellipsis), the rejection `comment` in danger color for rejected files, and the upload date+time (12px muted). Hover: brand border + ring.
- **Files are fetched as Blobs** with the admin token: `GET /admin/drivers/{driverId}/documents/{fileId}`, turned into object URLs, cached per drawer and revoked when the drawer switches driver or unmounts. Image thumbnails load immediately; other files load when opened in the viewer.
- Clicking a tile opens the **document viewer** (Services spec §10.3) at that file; the viewer navigates all of the driver's files.
- No files → muted "Haydovchi hali hujjat yuklamagan."
- **Missing chips:** if the driver is not `completed` and some required types are missing, a row "Yetishmayapti:" followed by an info tag per missing type.

### 9.4 Actions (exact enable rules — they mirror the backend)

Let `pending` = number of files with status `pending`, `missing` per §4.2.

| Button | Style | Shown when |
|---|---|---|
| **Tasdiqlash** (check icon) | primary | permission `driver-verify.approve` **and** `pending > 0` **and** status ∈ {`inprogress`, `pending`, `incomplete`} **and** (status is `incomplete` **or** nothing is missing) |
| **Rad etish** (circle-x icon) | danger-soft | permission `driver-verify.reject` **and** `pending > 0` **and** status ≠ `completed` |
| **To'liq emas deb belgilash** | text, right-aligned | permission `driver-verify.approve` **and** status ∉ {`completed`, `incomplete`} |

- **Approve** → confirm dialog (title "Haydovchini tasdiqlash", text "Kutilayotgan hujjatlar tasdiqlanadi va haydovchi xizmatlarga ariza bera oladi.", buttons "Tasdiqlash" / "Bekor qilish") → `POST /admin/drivers/{id}/approve-documents` → toast "Tasdiqlandi".
- **Reject** → reason dialog (§11; title "Hujjatlarni rad etish", text "Kutilayotgan hujjatlar rad etiladi. Haydovchi sababni push orqali oladi va hujjatlarni qayta yuklaydi.") → `POST /admin/drivers/{id}/cancelled-documents` `{reason}` → toast "Rad etildi".
- **Mark incomplete** → confirm (title and button "To'liq emas deb belgilash", text "Haydovchi to'liq ro'yxatdan o'tmagan deb belgilanadi.") → `POST /admin/drivers/{id}/incomplete` → toast "Belgilandi".
- While a request runs, its button shows a spinner; other buttons stay enabled but the drawer ignores live reloads (§9.6).

### 9.5 What the backend does on these actions (so the UI copy is honest)

- Approve: every `pending` file → `approved`, driver → `completed`; the driver gets a push.
- Reject: every `pending` file → `rejected` with `comment = reason` (approved files untouched, **nothing is deleted**); driver → `rejected` (an `incomplete` driver stays `incomplete`); the driver gets a push containing the reason.
- Incomplete: driver → `incomplete`, no files change.

### 9.6 Live update

On a real-time event `model_type === 'driver'` with `model_id` = the open driver (and no action running), reload the drawer.

---

## 10. Component: Carrier drawer

Loads `GET /admin/carriers/{id}`. Avatar = `logo.url` if present.

- **Alerts:** `rejected` + `rejection_reason` → error alert "Rad etish sababi" with the reason. `approved` + `verified_at` → success alert "Tasdiqlangan: {date time}".
- **Kompaniya:** STIR (`tin`) · Ro'yxatdan o'tgan joy (`state_incorporated`) · Faoliyat boshlangan (`business_started_at` date + " · " + `years_in_business` muted) · Transport va xodimlar ("{vehicles} transport, {employees} xodim") · Reyting · Sayt.
- **Akkaunt:** Email (mailto) · Login (`username`).
- **Filiallar** (count pill): one muted card per location, primary first: bold name (or the address if no name) + outlined tag "Asosiy" when `is_primary`; address line (`address_line1, city, region`); phone link; one line per contact "First Last · title · phone · email". None → muted "Filiallar kiritilmagan."
- **Actions** (permission `carrier.verify`):
  - status ≠ `approved`: **Tasdiqlash** (primary) + **Rad etish** (danger-soft, hidden when already `rejected`).
  - status = `approved`: only **Tasdiqni bekor qilish** (danger-soft) — opens the reason dialog titled "Tasdiqni bekor qilish".
  - Approve → confirm (title "Tashuvchini tasdiqlash", text "Akkaunt tasdiqlanadi va platformadan to'liq foydalana oladi.") → `POST /admin/carriers/{id}/approve`.
  - Reject / revoke → reason dialog (title "Tashuvchini rad etish" or "Tasdiqni bekor qilish", text "Sababni yozing. U akkaunt kartochkasida saqlanadi.") → `POST /admin/carriers/{id}/reject` `{reason}`.

---

## 11. Component: Reject-reason dialog

480px, centered, appended to body. Title and text from the caller. A form with one required textarea "Sabab" (4 rows, placeholder "Masalan: texnik pasport surati xira, qayta yuklang", **max 255 characters** with a visible counter — the backend column is 255). Submitting an empty/whitespace reason shows the field error "Sababni yozing" without a request. Footer: "Orqaga" and a danger "Rad etish" button (spinner while the request runs). The reason is trimmed. The dialog resets each time it opens and is closed by the caller only on success.

---

## 12. Page: Driver map (Google Maps)

### 12.1 Layout

One bordered card (large radius, small shadow), max width 1600px, height `100dvh − top bar − page padding` (min 520px), split into:
- **Left panel 370px** (border-right): filters, summary, list.
- **Map stage** (fills the rest).

≤900px: panel on top (max height 340px), map below (min height 480px).

### 12.2 Left panel

1. **Filters** (padding 16, gap 10, bottom border):
   - search input (same placeholder and 350ms debounce as the drivers list);
   - segmented control, full width: **1 soat · 24 soat · 7 kun · Hammasi** → `since_hours` 1 / 24 / 168 / none; default **24 soat**. Keep item padding small so "Hammasi" is not truncated;
   - status select: "Istalgan holat" + the five driver statuses.
2. **Summary row** (13px muted, bottom border): "**{n}** ta haydovchi" + green "● {k} onlayn"; right: small round refresh button with tooltip "Har 30 soniyada o'zi yangilanadi".
3. Error alert if the request failed.
4. **List** (scrolls): one row per driver — 34px avatar (green gradient if online, slate otherwise, first letter) · bold fio or "Nomsiz" + muted "plate · phone" (both ellipsis) · relative time of `tracked_at` (11.5px soft) on the right. Hover tint; the selected row uses the brand-50 tint. Click = select + pan (§12.4).
   Empty (after the first load, no error): "Hech kim topilmadi" / "Bu vaqt oralig'ida lokatsiya yuborgan haydovchi yo'q. Kengroq oraliqni tanlang."

URL state: `since` (absent = 24), `status`, `search`, `open` (driver drawer).

### 12.3 Map

- Load the Maps JavaScript API **once per page** with `setOptions({ key, v: 'weekly', language, region: 'UZ' })` then `importLibrary('maps')` + `importLibrary('marker')` (`@googlemaps/js-api-loader` v2). `language` = the UI locale (`uz` for `uz_cyrillic`).
- Map options: center Tashkent `{lat: 41.31, lng: 69.24}`, zoom 6, `mapId` (§12.7), `colorScheme` DARK in dark theme / LIGHT otherwise, `mapTypeControl: false`, `streetViewControl: false`, `clickableIcons: false`, `gestureHandling: 'greedy'`. Clicking the empty map clears the selection.
- The color scheme is fixed at creation: when the user toggles the theme, re-create the map keeping center and zoom.
- **Markers:** `AdvancedMarkerElement` per driver, title = fio (fallback phone, then "#id"). Content = a 32px round button with a 3px white border and shadow, the first letter in white bold: slate if offline, green if online, **brand blue and scaled 1.25** when selected. Marker click = select (no pan).
- **Clustering:** `MarkerClusterer` from `@googlemaps/markerclusterer` with default renderer. On every data refresh, update existing markers in place (position, classes), add new ones, remove gone ones, then re-cluster.
- **Fit:** after the first data load and after every filter change, fit bounds to all points (padding 60; a single point → center on it at zoom 13). A floating square "fit all" button (aim icon, tooltip "Hammasini ko'rsatish") sits at the bottom-right above the Google zoom controls.

### 12.4 Selection

Selecting from the list pans the map to the driver and zooms in to at least 13. A **card** floats at the top-left of the map (300px; full width minus margins ≤900px), with a fade+slide transition:
- close (×) button top-right;
- avatar + bold fio / "ID {id} · plate";
- driver status tag;
- "Oxirgi lokatsiya": relative time + "● Onlayn" if online;
- "Telefon": tel link;
- buttons: primary **"Kartochkani ochish"** (opens the driver drawer §9 via `?open=`) and **"Google Maps"** (pin icon, opens `https://www.google.com/maps?q={lat},{lng}` in a new tab).

The driver drawer works exactly as in §9; after an action the map reloads.

### 12.5 No key / load failure

- No `VITE_GOOGLE_MAPS_API_KEY` (or your equivalent) at build time → do **not** load Google; the stage shows an info result "Google Maps kaliti sozlanmagan" / "Xaritani ko'rsatish uchun frontend/.env fayliga kalitni qo'shing va dev-serverni qayta ishga tushiring. Ro'yxat chap tomonda ishlayveradi." and a code chip `VITE_GOOGLE_MAPS_API_KEY=...`. The left panel still works.
- Loading fails (bad key, referrer not allowed, network) → error alert over the map "Google xaritani yuklab bo'lmadi. Kalit va uning cheklovlarini tekshiring."; allow a retry on the next mount.

### 12.6 Refresh

Poll `GET /admin/drivers/locations` every **30 seconds**, only while `document.visibilityState === 'visible'`; also refresh immediately when the tab becomes visible again, on filter change and on the refresh button. Polling hits **our** backend only — Google bills map *loads*, not marker updates.

### 12.7 Google configuration

| Env | Required | Purpose |
|---|---|---|
| `VITE_GOOGLE_MAPS_API_KEY` | yes | Maps JavaScript API key |
| `VITE_GOOGLE_MAPS_MAP_ID` | recommended | Map ID for advanced markers (Google Cloud → Map Management, free). Fallback: Google's `DEMO_MAP_ID` (works, not for production) |

The key is visible in the browser: restrict it in Google Cloud to **HTTP referrers** (the panel's domains, `http://localhost:5173/*` for development) and to the **Maps JavaScript API** only. Do not commit `.env`; document both variables in `.env.example`.

---

## 13. Notifications, live refresh, permission refresh

- **Notification → target:** an admin notification with `notifiable_type === 'driver'` (type `admin_driver_verification_submitted`) opens `/admin/verification?tab=drivers&open={notifiable_id}`. (Services spec §12.6 — replace its "driver → verification page" rule with this.)
- **Live refresh:** `model_type === 'driver'` events refresh the verification drivers tab and the open driver drawer (§6.3, §9.6).
- **Permission refresh (must):** the admin's roles and permissions come from the login response and are cached. Permissions granted later (e.g. `carrier.*`) would keep menu items hidden until the next sign-in. On every panel load, call `GET /admin/profile` and replace the cached admin (roles + permissions) with the response; ignore failures (keep the cache). A route guard that runs before this finishes may still redirect once — acceptable.

---

## 14. API reference

All endpoints need `Authorization: Bearer <admin token>` and `Accept: application/json`. "Envelope" = `{ success: true, message: string, data: … }`. Paginated responses add:

```json
"pagination": { "current_page": 1, "last_page": 3, "per_page": 20, "total": 54, "from": 1, "to": 20,
                "links": { "first": "…", "last": "…", "prev": null, "next": "…" } }
```

### 14.1 Drivers

| Method & path | Permission | Request | Response |
|---|---|---|---|
| `GET /api/admin/drivers` | `driver.view` or `driver-verify.view` | `status` = `all`/`incomplete`/`pending`/`inprogress`/`completed`/`rejected`; `search` (fio, phone, plate, exact id); `has_documents=1` (only drivers with ≥1 verification document); `page`; `per_page` 1–100 (default 15) | Envelope `data: AdminDriver[]` (with `documents_count`, `pending_documents_count`) + `pagination`. Sorted by `updated_at` desc |
| `GET /api/admin/drivers/statistics` | same | `search`, `has_documents` (status is ignored) | Envelope `data: { total, incomplete, pending, inprogress, completed, rejected }` |
| `GET /api/admin/drivers/{id}` | same | — | Envelope `data: AdminDriver` with `documents[]` (verification types only, by id) and `latest_location` (object or null). 404 `{"success":false,"message":"Driver not found"}` |
| `GET /api/admin/drivers/{id}/documents/{fileId}` | same | — | The file, inline, with its content type. 404 if the file is not this driver's or is missing |
| `GET /api/admin/drivers/locations` | `driver.view` | `status`, `search`, `since_hours` 1–720 (absent = everyone) | Envelope `data: DriverMapPoint[]`, newest first, **not paginated** |
| `POST /api/admin/drivers/{id}/approve-documents` | `driver-verify.approve` | no body (optional `fio`, `number` overrides — not used by the UI) | `{ status: true, message, driver, files? }` (**no envelope**) |
| `POST /api/admin/drivers/{id}/cancelled-documents` | `driver-verify.reject` | `{ reason: string }` required, ≤255 | `{ status: true, message, driver, files }` (**no envelope**) |
| `POST /api/admin/drivers/{id}/incomplete` | `driver-verify.approve` | — | `{ status: true, message, driver }` (**no envelope**) |

Driver action errors are **plain Uzbek strings** in `message` (show them as is):
- 404 "Haydovchi topilmadi";
- 403 "Haydovchi avval tasdiqlangan" (already completed);
- 403 "Haydovchi avval qaytarilgan" (approve on a `rejected` driver who has not re-uploaded);
- 422 "Rad etiladigan hujjat yo‘q" (reject with no pending file);
- 422 validation `errors.reason` (missing/too long reason);
- 500 when approving a driver who has no files at all — the UI rules in §9.4 prevent this.

### 14.2 Carriers

| Method & path | Permission | Request | Response |
|---|---|---|---|
| `GET /api/admin/carriers` | `carrier.view` | `status` = `all`/`pending`/`approved`/`rejected`; `search` (company, TIN, email, username, state, location name/city/region); `page`; `per_page` 1–100 (default 15) | Envelope `data: Carrier[]` + `pagination`, newest first |
| `GET /api/admin/carriers/statistics` | `carrier.view` | `search` | Envelope `data: { total, approved, pending, rejected }` |
| `GET /api/admin/carriers/{id}` | `carrier.view` | — | Envelope `data: Carrier` with `locations[].contacts[]`, `logo`, counts. 404 `{"success":false,"message":"Carrier not found"}` |
| `POST /api/admin/carriers/{id}/approve` | `carrier.verify` | — | Envelope `data: { message, carrier: Carrier }` (**nested**, unlike reject) |
| `POST /api/admin/carriers/{id}/reject` | `carrier.verify` | `{ reason }` required, ≤255 | Envelope `data: Carrier` |

(`PATCH` / `DELETE /api/admin/carriers/{id}` exist with `carrier.update` / `carrier.delete` but are not part of this module.)

### 14.3 Admin profile

`GET /api/admin/profile` (permission `admin.profile.view`) → `{ success: true, message, admin: AdminUser }` where `admin` has `roles[].permissions[]` — same shape as the login response's `admin`.

### 14.4 Common errors

401 `{"message":"Unauthenticated."}` → sign out. 403 from the permission middleware `{"message":"User does not have the right permissions."}`. 422 validation `{ message, errors: { field: [msg] } }`. ≥500 → "Server xatosi".

---

## 15. TypeScript types

```ts
export type DriverStatus = 'incomplete' | 'pending' | 'inprogress' | 'completed' | 'rejected'
export const DRIVER_STATUSES: DriverStatus[] = ['inprogress', 'pending', 'incomplete', 'rejected', 'completed']

export type DriverDocumentType = 'passport' | 'driving_license' | 'tex_passport' | 'company_license'
export const REQUIRED_DRIVER_DOCUMENTS: DriverDocumentType[] = ['passport', 'driving_license', 'tex_passport']

export interface DriverDocument {
  id: number
  type: DriverDocumentType
  file_name: string
  status: 'pending' | 'approved' | 'rejected'
  comment: string | null          // rejection reason
  mime_type: string | null
  reviewed_at: string | null
  created_at: string | null        // "Y-m-d H:i:s"
}

export interface AdminDriver {
  id: number
  fio: string | null
  phone_number: string | null
  number: string | null            // vehicle plate
  is_verified: DriverStatus
  is_online: boolean
  language: 'uz' | 'uz_cyrillic' | 'ru' | 'en' | null
  rating: number | null
  rating_count: number
  documents_count?: number         // list only
  pending_documents_count?: number // list only
  documents?: DriverDocument[]     // show only
  latest_location?: { lat: number; lng: number; tracked_at: string | null } | null // show only
  last_login_at: string | null
  created_at: string | null
  updated_at: string | null
}

export interface DriverMapPoint {
  id: number
  fio: string | null
  phone_number: string | null
  number: string | null
  is_verified: DriverStatus
  is_online: boolean
  lat: number
  lng: number
  tracked_at: string | null        // "Y-m-d H:i:s"
}

export type AccountStatus = 'pending' | 'approved' | 'rejected'

export interface Carrier {
  id: number
  rating: number | null
  rating_count: number
  company_name: string | null
  logo: { id: number; url: string } | null      // public URL
  vehicles_count: number
  employees_count: number
  state_incorporated: string | null
  website: string | null
  business_started_at: string | null            // "Y-m-d"
  years_in_business: string | null              // human text from the backend, e.g. "4 years 11 months 2 weeks"
  tin: string | null
  email: string | null
  username: string | null
  agreed_terms: boolean
  agreed_terms_at: string | null
  status: AccountStatus
  verified_at: string | null
  verified_by: number | null                    // admin id only
  rejection_reason: string | null
  locations?: {
    id: number; name: string | null; address_line1: string | null; city: string | null; region: string | null
    phone: string | null; is_primary: boolean
    contacts: { id: number; first_name: string | null; last_name: string | null; title: string | null
                phone: string | null; email: string | null; is_primary: boolean }[]
  }[]
  created_at: string | null
  updated_at: string | null
}

export const REASON_MAX = 255
```

---

## 16. Copy & i18n

Formatting (dates, relative times) follows the Services spec §15. Strings, uz (default) / ru / en; uz_cyrillic is the uz text transliterated (see `src/i18n/locales/users.uz_cyrillic.ts` in the reference).

### 16.1 Statuses and names

| Key | uz | ru | en |
|---|---|---|---|
| driver `inprogress` | Tekshiruvda | На проверке | In review |
| driver `pending` | Hujjatlar to'liq emas | Документы неполные | Documents missing |
| driver `incomplete` | To'liq ro'yxatdan o'tmagan | Регистрация не завершена | Registration incomplete |
| driver `rejected` | Rad etilgan | Отклонён | Rejected |
| driver `completed` | Tasdiqlangan | Подтверждён | Verified |
| account `pending` | Kutilmoqda | Ожидает | Pending |
| account `approved` | Tasdiqlangan | Подтверждён | Approved |
| account `rejected` | Rad etilgan | Отклонён | Rejected |
| file `pending` / `approved` / `rejected` | Kutilmoqda / Tasdiqlangan / Rad etilgan | Ожидает / Принят / Отклонён | Pending / Approved / Rejected |
| `passport` | Pasport | Паспорт | Passport |
| `driving_license` | Haydovchilik guvohnomasi | Водительское удостоверение | Driving licence |
| `tex_passport` | Texnik pasport | Техпаспорт | Vehicle registration |
| `company_license` | Kompaniya litsenziyasi | Лицензия компании | Company licence |

### 16.2 Page & table

| Purpose | uz | ru | en |
|---|---|---|---|
| tabs | Haydovchilar · Tashuvchilar | Водители · Перевозчики | Drivers · Carriers |
| all card | Hammasi | Все | All |
| default-card hint | Qaror kutmoqda | Ждут решения | Awaiting decision |
| footer | Jami: {n} | Всего: {n} | Total: {n} |
| pending files pill | {n} ta kutmoqda | {n} ожидают | {n} pending |
| no name | Nomsiz | Без имени | Unnamed |
| no access | Bu bo'limni ko'rish uchun ruxsatingiz yo'q | У вас нет доступа к этому разделу | You don't have access to this section |
| empty title | Hech narsa topilmadi | Ничего не найдено | Nothing found |
| empty (search) | Qidiruvni o'zgartirib ko'ring. | Попробуйте изменить поиск. | Try a different search. |
| empty (queue) | Navbat bo'sh, qaror kutayotgan hech kim yo'q. | Очередь пуста, решений никто не ждёт. | The queue is empty, nobody is waiting for a decision. |
| empty (status) | Bu holatda hech kim yo'q. | В этом статусе никого нет. | Nobody has this status. |
| columns | Haydovchi / Tashuvchi / Telefon / Hujjatlar / Holat / Yangilangan / Ro'yxatdan o'tgan / STIR / Email | Водитель / Перевозчик / Телефон / Документы / Статус / Обновлён / Регистрация / ИНН / Email | Driver / Carrier / Phone / Documents / Status / Updated / Registered / TIN / Email |

### 16.3 Drawers & dialogs

| Purpose | uz | ru | en |
|---|---|---|---|
| eyebrows | Haydovchi / Tashuvchi | Водитель / Перевозчик | Driver / Carrier |
| registered | Ro'yxatdan o'tgan: {date} | Регистрация: {date} | Registered {date} |
| sections | Ma'lumotlar / Hujjatlar / Kompaniya / Akkaunt / Filiallar | Данные / Документы / Компания / Аккаунт / Филиалы | Details / Documents / Company / Account / Branches |
| reject reason alert | Rad etish sababi | Причина отклонения | Rejection reason |
| approved alert | Tasdiqlangan: {date} | Подтверждён: {date} | Approved {date} |
| waiting alert | Barcha hujjatlar yuklangan, tekshiruvingizni kutmoqda. | Все документы загружены и ждут вашей проверки. | All documents are in and waiting for your review. |
| no documents | Haydovchi hali hujjat yuklamagan. | Водитель ещё не загрузил документы. | The driver hasn't uploaded any documents yet. |
| missing | Yetishmayapti | Не хватает | Missing |
| no rating / location | Baho yo'q / Lokatsiya yo'q | Нет оценок / Нет локации | No ratings / No location |
| online | Onlayn | Онлайн | Online |
| primary branch | Asosiy | Основной | Primary |
| fleet | {vehicles} transport, {employees} xodim | {vehicles} ед. транспорта, {employees} сотрудников | {vehicles} vehicles, {employees} staff |
| buttons | Tasdiqlash / Rad etish / Tasdiqni bekor qilish / To'liq emas deb belgilash | Подтвердить / Отклонить / Отозвать подтверждение / Отметить как незавершённую | Approve / Reject / Revoke approval / Mark as incomplete |
| toasts | Tasdiqlandi / Rad etildi / Belgilandi | Подтверждено / Отклонено / Отмечено | Approved / Rejected / Marked |
| driver approve dialog | Haydovchini tasdiqlash — Kutilayotgan hujjatlar tasdiqlanadi va haydovchi xizmatlarga ariza bera oladi. | Подтвердить водителя — Ожидающие документы будут приняты, и водитель сможет подавать заявки на услуги. | Approve driver — The pending documents will be approved and the driver will be able to apply for services. |
| driver reject dialog | Hujjatlarni rad etish — Kutilayotgan hujjatlar rad etiladi. Haydovchi sababni push orqali oladi va hujjatlarni qayta yuklaydi. | Отклонить документы — Ожидающие документы будут отклонены. Водитель получит причину в push-уведомлении и загрузит документы заново. | Reject documents — The pending documents will be rejected. The driver gets the reason in a push notification and uploads them again. |
| incomplete dialog | Haydovchi to'liq ro'yxatdan o'tmagan deb belgilanadi. | Водитель будет отмечен как не завершивший регистрацию. | The driver will be marked as not fully registered. |
| account approve text | Akkaunt tasdiqlanadi va platformadan to'liq foydalana oladi. | Аккаунт будет подтверждён и получит полный доступ к платформе. | The account will be approved and get full access to the platform. |
| account reject text | Sababni yozing. U akkaunt kartochkasida saqlanadi. | Укажите причину. Она сохранится в карточке аккаунта. | Enter a reason. It is kept on the account's card. |
| reason field | Sabab · placeholder "Masalan: texnik pasport surati xira, qayta yuklang" · error "Sababni yozing" | Причина · «Например: фото техпаспорта размыто, загрузите заново» · «Укажите причину» | Reason · "E.g. the vehicle registration photo is blurry, please upload it again" · "Enter a reason" |

### 16.4 Map

| Purpose | uz | ru | en |
|---|---|---|---|
| menu | Haydovchilar xaritasi | Карта водителей | Driver map |
| periods | 1 soat · 24 soat · 7 kun · Hammasi | 1 час · 24 часа · 7 дней · Все | 1 hour · 24 hours · 7 days · All |
| status select | Istalgan holat | Любой статус | Any status |
| count | {n} ta haydovchi | {n} водителей | {n} drivers |
| refresh tooltip | Har 30 soniyada o'zi yangilanadi | Обновляется каждые 30 секунд | Refreshes every 30 seconds |
| fit | Hammasini ko'rsatish | Показать всех | Show everyone |
| card | Oxirgi lokatsiya · Kartochkani ochish | Последняя локация · Открыть карточку | Last location · Open card |
| empty | Hech kim topilmadi — Bu vaqt oralig'ida lokatsiya yuborgan haydovchi yo'q. Kengroq oraliqni tanlang. | Никого не найдено — За этот период никто не присылал локацию. Выберите период шире. | Nobody found — No driver sent a location in this period. Pick a wider one. |
| no key | Google Maps kaliti sozlanmagan — (text §12.5) | Ключ Google Maps не настроен | Google Maps key is not set |
| load failed | Google xaritani yuklab bo'lmadi. Kalit va uning cheklovlarini tekshiring. | Не удалось загрузить карту Google. Проверьте ключ и его ограничения. | Couldn't load Google Maps. Check the key and its restrictions. |

---

## 17. Permissions

| Permission | Grants |
|---|---|
| `driver.view` | Drivers list, driver drawer, driver map |
| `driver-verify.view` | Verification → drivers tab, drivers list, driver drawer |
| `driver-verify.approve` | Approve driver, mark incomplete |
| `driver-verify.reject` | Reject driver documents |
| `carrier.view` | Carriers list, verification → carriers tab, carrier drawer |
| `carrier.verify` | Approve / reject / revoke carrier |

- A role named `super_admin` passes every check (mirror `Admin::hasPermissionTo()`): treat it as having all permissions. The seeded `superadmin` role (no underscore) is **not** a bypass — it simply has every permission assigned.
- "Any of" lists (menu items, routes) pass if the admin has at least one.
- `carrier.*` were added on 2026-10-06 (`php artisan db:seed --class=PermissionSeeder` on each environment gives them to `superadmin`). Admins who logged in before that need the permission refresh of §13.

---

## 18. Backend quirks you must handle

1. **Two response shapes.** The driver verification actions are older endpoints answering `{ status, message, driver, files? }` without the envelope; everything else uses the envelope. Don't read display data from any action response — reload the record (§8).
2. **Carrier approve nests differently:** `data.carrier` on approve, `data` on reject. Another reason to reload.
3. **Driver action errors are plain Uzbek text**, not translation keys (§14.1). Show them as is (a `tr()` helper that falls back to the raw string works).
4. **Driver files are private** — fetch them with the token as Blobs (§9.3). Carrier logos are **public** URLs and go straight into `<img>`.
5. **A rejected driver cannot be approved** until they re-upload (the backend answers 403 "Haydovchi avval qaytarilgan"); after a full re-upload the status is `inprogress` again. The UI rule in §9.4 already hides Approve for `rejected`.
6. **Statistics ignore `status`** but honour `search` (and `has_documents` for drivers) — pass the same search you use for the list.
7. **`years_in_business`** is an English human string from the backend; show it as is.
8. **No real-time location** — poll (§12.6).
9. **Rejection reasons are capped at 255** by the backend validation and column.
10. **Legacy endpoints** `/admin/all-drivers`, `/admin/driver-verify*`, `/api/drivers-locations`, `/api/driver-location/{id}` still exist for older clients. **Don't use them** — they leak tokens, aren't filterable, and some paginate wrongly. Use only §14.

---

## 19. Acceptance checklist

**Navigation & permissions**
- [ ] The Users group shows Drivers, Driver map, Verification, Carriers — each only with its permission; forbidden routes redirect to the dashboard.
- [ ] Opening the panel re-reads `/admin/profile`; a newly granted permission shows its menu item without signing in again.

**Users page**
- [ ] Verification opens on drivers `inprogress` (only drivers with documents), carriers `pending`; the default card says "Qaror kutmoqda".
- [ ] List pages open on All, show every user of the kind, no tabs.
- [ ] Status cards filter and show counts that follow the search; "Hammasi" shows the total.
- [ ] Search is debounced 350ms; filters, page and open drawer survive a reload (URL); Back closes the drawer.
- [ ] Columns per kind as in §5.4; the longest driver status label is not truncated; online drivers have a green dot.
- [ ] Empty copy differs for search / queue / status.

**Driver drawer**
- [ ] Documents load as authenticated Blobs, thumbnails appear, the viewer navigates all files; object URLs are revoked.
- [ ] Rejected files show their reason; missing required types appear as chips.
- [ ] Approve / Reject / Mark incomplete appear exactly per §9.4; each confirms first; reject requires a reason ≤255.
- [ ] After an action: toast, drawer reloads, list and counts reload.
- [ ] A driver uploading documents while the drawer/tab is open refreshes it live.

**Carrier drawer**
- [ ] All sections and alerts of §10; approve confirms; reject/revoke ask for a reason; revoke only on approved accounts.

**Map**
- [ ] Without a key: the list works, the map area explains how to set the key; Google is not loaded.
- [ ] With a key: clustered markers (green online, slate offline, blue selected), fit-to-all on load and on filter change, fit button.
- [ ] Selecting from list or marker shows the card; "Kartochkani ochish" opens the driver drawer; "Google Maps" opens the location.
- [ ] Polls every 30 s only while visible; theme toggle switches the map's color scheme.
- [ ] Key restricted to referrers + Maps JavaScript API; `.env` not committed; `.env.example` documents both variables.

**i18n**
- [ ] Every string of §16 exists in uz, uz_cyrillic, ru, en.
