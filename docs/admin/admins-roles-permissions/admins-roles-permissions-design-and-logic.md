# Admin Panel: Admins, Roles & Permissions — Design & Logic Specification

> **Who this is for.** The frontend team building the **IziDriver admin panel** in their own codebase, and its AI assistant (e.g. Claude). Hand this file to the assistant and ask it to implement the module. It describes the screens, every state, the copy, the behaviour and the exact backend contracts, so the result matches the reference implementation while using **your own design system, colors and component library**.
>
> **Reference implementation.** `frontend/` folder of the `izidriver-api` repo, branch `frontend` — `views/admin/AdminsView.vue`, `views/admin/RolesView.vue`, `components/access/*`, `utils/access.ts`, `api/access.ts`. Stack there: Vue 3 + TypeScript + Element Plus + Pinia + vue-i18n. Nothing below depends on that stack.
>
> **Backend contracts** were checked against branch `feature/cargo-logistics` (2026-10-07), including the protections added in commits `dbdf9b7` and `b2683b8`.
>
> **Shared foundations** (design tokens, app shell, sidebar, top bar, formatting, i18n setup, light/dark theme) are specified in `docs/admin/services/admin-services-design-and-logic.md` §3, §4, §15, §16. This file only adds what is specific to admins, roles and permissions. Read that file's §1 ("How to use this document") first — the same rules apply: keep behaviour, adapt the look, never invent API fields, design every state, keep state in the URL, four languages, both themes.

---

## Table of contents

1. [Concepts](#1-concepts)
2. [Sitemap & permissions](#2-sitemap--permissions)
3. [Page: Admins](#3-page-admins)
4. [Dialog: Add / edit admin](#4-dialog-add--edit-admin)
5. [Page: Roles & permissions](#5-page-roles--permissions)
6. [Component: Permission matrix](#6-component-permission-matrix)
7. [Dialog: Add / rename role](#7-dialog-add--rename-role)
8. [Keeping the signed-in admin's permissions fresh](#8-keeping-the-signed-in-admins-permissions-fresh)
9. [API reference](#9-api-reference)
10. [TypeScript types](#10-typescript-types)
11. [Permission catalogue & labels](#11-permission-catalogue--labels)
12. [Copy & i18n](#12-copy--i18n)
13. [Backend quirks you must handle](#13-backend-quirks-you-must-handle)
14. [Acceptance checklist](#14-acceptance-checklist)

---

## 1. Concepts

The backend uses **Spatie laravel-permission**.

- **Guard** — which kind of account a role/permission belongs to. Two guards have roles: `admin` (panel admins) and `carrier` (carrier company staff). Drivers have **no** role system.
- **Permission** — a capability named `resource.action`, e.g. `driver.view`, `kazepi.approve`, `role.permissions.assign`. Permissions are created by backend seeders (not from the UI).
- **Role** — a named set of permissions within one guard, e.g. `superadmin`, `admin`, `user`, or custom ones like `operator`. **Role names are unique across all guards.**
- **Admin** — a panel account with exactly **one** role (the API assigns one role per admin).
- **Super admin** — the role `superadmin` (guard `admin`) holds every permission explicitly; a role literally named `super_admin` (guard `admin`) bypasses every permission check on the backend. Either way the panel must **always keep at least one super admin**, and the super role itself must never be renamed or deleted. These rules apply **only to the `admin` guard** — a carrier role may use the same name with no special meaning.

How an admin's access is decided (mirror this exactly on the client):

```
can(permission) = admin has a role named "super_admin"
               OR any of the admin's roles has that permission
```

The login response (and the profile endpoint) returns `admin.roles[].permissions[].name`; compute `can()` from that.

---

## 2. Sitemap & permissions

| Route (reference) | Page | Sidebar item (group "TIZIM") | Needs |
|---|---|---|---|
| `/admin/admins` | Admins | Adminlar | `admin.view` |
| `/admin/roles` | Roles & permissions | Rollar va ruxsatlar | `role.view` |

- Hide each sidebar item when the admin lacks its permission; guard the route too (redirect to the dashboard).
- Inside the pages, every action is gated separately:

| Action | Permission |
|---|---|
| Add admin | `admin.create` |
| Edit admin | `admin.update` |
| Delete admin | `admin.delete` |
| Load the role list (needed for the role select) | `role.view` |
| Create role | `role.create` |
| Rename role, save a role's permissions | `role.update` |
| Delete role | `role.delete` |
| Load the full permission list (matrix) | `permission.view` |

Hide buttons the admin cannot use (or show them disabled with a tooltip where hiding would be confusing — see each section).

---

## 3. Page: Admins

Purpose: see who can sign in to the panel and with which role; add, edit and remove admins safely.

### 3.1 Layout

```
 1  ta admin                              [🔍 Ism yoki email        ] (↻) [+ Admin qo'shish]
┌───────────────────────────────────────────────────────────────────────────────────────┐
│ ADMIN                          ROL              TELEGRAM      QO'SHILGAN              │
├───────────────────────────────────────────────────────────────────────────────────────┤
│ (A) Admin  [Siz]               [Super admin]    Ulanmagan     28-avg 2026     ✎  🗑(dim)│
│     admin@izidriver.uz                                                                │
│ (OP) Operator One              [Admin]          Ulangan       2-okt 2026      ✎  🗑    │
│      op@izidriver.uz                                                                  │
├───────────────────────────────────────────────────────────────────────────────────────┤
│ Jami: 24 ta                                                     ‹ 1 2 ›               │
└───────────────────────────────────────────────────────────────────────────────────────┘
```

### 3.2 Header
- Left: total count — big number (display font 26px/800) + muted label "ta admin".
- Right: search input "Ism yoki email" (260px; full width on mobile), refresh icon button (spinner while loading), primary **"Admin qo'shish"** (only with `admin.create`).
- **Search is client-side** on the loaded page (the backend list has no search). When a search is active and nothing matches, the empty state says so and adds "Qidiruv faqat shu sahifadagi adminlar ichida ishlaydi."

### 3.3 Table
Card with hairline borders; header row on `surface-muted`, uppercase 12px/700 labels.

| Column | Content |
|---|---|
| Admin | 38px gradient circle with initials (first letters of the first two words of the name, uppercase); bold name; if it is the signed-in admin, a small pill **"Siz"** (primary-weak background, primary text, 11px/700); email underneath (12.5px muted) |
| Rol | role tag(s) — see §3.4; "Rol berilmagan" (muted) when empty |
| Telegram | "Ulangan" (green, 600) when `telegram_id` is set, else "Ulanmagan" (soft) |
| Qo'shilgan | `created_at` as a short date (`28-avg 2026`) |
| (actions) | right-aligned round text icon buttons: ✎ edit (`admin.update`), 🗑 delete (`admin.delete`, red) |

Pagination: 20 per page (backend fixed); "Jami: N ta" left, page buttons right; hidden when one page. Page number lives in the URL (`?page=2`).

### 3.4 Role tag colors
Pill, 12px/600, text in the tone color, background the same color at ~12%:

| Role | Tone | Light | Dark |
|---|---|---|---|
| `superadmin` / `super_admin` | violet | `#7c3aed` | `#a78bfa` |
| `admin` | blue | `#3a6ff8` | `#7da0fa` |
| `user` | slate | `#64748b` | `#94a3b8` |
| any custom role | teal | `#0d9488` | `#2dd4bf` |

Label via the role-name translation table (§12); unknown custom roles show their raw name.

### 3.5 Delete rules (UI + backend)
The delete button is **disabled with an explanatory tooltip** (not hidden) when:
- the row is the signed-in admin → "O'zingizni o'chira olmaysiz";
- the row is the **last super admin** (only check this on the client when everything fits on one page) → "Oxirgi super adminni o'chirib bo'lmaydi".

The backend enforces both anyway (422, §9.6) — translate and toast its message if it ever comes back.

Otherwise clicking opens a confirm dialog: title "Adminni o'chirish", text "{name} tizimga kira olmay qoladi. Bu amalni qaytarib bo'lmaydi.", red confirm "O'chirish", cancel "Bekor qilish". After success: toast "Admin o'chirildi"; if it was the only row on a later page go back one page, else reload.

### 3.6 States
Skeleton/spinner on first load · table overlay spinner on refresh · empty "Hozircha admin yo'q" · error alert above the table (403 → "Bu bo'limni ko'rish uchun huquqingiz yo'q.").

---

## 4. Dialog: Add / edit admin

Centered dialog, 520px (full width − 24px on phones). Title "Yangi admin" / "Adminni tahrirlash".

```
Ism *           [👤 ______________________]
Email *         [✉ ______________________]
Rol *           [ Admin                 ▾]
┌──────────────────────────────────────────────┐   (edit only)
│ Parolni o'zgartirish                    [○ ] │
│ O'chiq tursa, parol o'zgarmaydi.             │
└──────────────────────────────────────────────┘
Parol *         [🔒 ______________ 👁]  ▂▂▂▂ Yaxshi     (create, or edit with the switch on)
Parolni takrorlang * [🔒 ______________ 👁]
                                   [Bekor qilish] [Qo'shish | Saqlash]
```

- **Role select**: every role of the `admin` guard from `GET /admin/roles?guard_name=admin` (any of them is accepted on create **and** update). Labels translated (§12). If the admin lacks `role.view`, fall back to the seeded `superadmin`, `admin`, `user`. Default on create: `admin`.
- **Password**: required on create; on edit hidden behind the "Parolni o'zgartirish" switch (off by default — nothing about the password is sent). Rules: min **8** characters, confirmation must match. Show a 4-segment strength meter (weak/fair/good/strong) under the field — it is a hint only.
- **Validation (client)**: name required; email required + valid; role required; password rules as above. Email is trimmed and lower-cased before sending.
- **Server errors**: map `errors.name|email|role|password` under the matching inputs (Laravel's messages arrive in English; showing them is acceptable). 422 `ApiException` keys (e.g. `response.admin.last_super_admin`) → translated toast. 5xx → "Saqlab bo'lmadi. Tanlangan rol mavjudligini tekshiring."
- **Submit**: create → `POST /admin/admins`; edit → `PUT /admin/admins/{id}` (always send name, email, role; add password + confirmation only when changing). Toast "Admin qo'shildi" / "Admin saqlandi", close, reload the list.
- **Editing yourself** (name/role): after saving, refresh the signed-in admin's profile (§8) so the top bar and permissions update.
- Demoting the **last** super admin to another role is refused by the backend (422 `response.admin.last_super_admin`).

---

## 5. Page: Roles & permissions

Purpose: define what each role may do, with a clear view of all permissions and safe editing.

### 5.1 Layout

```
┌ Admin 3 │ Tashuvchi 0 ┐                                             (↻) [+ Rol qo'shish]
└───────────────────────┘
┌───────────────────────┐ ┌─────────────────────────────────────────────────────────────┐
│ [🔒] Super admin      │ │ Admin                                            (✎) (🗑)  │
│      62 ta ruxsat     │ │ `admin` · Admin                                              │
│ [🔑] Admin        ◀── │ ├─────────────────────────────────────────────────────────────┤
│      14 ta ruxsat     │ │ [🔍 Ruxsatni qidirish]  16 / 62 belgilangan  Hammasini belgilash  Tozalash │
│ [🔑] Foydalanuvchi    │ ├─────────────────────────────────────────────────────────────┤
│      7 ta ruxsat      │ │ ◐ TIZIM                                                2 / 16 │
└───────────────────────┘ │ ┌───────────────────────────────────────────────────────────┐ │
   (sticky, 290px)        │ │ ○ Adminlar      [□ Ko'rish][□ Yaratish][□ Tahrirlash][□ O'chirish] │
                          │ │   admin                                                    │ │
                          │ │ ◐ Rollar        [☑ Ko'rish][□ Yaratish][□ Tahrirlash][□ O'chirish] │
                          │ │   role                                                     │ │
                          │ └───────────────────────────────────────────────────────────┘ │
                          │ ◐ FOYDALANUVCHILAR …                                         │
                          ├─────────────────────────────────────────────────────────────┤
                          │ Saqlanmagan o'zgarishlar: +2 −0        [Bekor qilish] [Saqlash] │  sticky, only when dirty
                          └─────────────────────────────────────────────────────────────┘
```

### 5.2 Guard tabs
Segmented control **Admin / Tashuvchi**, each with a small count pill (number of roles in that guard). URL `?guard=carrier` (default `admin`, omitted from the URL). Switching guard asks to discard unsaved changes (§5.6) and selects the first role of the new guard.

### 5.3 Role list (left, 290px, sticky below the top bar)
- One row per role of the current guard: 34px icon square (🔒 lock for the protected super role, 🔑 key otherwise; selected → primary background, white icon), translated name (600, ellipsis), "{n} ta ruxsat" (12px muted).
- Order: protected super role first, then alphabetical.
- Selected row: `primary-weak` background. Selection is in the URL `?role=<id>`; on load with no valid `role`, select the first role.
- Empty guard: "Bu guard uchun rol yo'q" / "\"Rol qo'shish\" orqali yarating."
- Mobile (<960px): the list becomes a horizontal scroller above the editor.

### 5.4 Editor (right)
- **Header**: translated role name (22px/800); under it a monospace chip with the raw name + "· {guard label}". Right: round icon buttons ✎ rename (`role.update`) and 🗑 delete (`role.delete`, red). For the protected role both are **disabled** with tooltip "Bu rol himoyalangan".
- **Protected-role note** (super role only): info alert "Super admin tizimdagi barcha ruxsatlarga ega bo'lishi kerak, shuning uchun uning ruxsatlarini qo'lda o'zgartirib bo'lmaydi. Yangi ruxsat qo'shilganda uni shu yerdan berish mumkin." If the role holds fewer permissions than exist in the guard and the admin has `role.update`, the alert contains a primary small button **"Barcha ruxsatlarni berish"** → confirm → sync **all** permission ids of the guard.
- **Toolbar** (on `surface-muted`, between hairlines): permission search (260px; matches the raw name or the translated resource label), counter "**{selected}** / {total} belgilangan", and — when editable — text buttons "Hammasini belgilash" / "Tozalash".
- **Body**: the permission matrix (§6). No permissions in the guard → "Bu guard uchun ruxsatlar yo'q" / "Ruxsatlar backendda seeder orqali qo'shiladi."
- **Read-only** when: the admin lacks `role.update`, or the role is protected, or the permission list could not be loaded.

### 5.5 Saving
- The editor keeps two sets: `original` (the role's permission ids as loaded) and `selected` (current edits).
- **Dirty** = the sets differ. Show a sticky bottom save bar inside the editor card: "Saqlanmagan o'zgarishlar: **+{added}** (green) **−{removed}** (red)", buttons "Bekor qilish" (reset `selected` to `original`) and primary "Saqlash".
- Save → `POST /admin/roles/{id}/permissions` with `{ permissions_id: [...selected] }` (it **replaces** the role's permissions). On success: update the role's permissions locally (list counter changes), reset `original = selected`, toast "Ruxsatlar saqlandi". If the signed-in admin has this role, refresh their profile (§8).

### 5.6 Unsaved-changes guard
When dirty, ask before: selecting another role, switching guard, refreshing, or leaving the page (router leave guard). Dialog: title "O'zgarishlar saqlanmagan", text "Saqlanmagan o'zgarishlar yo'qoladi. Davom etasizmi?", confirm "Bekor qilish" (discard), cancel "Orqaga".

### 5.7 Delete role
Confirm dialog: title "Rolni o'chirish", text "«{name}» roli o'chiriladi va unga ega foydalanuvchilar bu ruxsatlardan mahrum bo'ladi.", red confirm. After success remove it from the list, select the first remaining role, toast "Rol o'chirildi". The backend refuses the protected role (422 `response.role.protected`).

### 5.8 Without `permission.view`
Show an info alert "Ruxsatlar ro'yxatini ko'rish huquqingiz yo'q (permission.view). Faqat rolga berilgan ruxsatlar ko'rinadi." and render the matrix read-only from the role's own `permissions`.

---

## 6. Component: Permission matrix

Turns a flat permission list into an easy-to-scan grid.

### 6.1 Grouping
1. Split each name at the **last** dot: `role.permissions.assign` → resource `role.permissions`, action `assign`; `driver.view` → `driver` / `view`.
2. Group by resource; sort actions in this order: `view, create, update, delete, approve, reject, verify, assign, read, send`, then alphabetical.
3. Put resources into **sections** (display order):

| Section | Resources |
|---|---|
| Tizim (`system`) | `admin`, `admin.profile`, `profile`, `role`, `role.permissions`, `permission` |
| Foydalanuvchilar (`users`) | `driver`, `driver-verify`, `carrier`, `chat` |
| Servislar (`services`) | `service`, `service-pricing`, `service.price`, `queue`, `kazepi`, `uzepi`, `russia-queue`, `insurance`, `guarantee`, `bakat-kazavajuli` |
| Boshqa (`other`) | **anything else**, alphabetical — new backend permissions must appear here, never disappear |

Hide empty sections. Search filters permissions before grouping.

### 6.2 Visual
- **Section header**: tri-state checkbox (all / some / none of the section) + uppercase caption 12px/700 muted; right: "{on} / {total}".
- **Rows** inside a bordered rounded box, hairline between rows, hover `surface-muted`. Grid: label column `minmax(200px, 260px)` + actions column (single column on <760px).
  - Label: tri-state checkbox for the whole resource + translated resource name (600); under it the raw resource key in 11px monospace, soft color.
  - Actions: **chips** (30px tall, radius 8, 1px `border-strong`), each with a 16px square check box + translated action label. On: primary border, `primary-weak` background, filled primary box with white ✓. Hover: border primary-light. Tooltip = full permission name (`driver.view`).
  - **Changed-but-unsaved** chips get a 2px amber outline (`#f5a524` at ~55%) so the admin sees exactly what will change.
- Clicking a chip toggles one permission; a row/section checkbox toggles all of its permissions (on if not all on, else off). Everything is disabled in read-only mode.

---

## 7. Dialog: Add / rename role

460px. Title "Yangi rol" / "Rol nomini o'zgartirish".

- **Rol nomi** (monospace input, placeholder `operator`), hint "Kodda ishlatiladigan nom: kichik lotin harflari, raqam, _ yoki -. Masalan: operator, moderator."
  - Client rules: required; `^[a-z][a-z0-9_-]*$` ("Kichik lotin harfi bilan boshlansin; faqat a–z, 0–9, _ va -"); ≤255; **unique across all guards** (check against the loaded roles of every guard) → "Bu nomdagi rol allaqachon bor".
- **Kim uchun** (guard): segmented Admin / Tashuvchi; preset to the current tab; **disabled when renaming** ("Mavjud rolning guardini o'zgartirib bo'lmaydi.") — hint on create: "Admin — panel adminlari; Tashuvchi — kompaniya xodimlari uchun rollar."
- Create → `POST /admin/roles {name, guard_name}`; rename → `PUT /admin/roles/{id} {name, guard_name}` (send the existing guard). On success add/update the role in the list (a new role starts with 0 permissions), select it, toast "Rol qo'shildi" / "Rol nomi o'zgartirildi". Server name error → under the input.
- Load **all** roles once (no guard filter) so uniqueness can be checked across guards; filter by guard for display.

---

## 8. Keeping the signed-in admin's permissions fresh

Permissions arrive with the login response and are cached client-side. Re-read them:
- when the app shell mounts (page load) — `GET /admin/profile`;
- after saving a role the signed-in admin holds;
- after editing yourself in the Admins page.

`GET /admin/profile` needs `admin.profile.view`; if it fails keep the cached copy (a dead token is handled by the global 401 handler). After refreshing, re-evaluate the sidebar and route guards (they are reactive to the stored admin).

---

## 9. API reference

Base `{API_URL}/api`, headers `Authorization: Bearer <admin token>`, `Accept: application/json`. **These endpoints do not use the usual `{success, data}` envelope** — note each shape.

### 9.1 Admins
| Method | URL | Permission | Body | Response |
|---|---|---|---|---|
| GET | `/admin/admins?page=` | `admin.view` | — | Laravel paginator: `{ current_page, data: AdminAccount[] (with roles), last_page, per_page: 20, total, … }` |
| GET | `/admin/admins/{id}` | `admin.view` | — | `{ success, message, admin: AdminAccount & { permissions: [] } }` |
| POST | `/admin/admins` | `admin.create` | `{ name, email, role, password, password_confirmation }` | `{ success, message, admin }` |
| PUT | `/admin/admins/{id}` | `admin.update` | `{ name, email, role, password?, password_confirmation? }` (name, email, role always required) | `{ success, message, admin }` |
| DELETE | `/admin/admins/{id}` | `admin.delete` | — | `{ success, message, admin }` |

Validation: name ≤255; email unique; **role = any existing role of the `admin` guard**; password min 8 + `confirmed`.

### 9.2 Roles
| Method | URL | Permission | Body | Response |
|---|---|---|---|---|
| GET | `/admin/roles?guard_name=&page=` | `role.view` | — | paginator (20/page) of `Role` **with `permissions`** — walk all pages |
| GET | `/admin/roles/{id}` | `role.view` | — | `{ success, message, role }` |
| POST | `/admin/roles` | `role.create` | `{ name, guard_name: admin\|carrier }` | `201 { success, message, role }` |
| PUT | `/admin/roles/{id}` | `role.update` | `{ name, guard_name }` | `{ success, message, role }` |
| DELETE | `/admin/roles/{id}` | `role.delete` | — | `{ success, message }` |
| GET | `/admin/roles/{id}/permissions` | `role.view` | — | `{ success, message, permissions }` |
| POST | `/admin/roles/{id}/permissions` | `role.update` | `{ permissions_id: number[] }` — **replaces** the set | `{ success, message, permissions }` |

`name` is unique in the whole `roles` table (all guards).

### 9.3 Permissions
| Method | URL | Permission | Response |
|---|---|---|---|
| GET | `/admin/permissions?guard_name=` | `permission.view` | `{ success, message, permissions: Permission[] }` (not paginated) |
| GET | `/admin/permissions/{id}` | `permission.view` | `{ success, message, permission }` |
| POST | `/admin/permissions` | `role.create` | `{ name, guard_name }` → 201 — **not used by the UI** (permissions come from seeders) |

### 9.4 Profile
`GET /admin/profile` (`admin.profile.view`) → `{ success, message, admin: { id, name, email, roles: [{ name, permissions: [{ name }] }] } }`.

### 9.5 Carrier role assignment (related, not part of these pages)
`GET|POST /admin/actors/carrier/{id}/roles` (`role.view` / `role.update`), body `{ roles: [names] }`; `DELETE /admin/actors/carrier/{id}/roles/{role}`. Use it from the carrier detail screen if you build role assignment there.

### 9.6 Errors
| Case | Status | Body | Show |
|---|---|---|---|
| Delete yourself | 422 | `{ success:false, message:{ key:"response.admin.cannot_delete_self" } }` | "O'zingizni o'chira olmaysiz" |
| Delete or demote the last super admin | 422 | key `response.admin.last_super_admin` | "Panelda kamida bitta super admin qolishi kerak" |
| Rename/delete the admin-guard super role | 422 | key `response.role.protected`, `params.role` | "Super admin rolini o'zgartirib yoki o'chirib bo'lmaydi" |
| Unknown role / duplicate email / short password | 422 | `{ message, errors:{ field:[text] } }` | under the field |
| Missing permission | 403 | — | "Bu bo'limni ko'rish uchun huquqingiz yo'q." |
| Not found | 404 | — | toast + reload |

---

## 10. TypeScript types

```ts
export type AccessGuard = 'admin' | 'carrier'
export const ACCESS_GUARDS: AccessGuard[] = ['admin', 'carrier']

export interface Permission {
  id: number
  name: string            // "resource.action", e.g. "driver.view", "role.permissions.assign"
  guard_name: AccessGuard
}

export interface Role {
  id: number
  name: string            // unique across guards
  guard_name: AccessGuard
  permissions?: Permission[]  // present in the roles list and role detail
  created_at: string
}

export interface AdminAccount {
  id: number
  name: string
  email: string
  telegram_id: string | null
  roles: Role[]           // one role in practice
  created_at: string
}

export interface Paginator<T> {
  current_page: number
  data: T[]
  last_page: number
  per_page: number
  total: number
}

export interface AdminPayload {
  name: string
  email: string
  role: string
  password?: string
  password_confirmation?: string
}

/** Only meaningful in the admin guard. */
export const SUPER_ROLES = ['superadmin', 'super_admin']
export const isProtectedRole = (r: Role) => r.guard_name === 'admin' && SUPER_ROLES.includes(r.name)

/** Fallback role options when the role list cannot be loaded (no role.view). */
export const DEFAULT_ADMIN_ROLES = ['superadmin', 'admin', 'user']
```

---

## 11. Permission catalogue & labels

Current `admin`-guard permissions (62) — your UI must not hard-code this list (load it), but use it for labels:

`admin.{view,create,update,delete}` · `admin.profile.{view,update}` · `profile.{view,update}` · `role.{view,create,update,delete}` · `role.permissions.{view,assign}` · `permission.{view,update}` · `driver.{view,update}` · `driver-verify.{view,approve,reject}` · `carrier.{view,update,delete,verify}` · `chat.{view,read,send}` · `review.{view,moderate}` · `service.{view,update}` · `service-pricing.{view,update}` · `service.price.{view,update}` · `queue.{view,update,approve,reject}` · `kazepi.*` · `uzepi.*` · `insurance.*` · `guarantee.*` (each `view,update,approve,reject`) · `russia-queue.{view,approve,reject}` · `bakat-kazavajuli.{view,approve,reject}`.

The carrier guard currently has **no** permissions (its tab shows the empty state until seeders add some).

**Resource labels** (uz / ru / en):

| Resource | uz | ru | en |
|---|---|---|---|
| admin | Adminlar | Администраторы | Admins |
| admin.profile | Admin profili | Профиль админа | Admin profile |
| profile | Profil | Профиль | Profile |
| role | Rollar | Роли | Roles |
| role.permissions | Rol ruxsatlari | Права ролей | Role permissions |
| permission | Ruxsatlar | Права | Permissions |
| driver | Haydovchilar | Водители | Drivers |
| driver-verify | Haydovchi verifikatsiyasi | Верификация водителей | Driver verification |
| carrier | Tashuvchilar | Перевозчики | Carriers |
| chat | Chat | Чат | Chat |
| review | Sharhlar | Отзывы | Reviews |
| service | Servis arizalari | Заявки на услуги | Service requests |
| service-pricing | Servis narxlari | Цены на услуги | Service prices |
| service.price | Servis narxlari (eski) | Цены на услуги (старые) | Service prices (legacy) |
| queue | Navbat | Очередь | Queue |
| kazepi / uzepi | KazEPI / UzEPI | KazEPI / UzEPI | KazEPI / UzEPI |
| russia-queue | Rossiya navbati | Очередь в Россию | Russia queue |
| insurance | Sug'urta | Страховка | Insurance |
| guarantee | Kafolat | Гарантия | Guarantee |
| bakat-kazavajuli | Bakat / Kazavtajuli | Бакат / Казавтажолы | Bakat / Kazavtajuli |

**Action labels**: view Ko'rish / Просмотр / View · create Yaratish / Создание / Create · update Tahrirlash / Изменение / Edit · delete O'chirish / Удаление / Delete · approve Tasdiqlash / Одобрение / Approve · reject Rad etish / Отклонение / Reject · verify Verifikatsiya / Верификация / Verify · assign Biriktirish / Назначение / Assign · read O'qish / Чтение / Read · send Yuborish / Отправка / Send. Unknown resources/actions → show the raw key.

> **i18n gotcha:** most i18n libraries treat dots in keys as nesting. Store dotted resources with `_` (`admin_profile`, `role_permissions`, `service_price`) and convert when looking up.

**Role-name labels**: `superadmin`/`super_admin` Super admin / Суперадмин / Super admin · `admin` Admin / Администратор / Admin · `user` Foydalanuvchi / Пользователь / User. Custom roles: raw name.

**Guard labels**: admin Admin / Админ / Admin · carrier Tashuvchi / Перевозчик / Carrier.

---

## 12. Copy & i18n

Uzbek (Latin) strings — translate to `uz_cyrillic`, `ru`, `en` consistently:

| Context | Text |
|---|---|
| Sidebar | Adminlar · Rollar va ruxsatlar |
| Admins header | ta admin · Ism yoki email · Admin qo'shish |
| Admins table | Admin · Rol · Telegram · Qo'shilgan · Siz · Rol berilmagan · Ulangan · Ulanmagan |
| Admin dialog | Yangi admin · Adminni tahrirlash · Ism · Email · Rol · Parol · Parolni takrorlang · Parolni o'zgartirish · O'chiq tursa, parol o'zgarmaydi. · Qo'shish · Saqlash · Bekor qilish |
| Admin rules | Parol kamida 8 ta belgidan iborat bo'lsin · Parollar mos kelmadi |
| Admin delete | Adminni o'chirish · {name} tizimga kira olmay qoladi. Bu amalni qaytarib bo'lmaydi. · O'zingizni o'chira olmaysiz · Oxirgi super adminni o'chirib bo'lmaydi |
| Admin toasts | Admin qo'shildi · Admin saqlandi · Admin o'chirildi |
| Roles page | Rol qo'shish · {n} ta ruxsat · Ruxsatni qidirish · {selected} / {total} belgilangan · Hammasini belgilash · Tozalash · Chapdan rolni tanlang |
| Sections | Tizim · Foydalanuvchilar · Servislar · Boshqa |
| Save bar | Saqlanmagan o'zgarishlar: · Bekor qilish · Saqlash |
| Discard dialog | O'zgarishlar saqlanmagan · Saqlanmagan o'zgarishlar yo'qoladi. Davom etasizmi? · Orqaga |
| Protected | Bu rol himoyalangan · Barcha ruxsatlarni berish · Super adminga shu guarddagi barcha ruxsatlar beriladi. |
| Role dialog | Yangi rol · Rol nomini o'zgartirish · Rol nomi · Kim uchun |
| Role delete | Rolni o'chirish · «{name}» roli o'chiriladi va unga ega foydalanuvchilar bu ruxsatlardan mahrum bo'ladi. |
| Role toasts | Rol qo'shildi · Rol nomi o'zgartirildi · Rol o'chirildi · Ruxsatlar saqlandi |
| Empty | Hozircha admin yo'q · Bu guard uchun rol yo'q · Bu guard uchun ruxsatlar yo'q · Qidiruvga mos ruxsat yo'q |
| Backend keys | `response.admin.cannot_delete_self` · `response.admin.last_super_admin` · `response.role.protected` (texts in §9.6) |

---

## 13. Backend quirks you must handle

1. **No common envelope.** Lists are bare Laravel paginators; single items sit under `admin` / `role` / `permissions` / `permission`.
2. **Roles list is paginated (20)** — load every page (`last_page`) to get all roles.
3. **`permissions_id` replaces** the role's permission set — always send the complete selection, never a diff.
4. **Role names are unique across guards** — validate against all roles, not only the current tab.
5. **Admin search does not exist** server-side — search the loaded page and say so.
6. **Profile refresh needs `admin.profile.view`** — keep the cached admin when it fails.
7. Laravel validation messages (unknown role, duplicate email) arrive **in English** — acceptable to show under the field.
8. The `super_admin` bypass name and the seeded `superadmin` role are **both** "super" in the admin guard; a carrier role with either name is ordinary.

---

## 14. Acceptance checklist

**Admins**
- [ ] Sidebar item and route need `admin.view`; buttons gated by `admin.create|update|delete`.
- [ ] Count, client-side search (+ hint when empty), refresh, add.
- [ ] Table: initials avatar, "Siz" pill, role tags in the right tones, Telegram state, date, actions.
- [ ] Delete disabled with tooltip for yourself and the last super admin; confirm dialog otherwise; backend 422 keys translated.
- [ ] Dialog: all admin-guard roles selectable (fallback list without `role.view`), password rules + strength meter, password switch on edit, server errors under fields.
- [ ] Editing yourself refreshes your profile.
- [ ] Pagination in the URL; skeleton / empty / error states.

**Roles & permissions**
- [ ] Guard tabs with counts; role list with lock/key icons, counts, protected first; selection in the URL.
- [ ] Editor header with rename/delete (disabled + tooltip for the protected role).
- [ ] Matrix: sections incl. "Boshqa", tri-state section/row checkboxes, action chips, raw keys, amber outline on unsaved changes, search, counters, select all / clear.
- [ ] Dirty save bar (+added −removed), discard, save (full set), list counter updates.
- [ ] Unsaved-changes confirm on role/guard switch, refresh and route leave.
- [ ] Protected role: read-only matrix + note + "Barcha ruxsatlarni berish" when incomplete.
- [ ] Role dialog: slug rule, cross-guard uniqueness, guard locked on rename.
- [ ] Saving a role you hold refreshes your permissions (sidebar/routes update without re-login).
- [ ] Read-only fallback without `permission.view`; empty state for the carrier guard.
- [ ] Light/dark, four languages, mobile layout (role list scrolls horizontally, matrix rows stack).
