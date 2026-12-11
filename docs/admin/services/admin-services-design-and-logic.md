# Admin Panel: Services Module — Design & Logic Specification

> **Who this is for.** A frontend team (and its AI assistant, e.g. Claude) building the **IziDriver admin panel** in their own codebase. Hand this whole file to the assistant and ask it to implement the module. It describes *what* to build down to the small details — layout, states, copy, behaviour, API contracts — and *why*, so the result matches the reference implementation in behaviour and quality while using **your own design system, colors and component library**.
>
> **Reference implementation.** `frontend/` folder of the `izidriver-api` repo, branch `frontend` (Vue 3 + TypeScript + Element Plus + Pinia + vue-i18n + laravel-echo/pusher-js). You do **not** need to use the same stack; every rule below is framework-agnostic. Where a library-specific detail matters it is called out.
>
> **Backend contracts** in this file were checked against the code on branch `feature/cargo-logistics` (2026-10-06). Companion docs: `docs/api/services-frontend.md` (full service API), `docs/api/notifications-frontend.md` (notification API + real-time).

---

## Table of contents

1. [How to use this document](#1-how-to-use-this-document)
2. [Module scope & sitemap](#2-module-scope--sitemap)
3. [Design system](#3-design-system)
4. [App shell: sidebar & top bar](#4-app-shell-sidebar--top-bar)
5. [Domain model you must understand](#5-domain-model-you-must-understand)
6. [Page: Dashboard (services overview)](#6-page-dashboard-services-overview)
7. [Page: Service requests (work queue)](#7-page-service-requests-work-queue)
8. [Page: Service history](#8-page-service-history)
9. [Component: Request detail drawer](#9-component-request-detail-drawer)
10. [Component: Document gallery & viewer](#10-component-document-gallery--viewer)
11. [Page: Service prices](#11-page-service-prices)
12. [Real-time notifications (bell, toasts, page, live refresh)](#12-real-time-notifications)
13. [API reference](#13-api-reference)
14. [TypeScript types](#14-typescript-types)
15. [Formatting rules](#15-formatting-rules)
16. [Copy & i18n](#16-copy--i18n)
17. [Permissions](#17-permissions)
18. [Backend quirks you must handle](#18-backend-quirks-you-must-handle)
19. [Acceptance checklist](#19-acceptance-checklist)

---

## 1. How to use this document

**Instructions for the AI assistant implementing this:**

1. **Keep the behaviour, adapt the look.** Layout structure, information hierarchy, states, interactions, copy and API usage must match this spec. Colors, fonts, radii and component library come from the host project's design system. Section 3 lists every visual token *semantically* (e.g. `--color-status-pending`) with the reference value; map each one to the closest token in your system instead of hard-coding the reference hex.
2. **Never invent API fields.** Everything the backend returns is listed in §13–§14. If a field is not listed, it does not exist.
3. **Every list state is designed.** For each page implement: first load (skeleton), loaded, empty (no data at all), empty because of filters, error, and refreshing (data stays visible, a small spinner shows). Do not ship a page that renders a blank area in any of these.
4. **State lives in the URL.** Tabs, filters, page number and the open drawer item are URL query params, so a link reproduces exactly what the admin saw (§7.6).
5. **Four UI languages** (Uzbek Latin default, Uzbek Cyrillic, Russian, English). No hard-coded user-facing text (§16).
6. **Light and dark theme** both supported (§3.8).
7. Work through the [acceptance checklist](#19-acceptance-checklist) before calling it done.

---

## 2. Module scope & sitemap

The "Services" module is where admins process **driver service requests** (border queue booking, e-permits, insurance, guarantees …), keep an eye on their outcomes, and maintain prices. Drivers create requests and pay from a mobile app; admins review, approve with a final document, or reject.

| Route (reference) | Page | Sidebar item | Permission |
|---|---|---|---|
| `/admin` | Dashboard | Bosh sahifa | — |
| `/admin/services` | Service requests — **active work queue** | Servis arizalari | — |
| `/admin/service-history` | Service history — **finished requests** | Servislar tarixi | — |
| `/admin/service-prices` | Service prices | Servis narxlari | `service-pricing.view` |
| `/admin/notifications` | Notifications | Bildirishnomalar | — |

Plus: a **request detail drawer** (opens over the requests/history page), a **document viewer** (full-screen lightbox), a **notification bell** in the top bar, and **toasts** for real-time events.

```
Sidebar
├── ASOSIY
│   └── Bosh sahifa ........................ Dashboard
├── XIZMATLAR
│   ├── Servis arizalari ................... Work queue (active)
│   ├── Servislar tarixi ................... History (finished)
│   └── Servis narxlari .................... Prices (permission)
├── FOYDALANUVCHILAR / BOZOR ............... (other modules, out of scope)
└── TIZIM
    └── Bildirishnomalar ................... Notifications
```

---

## 3. Design system

The reference look is a **modern, calm SaaS admin** (think Linear / Stripe dashboard): a dark navy sidebar, light content area, white cards with hairline borders and very soft shadows, generous whitespace, one strong accent color, color used mainly to encode **status**. Map the tokens below to your system.

### 3.1 Color tokens (semantic → reference value)

| Token | Use | Light | Dark |
|---|---|---|---|
| `bg` | page background | `#f6f8fc` | `#0a0f1c` |
| `surface` | cards, drawer, popovers | `#ffffff` | `#111827` |
| `surface-muted` | table header, inner panels, inactive tiles | `#f1f4f9` | `#172033` |
| `text` | primary text | `#0f172a` | `#e8edf6` |
| `text-muted` | secondary text, labels | `#5b6478` | `#9aa5ba` |
| `text-soft` | hints, timestamps, placeholders | `#8a93a6` | `#6f7a91` |
| `border` | hairlines, card borders | `#e4e8f0` | `#1f2a3f` |
| `border-strong` | inputs, hovered borders | `#d3d9e4` | `#2a3650` |
| `primary` | accent: buttons, links, active tab, focus | `#3a6ff8` | `#5b8cff` |
| `primary-weak` | tinted backgrounds (active row, unread item) | `#eef4ff` | `rgba(58,111,248,.14)` |
| `focus-ring` | 4px outer ring on focused inputs | `rgba(58,111,248,.18)` | `rgba(91,140,255,.28)` |
| `accent` | small highlights (logo dot, hub marker) | `#f5a524` | same |
| `sidebar-bg` | sidebar gradient | `#0b1430 → #0a1024` (top→bottom) | same |
| `sidebar-text` | sidebar items | `#c9d3ea` | same |
| `danger` | destructive buttons, errors | `#dc2626` | `#f87171` |
| `success` | success toasts, success outcome | `#059669` | `#34d399` |

**Status colors** (used for tags, stat-card dots, outcome cards — keep them consistent everywhere):

| Status | Meaning | Light | Dark |
|---|---|---|---|
| `pending_review` | waiting for an admin | amber `#d97706` | `#fbbf24` |
| `waiting_payment` | admin allowed payment, driver hasn't paid | blue `#3a6ff8` | `#7da0fa` |
| `payment_approved` | paid, admin must upload final document | violet `#7c3aed` | `#a78bfa` |
| `approved` | done successfully | green `#059669` | `#34d399` |
| `rejected` | refused by admin | red `#dc2626` | `#f87171` |
| `cancelled` | closed by admin | slate `#64748b` | `#94a3b8` |

A **status tag** = pill with a 6px dot + label; text color = status color; background = status color at ~12% opacity (`color-mix(in srgb, <c> 12%, transparent)`).

### 3.2 Typography

| Role | Reference font | Size / weight |
|---|---|---|
| Body | Inter (variable), fallback system-ui | 15px / 400, line-height 1.55 |
| Display (page titles, big numbers) | Manrope (variable) | titles 19–30px / 700–800, letter-spacing −0.02em |
| Labels | body font | 13–13.5px / 500 |
| Table header | body font | 12px / 700, UPPERCASE, letter-spacing .03em, `text-muted` |
| Section caption (in drawer) | body font | 13px / 700, UPPERCASE, letter-spacing .04em, `text-soft` |
| Numbers in stats | display font | 22–28px / 800, `tabular-nums` |

Both fonts **must support Cyrillic** (Russian & Uzbek Cyrillic UI). Use `font-variant-numeric: tabular-nums` for IDs, money, counters.

### 3.3 Spacing, radii, shadows

- Spacing scale: 4 · 8 · 10 · 12 · 14 · 16 · 20 · 24 · 28 px. Page padding 28px desktop / 16px mobile. Card padding 16–24px.
- Radii: inputs/buttons 10px (large buttons 12px), cards 16px, small chips 6–8px, pills 999px, drawer edge 0.
- Shadows: `sm` = `0 1px 2px rgba(15,23,42,.06)` on cards; `md` for popovers; `lg` = `0 24px 48px -16px rgba(15,23,42,.18)` on hovered cards. Dark theme uses black shadows at higher opacity.
- Borders do most of the separation work; shadows are subtle.

### 3.4 Controls

- **Inputs**: height 40px (forms 48px), 1px inset border `border-strong`, on focus border `primary` + 4px `focus-ring`. Prefix icons in `text-soft`.
- **Primary button**: vertical gradient `primary → primary-darker`, white text, subtle colored drop shadow. Text/link buttons are flat (no gradient!).
- **Segmented tabs** (service type tabs, notification tabs, login role tabs): container `surface-muted` with 1px border and 4px padding; active tab is a `surface` "chip" with `shadow-sm` + 1px border; inactive tabs `text-muted`, hover `text`. Horizontally scrollable on small screens, no visible scrollbar.
- **Stat card (filter card)**: card with label (12.5px muted, colored 7px dot before it) and a big number. **Clickable**: selected state = border in its status color + 3px ring of that color at 18%.
- **Danger-soft button** (Reject): white/transparent background, red text, red border at 35%; hover → red border + 8% red background.

### 3.5 Tables

- Header row on `surface-muted`, rows on `surface`, hairline row separators, row hover `primary-weak`, **whole row clickable** (cursor pointer) → opens the drawer. Last column: a muted chevron `›`.
- Cell vertical padding 12px. Two-line cells (name + phone, date + time window) use a bold first line and a 12.5px muted second line.
- Money right-aligned, bold, tabular. IDs as `#1038` in bold muted.

### 3.6 Empty, loading, error

- **Loading (first load)**: skeleton rows/blocks, never a blank page. **Refreshing**: keep current rows, show a spinner overlay on the table (or on the refresh button).
- **Empty**: centered title (15px, `text`) + one helpful sentence (`text-muted`), e.g. "Arizalar topilmadi" / "Filterlarni o'zgartirib ko'ring." Differentiate *no data at all* vs *no results for these filters* (§16 copy).
- **Error**: inline alert (red, with icon) above the table, message translated from the backend key (§13.9). Never show raw stack traces.

### 3.7 Motion

- Page switch: 150ms fade + 6px upward slide. Drawer: slide from right. Dialogs: fade+scale. Toasts: slide in from top-right.
- Hover transitions 150ms on border/background/shadow. Respect `prefers-reduced-motion` (disable decorative animations).

### 3.8 Theme & responsiveness

- **Dark mode**: toggle in the top bar (sun/moon icon). Default = OS preference; the explicit choice is saved locally. All tokens above have dark values; status colors get lighter variants in dark mode.
- **Breakpoints**: ≥1280 full layout · 1024–1280 stat grids reflow (fewer columns) · <1024 sidebar becomes an off-canvas drawer (hamburger in top bar) · <720 stat cards 2 per row / outcome cards stacked, toolbars wrap with full-width inputs · <600 drawer becomes full-width, dialogs `calc(100% − 24px)`.
- No horizontal page scroll at 360px width (tables may scroll inside their card).

---

## 4. App shell: sidebar & top bar

### 4.1 Sidebar (desktop width 268px, collapsed 76px)

```
┌──────────────────────────┐
│ [logo] IziDriver         │  68px header
│ ASOSIY                   │  group caption 11px/700 uppercase, 42% opacity
│ ▌ ◫ Bosh sahifa          │  active item
│ XIZMATLAR                │
│   ▤ Servis arizalari     │
│   ◷ Servislar tarixi     │
│   ▣ Servis narxlari      │
│ FOYDALANUVCHILAR         │
│   ◯ Haydovchilar      •  │  "•" = not built yet (dimmed, tooltip "Tez orada")
│ …                        │
├──────────────────────────┤
│ ☰ Menyuni yig'ish        │  52px footer: collapse toggle
└──────────────────────────┘
```

- Background `sidebar-bg` gradient; items 40px tall, radius 10px, icon 18px + label 14px/500.
- **Active item**: horizontal gradient `primary 32% → primary 12%`, white text, icon tinted light blue, plus a 3px rounded bar on the far left edge of the sidebar.
- Hover: 5% white background.
- **Not-yet-built items**: dimmed text (55%), a 6px grey dot at the right instead of a "Soon" badge (badges truncated long labels). Tooltip "<label> · Tez orada". Click → generic "coming soon" page (icon, section title, one sentence, link back to dashboard).
- **Collapsed mode**: icons only, centered; group captions hidden and replaced by a thin divider between groups; every item shows its label in a right-side tooltip. Collapse state persists locally.
- **Permission filtering**: items with a `permission` are hidden when the admin lacks it; empty groups disappear (§17).
- **Mobile (<1024px)**: sidebar slides in from the left over a dimmed scrim (50% navy); closes on scrim click and on navigation.

### 4.2 Top bar (68px, sticky, translucent)

`[☰ (mobile only)] [Page title ……………………] [🔔] [☾/☀] [🌐 UZ ▾] [(SR) Name / role ▾]`

- Background = page `bg` at ~82% with backdrop blur; bottom hairline.
- Page title 19px/700, ellipsis when long.
- 🔔 notification bell — §12.3.
- Theme toggle and language switcher are 36px round "chips" with 1px border.
- Profile chip: 34px gradient avatar with initials, name (13.5px bold, max 150px ellipsis) and role (11.5px muted) — on mobile only the avatar. Dropdown: header block with name + email, then "Chiqish" (log out).
- Browser tab title becomes `(N) IziDriver` while there are N unread notifications (`99+` cap).

---

## 5. Domain model you must understand

### 5.1 Service types (8)

| `type` | Label (uz) | Price options (`variant`) | Skips "waiting payment"? |
|---|---|---|---|
| `queue` | Navbat | `with_cmr`, `without_cmr` | no |
| `kazepi` | KazEPI | `default` | no |
| `uzepi` | UzEPI | `default` | no |
| `russia_queue` | Rossiya navbati | `default` | **yes** |
| `insurance` | Sug'urta | `kazakhstan`, `russia` | **yes** |
| `guarantee` | Kafolat | `default` | no |
| `bakat` | Bakat | `default` | no |
| `kazavtajuli` | Kazavtajuli | `default` | no |

Variants are admin-editable data (§11) — never hard-code the list; show `details.variant` through the translation table if known, else the raw code; hide `default`.

### 5.2 Status lifecycle

```
pending_review ──► waiting_payment ──► payment_approved ──► approved      (success)
      │   └── russia_queue / insurance: driver pays directly ──┘
      └──────────── any non-final status ──► rejected | cancelled     (failure)
```

- **Active** (the work queue): `pending_review`, `waiting_payment`, `payment_approved`.
- **Finished** (history): `approved` (= successful), `rejected` + `cancelled` (= unsuccessful). Final statuses never change.
- Payment is confirmed **automatically** by the payment provider (Click) — admins never "approve payment".
- `payment_approved` is the moment the admin must act again: upload the final document (permit/policy/certificate) and approve.

### 5.3 Admin actions per status (the backend enforces these; the UI must only offer valid ones)

| Action | Offer when | Effect |
|---|---|---|
| **Allow payment** (`waiting-payment`) | `pending_review` **and** type ∉ {`russia_queue`, `insurance`} | → `waiting_payment`, driver gets a push |
| **Approve** (with final document upload) | `payment_approved` only | → `approved`, file becomes downloadable for the driver |
| **Reject** (reason required) | `pending_review` or `waiting_payment` | → `rejected`, reason shown to the driver |
| **Cancel** (optional comment) | any non-final status | → `cancelled` |

---

## 6. Page: Dashboard (services overview)

Purpose: in two seconds the admin sees **how much work is waiting** and where.

```
Seshanba, 6-oktabr                                   [ Servis arizalariga o'tish › ]
Xayrli kun, Sanjarbek Roziyev
Bugungi ishlar va ko'rib chiqilishi kerak bo'lgan arizalar.

┌─[⏱] Ko'rib chiqish kutilmoqda─┐ ┌─[▭] To'lov kutilmoqda─┐ ┌─[✓] Yakuniy hujjat kutilmoqda─┐
│ 27                             │ │ 38                    │ │ 33                             │
└────────────────────────────────┘ └───────────────────────┘ └────────────────────────────────┘

┌ Xizmat turlari bo'yicha ─────────────────────────────────────────────────────────┐
│ Admin harakatini kutayotgan arizalar soni: ko'rib chiqish va yakuniy hujjat.     │
│ ┌Navbat────┐ ┌KazEPI────┐ ┌UzEPI─────┐ ┌Rossiya navbati┐                         │
│ │ 15       │ │ 6        │ │ 8        │ │ 8             │   (4 columns → 2 → 1)  │
│ │7 ko'rib chiqish · 8 yakunlash│ …                                               │
│ └──────────┘ …                                                                    │
└───────────────────────────────────────────────────────────────────────────────────┘
```

- Date line: weekday + day + month in the UI language, first letter capitalised, `primary` color, 13px/600. **Do not rely on `Intl` for Uzbek** (§15.2).
- Greeting by local hour: <12 "Xayrli tong", <18 "Xayrli kun", else "Xayrli kech", + admin name.
- Three tiles (amber / blue / green icon squares) = sums over all 8 types of `pending_review`, `waiting_payment`, `payment_approved`.
- Per-type cards: big number = `pending_review + payment_approved` (the two statuses that need an admin), primary color; grey when 0. Sub-line: "{n} ko'rib chiqish · {m} yakunlash". Whole card is a link to `/admin/services?type=<type>`.
- Data: `GET /admin/services/{type}/statistics` for each of the 8 types **in parallel** (use `allSettled`; one failure must not blank the page; show an error alert only if all fail). Skeletons in place of numbers while loading.
- **Live**: re-fetch when a real-time `service` event arrives (§12.5).

---

## 7. Page: Service requests (work queue)

Purpose: process **active** requests, one service type at a time. Finished requests are **not** shown here (they live in history).

### 7.1 Layout

```
┌ Navbat │ KazEPI │ UzEPI │ Rossiya navbati │ Sug'urta │ Kafolat │ Bakat │ Kazavtajuli ┐  type tabs
└──────────────────────────────────────────────────────────────────────────────────────┘
┌Barcha faol┐ ┌• Ko'rib chiqilmoqda┐ ┌• To'lov kutilmoqda┐ ┌• To'lov tasdiqlandi┐ ┌◷ Yakunlangan ┐
│ 6         │ │ 3                  │ │ 1                 │ │ 2                  │ │ 2            │
└───────────┘ └────────────────────┘ └───────────────────┘ └────────────────────┘ │Tarixga o'tish→│
                                                                                  └──────────────┘
┌─────────────────────────────────────────────────────────────────────────────────────┐
│ [📅 Sanadan – Sanagacha] [🔍 Haydovchi ismi, telefoni yoki #ID   ] [Tozalash]    (↻) │
├─────────────────────────────────────────────────────────────────────────────────────┤
│ ID    HAYDOVCHI          CHEGARA / VARIANT   XIZMAT SANASI    NARX      HOLAT   YUBORILGAN  › │
│ #1040 Rahimov Umidjon    Yallama             8-okt 2026       140 000 UZS [•Ko'rib…] 1-okt 15:20 › │
│       +998901234567      CMR siz             09:00 – 13:00                                      │
│ …                                                                                   │
├─────────────────────────────────────────────────────────────────────────────────────┤
│ Jami: 68 ta                                                   ‹ 1 2 3 4 ›            │
└─────────────────────────────────────────────────────────────────────────────────────┘
```

### 7.2 Type tabs
Segmented control with the 8 types in the order of §5.1. Default `queue`. Switching type resets status filter and page.

### 7.3 Status cards (they are the status filter)
- "Barcha faol" (= sum of the 3 active statuses) + one card per **active** status with its status-color dot.
- Click a card → filter by that status (click "Barcha faol" to clear). Selected card gets the colored border + ring.
- 5th card is a **link card** (dashed border, `surface-muted` background, muted number): "◷ Yakunlangan" = `approved + rejected + cancelled` for this type, with "Tarixga o'tish →" → `/admin/service-history?type=<type>`.
- Counts come from `GET /admin/services/{type}/statistics` (unaffected by search/date filters — they describe the type as a whole).

### 7.4 Toolbar
- Date range picker (filters by **service date**, `date_from`/`date_to`, format shown `DD.MM.YYYY`, sent `YYYY-MM-DD`) — applies on change.
- Search input "Haydovchi ismi, telefoni yoki #ID" — **search as you type**, debounced 350ms, also clearable. Backend matches driver name (contains, case-insensitive), phone digits (spaces, `+`, `-` ignored; ≥3 digits), or the request id (`#266` or `266`).
- "Tozalash" (reset) text button — visible only when any filter is active; clears search, dates and status.
- Refresh icon button (right-aligned), shows spinner while loading.
- There is **no "Apply" button** — every filter applies automatically.

### 7.5 Table columns

| Column | Content |
|---|---|
| ID | `#{id}` bold muted, tabular |
| Haydovchi | line 1: `driver.fio` or "Ismi kiritilmagan"; line 2: `driver.phone_number` or `ID {driver_id}` |
| Chegara / variant | line 1: `border_name` or "—"; line 2: translated `details.variant` (hidden if `default`) |
| Xizmat sanasi | line 1: service date (§15.1); line 2: `HH:mm – HH:mm` from `time_from`/`time_to` |
| Narx | `formatMoney(price, currency)` right-aligned bold; "—" when null |
| Holat | status tag (small) |
| Yuborilgan | `created_at` with time, muted |
| › | chevron |

Click anywhere on a row → open the drawer for that request (`?open=<id>`, pushed to history so Back closes it).

Pagination: 20 per page, "Jami: N ta" on the left, page buttons on the right, hidden when one page.

### 7.6 URL state
`/admin/services?type=kazepi&status=pending_review&search=jared&date_from=2026-10-01&date_to=2026-10-31&page=2&open=266`
- Read all of these on load; write them with *replace* (not push) when filters change; *push* only when opening the drawer.
- Unknown/invalid values fall back to defaults (`type=queue`, no status). A `status` that is not one of the 3 active statuses is ignored.

### 7.7 Data
`GET /admin/services/{type}?scope=active&status=&search=&date_from=&date_to=&page=&per_page=20` → `{ data: Service[], pagination }`.
Re-fetch list when type/status/page/search/dates change; re-fetch statistics only when the type changes, after an action, and on live events.

### 7.8 Empty copy
- No filters: "Arizalar topilmadi" / "Hozircha ishlov kutayotgan ariza yo'q. Yakunlanganlari tarixda."
- With filters: "Arizalar topilmadi" / "Filterlarni o'zgartirib ko'ring."

---

## 8. Page: Service history

Purpose: look up **finished** requests across all service types and judge outcomes.

### 8.1 Layout

```
┌[▤] Barcha yakunlangan ─┐ ┌[✓] Muvaffaqiyatli ───────┐ ┌[✕] Muvaffaqiyatsiz ─────────────────┐
│ 4                      │ │ 3                        │ │ 1                                     │
│                        │ │ 75% muvaffaqiyatli       │ │ Rad etildi: 1 · Bekor qilindi: 0      │
└────────────────────────┘ └──────────────────────────┘ └───────────────────────────────────────┘
┌──────────────────────────────────────────────────────────────────────────────────────────────┐
│ [🔍 Haydovchi ismi…] [Barcha xizmatlar ▾] [Har qanday natija ▾] [📅 Sanadan – Sanagacha] [Tozalash] (↻) │
├──────────────────────────────────────────────────────────────────────────────────────────────┤
│ ID   XIZMAT    HAYDOVCHI        NATIJA                       NARX      XIZMAT SANASI  YAKUNLANGAN  › │
│ #271 [KazEPI]  Vivian Hamill    [•Rad etildi]                32 000 UZS 4-okt 2026    1-okt 13:35  › │
│                +998290084720    CMR hujjatidagi yuk og'irligi…                                      │
└──────────────────────────────────────────────────────────────────────────────────────────────┘
```

### 8.2 Outcome cards (filter)
- Large cards (icon square 46px in its tone, label, big number, sub-line), 3 columns → stacked on mobile.
  - **Barcha yakunlangan** (primary tone) = approved + rejected + cancelled.
  - **Muvaffaqiyatli** (green) = approved; sub-line "{n}% muvaffaqiyatli" = round(approved / all × 100), 0 when no data.
  - **Muvaffaqiyatsiz** (red) = rejected + cancelled; sub-line "Rad etildi: x · Bekor qilindi: y".
- Click → `result=success` (status `approved`) / `result=failed` (status `rejected,cancelled`) / clear.
- Counts: `GET /admin/services/statistics?type=` (all types or the selected one).

### 8.3 Toolbar
Search (same as §7.4, debounced) · **Service type select** ("Barcha xizmatlar" + 8 types) · **Exact outcome select** ("Har qanday natija" + approved / rejected / cancelled; choosing one clears `result`, choosing a result card clears it) · date range (service date) · "Tozalash" when filtered · refresh.
Make the toolbar fit one line at 1440px: search flexible 180–280px, selects 165px, dates ≤240px.

### 8.4 Table
| Column | Content |
|---|---|
| ID | `#id` |
| Xizmat | small neutral chip with the type label (bordered, `surface-muted`) |
| Haydovchi | name + phone (two lines) |
| Natija | status tag; under it, for rejected requests, the `rejection_reason` single-line ellipsis (full text in `title` tooltip) |
| Narx | money |
| Xizmat sanasi | date |
| Yakunlangan | `completed_at` with time ("—" if null for very old records) |

Sorted by the backend newest-finished first. Row click → same drawer (it shows no action buttons for final requests).

### 8.5 Data & URL
`GET /admin/services?scope=finished&type=&status=&search=&date_from=&date_to=&page=&per_page=20`
URL: `/admin/service-history?type=queue&result=failed&status=&search=&date_from=&date_to=&page=&open=`.
Empty: no filters → "Tarix bo'sh" / "Hali birorta ariza yakunlanmagan."; with filters → "Arizalar topilmadi" / "Filterlarni o'zgartirib ko'ring."

---

## 9. Component: Request detail drawer

Right-side drawer, **560px** wide (full width < 600px), opened by `?open=<id>`; closing removes the param. Loads `GET /admin/services/{id}` (works for any type/status).

### 9.1 Structure (top → bottom)

```
┌───────────────────────────────────────────────┐
│ KAZEPI                                    [✕] │  eyebrow: type label, 12.5px/700 uppercase, primary
│ Ariza #266                                    │  22px/800
│ [•Ko'rib chiqilmoqda]  24-sen 2026 08:00      │  status tag + created_at
├───────────────────────────────────────────────┤
│ (alert) To'lov tasdiqlandi. Yakuniy hujjatni   │  only when payment_approved (green)
│ yuklab, arizani tasdiqlang.                    │
│ (alert) Rad etish sababi: …                    │  only when rejected (red)
│                                                │
│ ARIZA                                          │
│ Narx          32 000 UZS    Variant   Standart │  2-column fact grid (1 col on mobile)
│ Chegara posti Jibek Joli    Xizmat sanasi 29-sen 2026 · 09:00 – 13:00 │
│ To'langan …   Yakunlangan …  (only when set)   │
│ ───────────────────────────────────────────── │
│ HAYDOVCHI                                      │
│ (J) Jared Towne · ID 17          📞 +99814…    │  panel on surface-muted; phone is a tel: link
│ ───────────────────────────────────────────── │
│ HUJJATLAR (7)     [👁 Barcha rasmlarni ko'rish] [⤓ Hammasini yuklab olish] │
│ Ariza hujjatlari (2)                           │
│ [tile][tile][tile]                             │  §10.1
│ ┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄ │
│ Haydovchi hujjatlari (3)                       │
│ [tile][tile][tile]                             │
│ ───────────────────────────────────────────── │
│ HOLATLAR TARIXI                                │  timeline, newest first
│ ● To'lov tasdiqlandi — "Click orqali to'landi" │
│ ○ To'lov kutilmoqda                            │
├───────────────────────────────────────────────┤
│ [✓ Tasdiqlash] [⊘ Rad etish]     Bekor qilish  │  sticky action footer (only valid actions, §5.3)
└───────────────────────────────────────────────┘
```

- Price: `formatMoney(price, currency)` in display font 17px/700; null → "Narx belgilanmagan".
- Driver avatar: 40px gradient circle with the first letter of the name.
- **Timeline**: each entry = translated status label (bold) + optional `comment` + timestamp; the entry equal to the current status is filled, others hollow; colors: approved success, rejected danger, else primary.
- Loading: skeleton (8 rows). 404 → result block "Ariza topilmadi". Other errors → translated message.

### 9.2 Actions

Footer buttons appear only when valid (§5.3); none for final statuses. Order: primary action (Approve **or** Allow payment), then Reject (danger-soft), then Cancel (text button pushed to the right, muted).

| Action | UI | Request |
|---|---|---|
| Allow payment | Confirm dialog: title "To'lovga ruxsat berish", text "Haydovchiga to'lov qilish mumkinligi haqida xabar boradi. Davom etasizmi?" | `POST /admin/services/{type}/{id}/waiting-payment` |
| Approve | Dialog "Arizani tasdiqlash", text explains the file goes to the driver app; **drag-and-drop file zone** (one file, PDF or image, ≤ 10 MB, client-side size check with message "Fayl 10 MB dan katta bo'lmasin"); submit "Tasdiqlash va yuborish" disabled until a file is picked | `POST …/approve` multipart, field `document` |
| Reject | Dialog "Arizani rad etish", text "Sabab haydovchiga ko'rsatiladi…", **required** textarea (≤1000 chars, counter, 4 rows), red submit "Rad etish"; empty → inline error "Rad etish sababini yozing" | `POST …/reject` `{reason}` |
| Cancel | Dialog "Arizani bekor qilish", warning that it is irreversible, optional comment textarea, red submit | `POST …/cancel` `{reason?}` |

After any successful action:
1. Action responses **omit** `driver`, `documents`, `status_history` → **re-fetch** `GET /admin/services/{id}` to redraw the drawer.
2. Patch the row in the list and re-fetch the status counts.
3. Success toast (e.g. "Ariza tasdiqlandi, yakuniy hujjat haydovchiga yuborildi").
On a 422 (`invalid_transition`, `already_final` …) show the translated message and re-fetch the drawer (someone else may have changed it).

### 9.3 Live update
If a real-time `service` event for **this** request id arrives while the drawer is open (e.g. the driver just paid), re-fetch the drawer silently (skip while an action is in flight) — the status and the available buttons change in front of the admin.

---

## 10. Component: Document gallery & viewer

### 10.1 Gallery (inside the drawer)

Two groups:
1. **Ariza hujjatlari** — files the driver attached to this request (`documents` with `uploaded_by_type: "driver"`), then the admin's **final document** (`uploaded_by_type: "admin"`, green border, label "Yakuniy hujjat").
2. **Haydovchi hujjatlari** — the requesting driver's own **verification documents** (`driver_documents`: passport, driving licence, vehicle registration, company licence). Shown only if any exist; separated by a dashed divider. Group captions with counts are shown when group 2 exists.

**Tile** (grid `repeat(auto-fill, minmax(140px, 1fr))`, gap 12px):
- 4:3 media box (radius 12, 1px border, `surface-muted`): **image thumbnail** (object-fit cover) for images; a generic image/document icon otherwise; a spinner while the file loads.
- Bottom-left: format chip (`JPG`, `PNG`, `PDF` …) — dark translucent pill, white 10.5px/700.
- Top-right (driver documents only): verification status chip — green "Tasdiqlangan" / amber "Tekshirilmoqda" / red "Rad etilgan".
- Hover: border `primary` + focus ring, dark overlay with an eye icon.
- Under the box: document type label (13.5px/700) and file name (12px muted, ellipsis, full name in tooltip).
- Click → opens the viewer at that item.

Section header buttons: **"Barcha rasmlarni ko'rish"** (or "Hammasini ko'rish" when not all are images) → viewer at item 0; **"Hammasini yuklab olish"** (tooltip "{n} ta hujjat bitta ZIP faylda") → ZIP download (§10.4). No files at all → "Hujjat yuklanmagan".

Document type labels — request documents: `cmr` CMR, `invoice` Invoys, `packing_list` Qadoqlash varaqasi, `export_declaration` Eksport deklaratsiyasi, `tir` TIR karnet, `ct1` CT-1, `fito` Fitosanitar sertifikat, `obshiy_forma` Umumiy shakl, `forma_a` A shakli, `ikr` IKR, `conformity_certificate` Muvofiqlik sertifikati, `additional_document` Qo'shimcha hujjat, `other` Boshqa, `polis` Polis, `insurance_certificate` Sug'urta litsenziyasi, `final_document` Yakuniy hujjat. Driver documents: `passport` Pasport, `driving_license` Haydovchilik guvohnomasi, `tex_passport` Texpasport, `company_license` Kompaniya litsenziyasi. Unknown keys → show the raw key.

### 10.2 How files are fetched (important)
The `url` fields open without a token (see §18.5), so the simplest implementation can use them directly. The reference panel instead fetches each file through the token-protected file endpoints (§13.5) as a **Blob** — fetch each file with your HTTP client as a **Blob** (`responseType: 'blob'`), create an object URL (`URL.createObjectURL`) and use that. Cache by item key (`s<id>` for request files, `d<id>` for driver files) for the life of the drawer; **revoke all object URLs** when the drawer switches to another request or unmounts. Thumbnails: preload images only (not PDFs) when the drawer opens. Determine the kind from the response `Blob.type` (`image/*`, `application/pdf`) with a fallback to the file extension.

### 10.3 Viewer (full-screen lightbox)

```
┌──────────────────────────────────────────────────────────────────────────────┐
│ CMR  [Haydovchi hujjatlari] [Tasdiqlangan] [JPG] cmr_ef469a.jpg   (2 / 7)  ⊖ 100% ⊕ ↻ │ ↗ ⤓ │ ✕ │
├──────────────────────────────────────────────────────────────────────────────┤
│   (‹)                       [ image / PDF ]                            (›)   │
├──────────────────────────────────────────────────────────────────────────────┤
│        [thumb] [thumb] [▣thumb] [PDF] …    each with its type label under it │
└──────────────────────────────────────────────────────────────────────────────┘
```

- Overlay `rgba(6,10,22,.94)` + blur, above everything (incl. the drawer), teleported to `<body>`.
- **Header left**: the **document type** in 18px/700 white (the most important info: what am I looking at), then chips: "Haydovchi hujjatlari" (blue, driver files only), the badge (final document green / verification status), the format chip, the file name (muted, ellipsis). **Center/right**: counter pill "2 / 7"; for images: zoom out, zoom %, zoom in, rotate 90°; separator; open in new tab; download; separator; close.
- **Stage**: image contained (`max-width/height: 100%`, never overflowing — use a flex container with a definite height), soft shadow, radius 6; PDF in an `<iframe>` (≤1000px wide, white background); other types → icon + "Bu turdagi faylni oldindan ko'rib bo'lmaydi" + Download button. Loading → spinner + "Fayl yuklanmoqda…"; failure → "Faylni ochib bo'lmadi".
- **Zoom**: buttons ±25%, mouse wheel ±20% (images only, `preventDefault`), double-click toggles 200%/fit; range 25–500%; rotate in 90° steps; zoom/rotation reset when switching item.
- **Navigation**: round prev/next buttons (52px, translucent) at the stage edges; wraps around; bottom **thumbnail strip** (92×64 thumbs, active one 2px primary border, others 60% opacity, label under each) auto-scrolls the active thumb into view.
- **Keyboard** (capture phase, and stop propagation so the drawer underneath doesn't close): `Esc` close · `←/→` prev/next · `+`/`=`/`-` zoom · `R` rotate.
- **Preload** the current item and its neighbours (i−1, i+1) so arrows feel instant.
- Download = anchor with the object URL and `download=<file_name>`. Open in new tab = `window.open(objectURL)`.
- Mobile: hide file name, zoom %, separators; smaller nav buttons.

### 10.4 ZIP download
`GET /admin/services/{type}/{id}/documents/archive` → `application/zip` named `{type}-{id}-documents.zip`. Contents: `01-cmr-<name>.jpg`, `02-invoice-…` (request files incl. final document) and `driver/01-passport-…` (driver's documents). Fetch as Blob, take the filename from `Content-Disposition` (`filename*=UTF-8''…` or `filename="…"`), fall back to `{type}-{id}-documents.zip` (the header is not readable cross-origin unless CORS `exposed_headers` includes it). Button shows a spinner while preparing; 404 → "Hujjat yuklanmagan".

---

## 11. Page: Service prices

Purpose: manage the price options drivers choose from. Rows live in `service_prices` (one row per type + variant).

### 11.1 Layout

```
┌Variantlar┐ ┌Faol─┐ ┌O'chirilgan┐        [🔍 Nomi yoki kodi] [☑ O'chirilganlarni ko'rsatish] (↻) [+ Variant qo'shish]
│ 10       │ │ 10  │ │ 0         │
└──────────┘ └─────┘ └───────────┘
(warning alert) Ba'zi xizmatlarda faol narx yo'q — Bakat: haydovchilar … narxsiz to'lay olmaydi.
┌ Navbat                    [+ Variant] ┐  ┌ KazEPI                    [+ Variant] ┐
│ 2 ta faol, jami 2                     │  │ 1 ta faol, jami 1                     │
├───────────────────────────────────────┤  ├───────────────────────────────────────┤
│ (0) Navbat — CMR bilan  130 000 UZS 29-sen 2026 [◉] ✎ │ …
│     with_cmr                          │
│ (1) Navbat — CMR siz    140 000 UZS …               │
└───────────────────────────────────────┘
```
- Cards per service type in a 2-column grid (1 column < 1100px), in the order of §5.1, including types with no rows ("Bu xizmat uchun narx hali qo'shilmagan").
- Row: order badge (24px square, `sort_order`), **title in the admin's UI language** (§18 quirk!) + monospace code chip `with_cmr` and "· {n} ta tarjima yo'q" when some of the 4 titles are missing, price (display font 15px/700), updated date, **active switch** (instant, tooltip "Faol: haydovchilar ko'radi" / "O'chirilgan: haydovchilar ko'rmaydi"), edit icon button.
- Inactive rows: muted + strikethrough title and price.
- Warning alert when any type has **no active** price.
- Read-only notice when the admin lacks `service-pricing.update`: hide add/edit, disable switches.
- Search filters by title (current language) or code, client-side.

### 11.2 Add / edit dialog (620px)
- **Xizmat turi** select + **Variant kodi** input (monospace) — both **disabled when editing** with hint "Xizmat turi va variant kodini o'zgartirib bo'lmaydi: eski arizalar shu kodga bog'langan."
- When creating, the code is **auto-suggested** from the Uzbek title (lowercase, apostrophes removed, non `[a-z0-9]` → `_`, trimmed, ≤32) until the admin edits it manually.
- Client validation: code required, `^[a-z0-9_]+$`, ≤32, **unique within the type** (check against loaded rows); `title.uz` required; price required number.
- **Nomlar**: 4 inputs (O'zbekcha* / Ўзбекча / Русский / English), 2-column grid.
- **Narx**: number input (min 0, step 1000, 2 decimals) · **Valyuta** select (from `GET /lookup/currencies`, default UZS; option shows code bold + name muted) · **Tartib** number (default = max sort_order of the type + 1).
- **Faol** switch panel with explanation.
- Live preview line: "Haydovchi ko'radi: **Navbat — tezkor** — **250 000 UZS**".
- Save → `POST /admin/service-prices` or `PUT /admin/service-prices/{id}`; on success replace/insert the row, toast. Server field errors map to the matching inputs (`title.uz` etc.).
- There is **no delete** — deactivate instead.

---

## 12. Real-time notifications

### 12.1 Backend facts
- On **request submitted** (`admin_service_submitted`) and **request paid** (`admin_service_paid`) — plus driver verification and trip declarations — the backend stores a notification for **every** staff admin (roles `admin`, `superadmin`) and broadcasts on **Pusher**:
  - channel `private-recipient.admin.{adminId}`
  - `.recipient.push.notification` → `{ data: [{service: type, count}], unread_count }` (badge)
  - `.model.status.updated` → `{ model_type: "service", model_id: 266, status: "admin_service_submitted" }` (what changed)
- Events carry **no text**. Fetch the list to get title/message.
- Private channel auth: `POST /api/broadcasting/auth` with the admin bearer token (`socket_id`, `channel_name` form fields).
- Frontend config: `PUSHER_APP_KEY` and `PUSHER_APP_CLUSTER` (`ap2`) — same values as the backend `.env`; keep them in your env file, never hard-code. Note the event names start with a **dot** in Echo.

### 12.2 Connection & store
- Connect after login (and on app start when a session exists); disconnect on logout.
- Authorise through **your own HTTP client** (custom authorizer) so the token and base URL are the same as for every API call — do not hard-code `authEndpoint` hosts.
- Keep a small store: `unread` (number), `latest` (first page, max 15), `connection` (`off | connecting | connected | unavailable` from Pusher `state_change`), `lastEvent` (`{model_type, model_id, status, at}`).
- On `.recipient.push.notification` → `unread = unread_count`.
- On `.model.status.updated` → set `lastEvent`, re-fetch list + unread count, and for every **new, unread** notification not seen before in this tab → show a toast.

### 12.3 Bell (top bar)
- 36px round button; red count badge top-right (`99+`), 7px green dot bottom-right when connected.
- Popover (400px, radius 14, no padding): header "Bildirishnomalar" + connection status line (colored dot + "Jonli" / "Ulanmoqda…" / "Real-time ulanmadi") + "✓ Hammasini o'qildi" (when unread). List of latest 15: tone icon square (blue = submitted, green = paid, amber = other), title (13.5px/600), message (2-line clamp), relative time; unread rows tinted `primary-weak` with a blue dot. Footer link "Hammasini ko'rish →" → notifications page. Empty: bell icon + "Hozircha bildirishnoma yo'q".
- Clicking an item: mark it read (optimistic), close popover, **navigate to its target** (§12.6).

### 12.4 Toasts
Top-right, offset below the top bar (~76px), 9s, clickable (cursor pointer): title + message; `success` style for "paid", `info` for others. Click → mark read + navigate to target + close.

### 12.5 Live refresh of pages
When `lastEvent.model_type === 'service'`, debounce 400ms (bursts collapse into one call) and re-fetch: dashboard numbers, work-queue list + counts, history list + counts, and the open drawer if it shows that request (§9.3). Notifications page re-fetches page 1.

### 12.6 Notification → target
- `notifiable_type: "service"` → fetch `GET /admin/services/{notifiable_id}`; if its status is final open **history**, otherwise the **work queue**, in both cases with `?type=<type>&open=<id>` (so the right tab is selected and the drawer opens).
- `driver` → driver verification page; `trip_declaration` → trip declarations page (other modules; route to their pages or a "coming soon" page).

### 12.7 Notifications page
- Header: segmented tabs **Hammasi / Servislar / Haydovchilar / Reys e'lonlari** (backend `?filter=` = notifiable type: none / `service` / `driver` / `trip_declaration`), connection indicator, refresh, "Hammasini o'qildi" (on a tab: "Bu bo'limni o'qildi" — sends the same filter).
- Card list grouped by day (captions "BUGUN", "KECHA", or a date): 40px tone icon, title, relative time (exact time in tooltip), message; unread rows tinted with a 6px blue dot on the left; hover reveals "mark read" (✓) and "open" (›) icon buttons; row click = open target. Line above the list: "Bu sahifada {n} ta o'qilmagan".
- Pagination 20 per page (backend fixed). Empty: icon in a 64px rounded square, "Hozircha bildirishnoma yo'q", "Yangi arizalar va to'lovlar shu yerda paydo bo'ladi."

---

## 13. API reference

Base `{API_URL}/api`, headers `Authorization: Bearer <admin token>`, `Accept: application/json`. Most responses use the envelope `{ success, message, data }`; exceptions are marked **no envelope**.

### 13.1 Requests list
`GET /admin/services/{type}` and `GET /admin/services` (all types, optional `type`)

| Param | Values |
|---|---|
| `scope` | `active` (pending_review, waiting_payment, payment_approved) · `finished` (approved, rejected, cancelled; sorted newest-finished first) |
| `status` | one status or comma list `rejected,cancelled`; unknown → 422 |
| `search` | driver name / phone digits / `#id` |
| `date_from`, `date_to` | `YYYY-MM-DD`, on `service_date` |
| `driver_id`, `page`, `per_page` (default 20, max 100) | |

Response: `{ success, message, data: Service[], pagination: { current_page, last_page, per_page, total, from, to, links } }`. List items include `driver` but **not** `documents`/`status_history`.

### 13.2 Statistics
`GET /admin/services/{type}/statistics` and `GET /admin/services/statistics?type=` → `data: { "<status>": count }` (statuses with 0 are **absent**; an empty result may come as `[]` — treat as `{}`).

### 13.3 Detail
`GET /admin/services/{id}` (preferred, any type) or `GET /admin/services/{type}/{id}` → `data: Service` with `driver`, `documents`, `driver_documents`, `status_history`.

### 13.4 Actions
`POST /admin/services/{type}/{id}/waiting-payment` · `/approve` (multipart `document`, ≤10 MB) · `/reject` `{reason}` (required, ≤1000) · `/cancel` `{reason?}`. Response `data: Service` **without** driver/documents/history.

### 13.5 Files
- `GET /admin/services/{type}/{id}/documents/{documentId}` — request file, inline.
- `GET /admin/services/{type}/{id}/driver-documents/{fileId}` — the driver's verification file, inline; only files of this request's driver (else 404).
- `GET /admin/services/{type}/{id}/documents/archive` — everything as ZIP; 404 when nothing exists.

### 13.6 Prices
- `GET /admin/service-prices?service_type=&is_active=` (`service-pricing.view`)
- `POST /admin/service-prices` `{service_type, variant, title:{uz, uz_cyrillic?, ru?, en?}, price, currency_id?, is_active?, sort_order?}` (`service-pricing.update`)
- `PUT /admin/service-prices/{id}` any of `{title, price, currency_id, is_active, sort_order}` — titles are **merged**; `service_type`/`variant` prohibited.
- `GET /lookup/currencies` — **no envelope**: `[{id, code, symbol, name, name_en, name_ru}]`.

### 13.7 Notifications (**no envelope**)
- `GET /admin/notifications?page=&filter=` → Laravel paginator `{ current_page, data: AppNotification[], last_page, per_page (20), total, … }`
- `GET /admin/notifications/undercount` → `{ status: true, data: [{service, count}], total }`
- `PUT /admin/notifications/{id}` (mark read) · `POST /admin/notifications/mark-all-as-read?filter=` · `GET /admin/notifications/{id}` (also marks read).

### 13.8 Auth
`POST /admin/login {email, password}` → **no envelope**: `{ token, admin: { id, name, email, roles: [{ name, permissions: [{ name }] }] } }`. Wrong password → 422 `errors.email[0] = "auth.invalid_credentials"`. Any 401 later → drop the session and go to login with `?redirect=<current path>`.

### 13.9 Errors
- `ApiException`: `{ success: false, message: { key, params } }` — translate `key`.
- Validation: `{ message, errors: { field: [keyOrText] } }` — show under the field.
- Plain: `{ success: false, message: "Service not found" }`.
- 5xx → generic "Serverda xatolik. Birozdan so'ng urinib ko'ring". Network → "Server bilan bog'lanib bo'lmadi".

| Key | Status | Show |
|---|---|---|
| `response.service.invalid_transition` | 422 | "Bu amalni hozir bajarib bo'lmaydi" + refresh the drawer |
| `response.service.already_final` | 422 | "Ariza allaqachon yakunlangan" |
| `response.service.skips_waiting_payment` | 422 | never offer that button (§5.3) |
| `Service not found` | 404 | "Ariza topilmadi" |

---

## 14. TypeScript types

```ts
export type ServiceType = 'queue' | 'kazepi' | 'uzepi' | 'russia_queue' | 'insurance' | 'guarantee' | 'bakat' | 'kazavtajuli'
export type ServiceStatus = 'pending_review' | 'waiting_payment' | 'payment_approved' | 'approved' | 'rejected' | 'cancelled'
export const ACTIVE_STATUSES: ServiceStatus[] = ['pending_review', 'waiting_payment', 'payment_approved']
export const FINAL_STATUSES: ServiceStatus[] = ['approved', 'rejected', 'cancelled']
export const PAYS_RIGHT_AWAY: ServiceType[] = ['russia_queue', 'insurance']

export interface ServiceDocument {
  id: number
  document_type: string                 // cmr, invoice, …, final_document
  uploaded_by_type: 'driver' | 'admin'
  file_name: string
  status: string
  url: string                          // opens without a token: driver upload = 60-min signed link, final document = public link
  created_at: string
}

export interface DriverDocument {        // the requesting driver's verification files (detail only)
  id: number
  type: 'passport' | 'driving_license' | 'tex_passport' | 'company_license' | string
  file_name: string
  status: 'pending' | 'approved' | 'rejected' | string
  comment: string | null
  mime_type: string | null
  url: string                          // public storage link, opens without a token
  created_at: string
}

export interface ServiceStatusChange {
  id: number
  from_status: ServiceStatus | null
  to_status: ServiceStatus
  to_status_label: string
  comment: string | null                 // e.g. "Click orqali to'landi", rejection reason
  changed_by: number | null
  created_at: string
}

export interface Service {
  id: number
  driver_id: number
  driver?: { id: number; fio: string | null; phone_number: string } | null   // list + detail
  type: ServiceType
  type_label: string
  status: ServiceStatus
  status_label: string
  border_name: string | null
  service_date: string | null            // YYYY-MM-DD
  time_from: string | null               // HH:mm[:ss]
  time_to: string | null
  price: string | null                   // "130000.00"
  currency: string | null                // "UZS"
  details: { variant?: string; has_cmr?: boolean | string; country?: string } | null
  rejection_reason: string | null
  reviewed_at: string | null
  paid_at: string | null
  completed_at: string | null            // set for approved, rejected, cancelled
  documents?: ServiceDocument[]          // detail only
  driver_documents?: DriverDocument[]    // detail only
  status_history?: ServiceStatusChange[] // detail only
  created_at: string
}

export type ServiceStatistics = Partial<Record<ServiceStatus, number>>

export interface ServicePrice {
  id: number
  service_type: ServiceType
  variant: string
  title: string                          // server-localised — see §18
  titles: Partial<Record<'uz' | 'uz_cyrillic' | 'ru' | 'en', string>>
  price: string
  currency: string | null
  currency_id: number | null
  is_active: boolean
  sort_order: number
  updated_at: string
}

export interface AppNotification {
  id: number
  title: string
  message: string
  type: string                           // admin_service_submitted | admin_service_paid | …
  notifiable_type: string                // service | driver | trip_declaration
  notifiable_id: number
  is_read: boolean
  read_at: string | null
  created_at: string
}

/** What an admin may do now (mirror of the backend rules). */
export const serviceActions = (s: Service) => ({
  waitingPayment: s.status === 'pending_review' && !PAYS_RIGHT_AWAY.includes(s.type),
  approve: s.status === 'payment_approved',
  reject: s.status === 'pending_review' || s.status === 'waiting_payment',
  cancel: !FINAL_STATUSES.includes(s.status),
})
```

---

## 15. Formatting rules

### 15.1 Dates & times
- Short date: `6-okt 2026` (Uzbek: day + `-` + first 3 letters of the month + year); with time `6-okt 2026 14:05`. Russian/English via `Intl` (`6 окт. 2026 г.`, `Oct 6, 2026`).
- Long day (dashboard): `seshanba, 6-oktabr` → render with the first letter capitalised via CSS `::first-letter` (not `text-transform: capitalize`, which would capitalise the month too).
- Time window: `09:00 – 13:00` (cut seconds, en dash with spaces).
- Relative (notifications): `hozirgina` (<1 min), `{n} daqiqa oldin` (<1 h), `{n} soat oldin` (<6 h), `bugun 14:05`, `kecha 14:05`, else short date with time.
- Backend timestamps can be `2026-10-06 14:05:00` (space) or ISO — replace the space with `T` before parsing.

### 15.2 Uzbek month/weekday names (do not trust `Intl` for `uz` — Chrome prints "M10 6, Tue")
- Latin months: yanvar, fevral, mart, aprel, may, iyun, iyul, avgust, sentabr, oktabr, noyabr, dekabr. Weekdays (Sun→Sat): yakshanba, dushanba, seshanba, chorshanba, payshanba, juma, shanba.
- Cyrillic months: январ, феврал, март, апрел, май, июн, июл, август, сентабр, октабр, ноябр, декабр. Weekdays: якшанба, душанба, сешанба, чоршанба, пайшанба, жума, шанба.

### 15.3 Money
`130 000 UZS` — thousands separated by a (non-breaking) space, up to 2 decimals, no trailing `.00`, currency code after a space. Null → `—`.

### 15.4 Phone
Show as stored (`+998901234567`); make it a `tel:` link in the drawer.

---

## 16. Copy & i18n

UI languages: `uz` (default), `uz_cyrillic`, `ru`, `en`; switcher in the top bar (chip "🌐 UZ ▾", menu O'zbekcha / Ўзбекча / Русский / English); choice saved locally; send `Accept-Language` with API calls. Component-library locale: Uzbek Latin, Russian, English (Cyrillic Uzbek falls back to Latin for built-in widgets).

Key Uzbek (Latin) copy — translate the rest consistently:

| Context | Text |
|---|---|
| Sidebar | Bosh sahifa · Servis arizalari · Servislar tarixi · Servis narxlari · Bildirishnomalar · Menyuni yig'ish · Tez orada |
| Statuses | Ko'rib chiqilmoqda · To'lov kutilmoqda · To'lov tasdiqlandi · Tasdiqlandi · Rad etildi · Bekor qilindi |
| Types | Navbat · KazEPI · UzEPI · Rossiya navbati · Sug'urta · Kafolat · Bakat · Kazavtajuli |
| Variants | Standart · CMR bilan · CMR siz · Qozog'iston · Rossiya |
| Dashboard | Xayrli tong/kun/kech, {name} · Bugungi ishlar va ko'rib chiqilishi kerak bo'lgan arizalar. · Servis arizalariga o'tish · Ko'rib chiqish kutilmoqda · To'lov kutilmoqda · Yakuniy hujjat kutilmoqda · Xizmat turlari bo'yicha · {n} ko'rib chiqish · {n} yakunlash |
| Work queue | Barcha faol · Yakunlangan · Tarixga o'tish · Haydovchi ismi, telefoni yoki #ID · Sanadan · Sanagacha · Tozalash · Jami: {n} ta |
| Columns | ID · Haydovchi · Chegara / variant · Xizmat sanasi · Narx · Holat · Yuborilgan · Xizmat · Natija · Yakunlangan |
| History | Barcha yakunlangan · Muvaffaqiyatli · Muvaffaqiyatsiz · {n}% muvaffaqiyatli · Barcha xizmatlar · Har qanday natija · Tarix bo'sh |
| Drawer | Ariza #{id} · Ariza · Haydovchi · Hujjatlar · Holatlar tarixi · Narx · Variant · Chegara posti · To'langan · Yakunlangan · Narx belgilanmagan · Ismi kiritilmagan · Rad etish sababi · To'lov tasdiqlandi. Yakuniy hujjatni yuklab, arizani tasdiqlang. |
| Actions | To'lovga ruxsat berish · Tasdiqlash · Rad etish · Bekor qilish · Tasdiqlash va yuborish |
| Documents | Ariza hujjatlari · Haydovchi hujjatlari · Yakuniy hujjat · Barcha rasmlarni ko'rish · Hammasini ko'rish · Hammasini yuklab olish · {n} ta hujjat bitta ZIP faylda · Hujjat yuklanmagan · Tasdiqlangan · Tekshirilmoqda · Rad etilgan |
| Viewer | Kattalashtirish (+) · Kichiklashtirish (−) · Burish (R) · Yangi oynada ochish · Yuklab olish · Oldingisi (←) · Keyingisi (→) · Fayl yuklanmoqda… · Faylni ochib bo'lmadi |
| Prices | Variant qo'shish · Variantlar · Faol · O'chirilgan · O'chirilganlarni ko'rsatish · Nomi yoki kodi · {active} ta faol, jami {total} · Yangi narx varianti · Narxni tahrirlash · Variant kodi · Nomlar · Valyuta · Tartib · Haydovchi ko'radi |
| Notifications | Bildirishnomalar · Jonli · Ulanmoqda… · Real-time ulanmadi · Hammasini o'qildi · Bu bo'limni o'qildi · Hammasini ko'rish · Hozircha bildirishnoma yo'q · Bugun · Kecha · hozirgina · {n} daqiqa oldin |
| Errors | Noma'lum xatolik yuz berdi · Server bilan bog'lanib bo'lmadi. Internetni tekshiring · Serverda xatolik. Birozdan so'ng urinib ko'ring |

Backend message keys you will see and must translate: `auth.invalid_credentials`, `response.service.*` (§13.9), `validation.*` (carrier forms). Unknown keys → show as-is rather than crash.

---

## 17. Permissions

The login response contains `admin.roles[].permissions[].name`. An admin **can** do X when any role has permission X, **or** a role is named `super_admin` (backend bypass). Note the seeded super role is called `superadmin` and has every permission attached explicitly, so it passes through the normal check.

| Permission | Effect in this module |
|---|---|
| `service-pricing.view` | "Servis narxlari" sidebar item + page (route guard redirects to dashboard without it) |
| `service-pricing.update` | add/edit/toggle prices (otherwise read-only notice) |

Service requests, history and notifications need no extra permission (any admin).

---

## 18. Backend quirks you must handle

1. **Admin login & notification endpoints have no `{success,data}` envelope** (§13.7–§13.8); `/lookup/currencies` neither.
2. **Price `title` is localised by the server's own locale (often English) for admins.** Display `titles[currentUiLocale] || titles.uz || title`.
3. **Statistics omit zero statuses** and may return `[]` when empty.
4. **Action responses lack relations** → re-fetch the detail after every action.
5. **Document links open without a token.** `documents[].url` is a 60-minute signed link for driver uploads and a public storage link for the final document; `driver_documents[].url` is a public storage link. You may put them straight into `<img src>` / an `<iframe>`. If a link has expired (403), re-fetch the detail — every response carries fresh links. The token-protected file endpoints (§13.5) still exist and are what the reference panel uses for its Blob cache.
6. **`Content-Disposition` is not readable cross-origin** unless the backend exposes it; always have a filename fallback.
7. **Legacy statuses**: some very old requests may contain `payment_uploaded` / `payment_rejected` in their status history (removed flow). The backend currently answers **500** for such a detail. Show the generic server error gracefully (drawer error state), never a blank drawer. (Backend fix pending.)
8. **Real-time events carry no text** → re-fetch the notification list to build toasts.
9. Search needs ≥3 digits to match phone numbers (shorter digit strings still match the request id).

---

## 19. Acceptance checklist

**Shell**
- [ ] Sidebar groups, active indicator bar, collapsed mode with tooltips (persisted), mobile off-canvas with scrim.
- [ ] Not-built items dimmed with dot + "Tez orada" tooltip; permission-hidden items gone.
- [ ] Top bar: title, bell, theme, language, profile menu with logout; tab title shows `(N)`.
- [ ] Light/dark both polished; 4 languages; no layout break at 360px.

**Work queue & history**
- [ ] Type tabs; status cards = filter; "Yakunlangan → Tarixga o'tish" card.
- [ ] Debounced search (name/phone/#id), date range, reset, refresh; no Apply button.
- [ ] Table columns/two-line cells exactly as specified; row click opens drawer; pagination.
- [ ] Only active statuses in the queue, only finished in history; history outcome cards with success rate; type + exact-outcome selects.
- [ ] All state in the URL; deep link `?type=…&open=…` reproduces the view.
- [ ] Skeleton / empty (two variants) / error / refreshing states.

**Drawer**
- [ ] Sections in order; alerts for payment_approved and rejected; timeline newest first.
- [ ] Only valid actions (§5.3); confirm/upload/reason dialogs with validation; re-fetch after action; list & counts updated.
- [ ] Live refresh when this request changes.

**Documents**
- [ ] Two groups (request + driver), tiles with thumbnails, format chip, driver verification chip, final document highlighted.
- [ ] Files fetched with token as Blobs; object URLs revoked.
- [ ] Viewer: type label prominent, badges, counter, zoom/rotate/wheel/double-click, prev/next, thumbnail strip, keyboard (Esc doesn't close the drawer), PDF inline, fallback for other types, preloading neighbours.
- [ ] ZIP download with filename fallback and spinner.

**Prices**
- [ ] Grouped cards incl. empty types; localised titles; code chip; missing-translation hint; inline active switch; strikethrough inactive.
- [ ] No-active-price warning; read-only mode without update permission.
- [ ] Dialog: locked type/code on edit, code auto-suggest, uniqueness check, 4 titles, currency, order, active, preview.

**Real-time**
- [ ] Echo/Pusher with custom authorizer through the app's HTTP client; keys from env.
- [ ] Bell badge, green live dot, popover list, mark one/all read, "see all".
- [ ] Toasts for new notifications (once per tab), click → correct page + drawer.
- [ ] Pages refresh on service events (debounced); notifications page with tabs, day groups, pagination.
