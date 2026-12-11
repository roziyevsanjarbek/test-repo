# Admin API — Carrier Management

Base path: `/api/admin`. Auth: `auth:admin` (Sanctum, the existing
`App\Models\Admin` guard). This file documents the admin-facing lifecycle
management for the **Carrier** actor, plus how an Admin
interacts with the [review system](#reviews).

It does not re-document the rest of the Admin surface (`routes/api/admin.php`
— roles/permissions, driver verification, organizations, service pricing,
etc.), which is unrelated and untouched.

## Response envelope

Same as the rest of the API: `{ "success": bool, "message": string, "data": {} }`.
Paginated list endpoints add a `pagination` object (`current_page`,
`last_page`, `per_page`, `total`, `from`, `to`, `links`).

---

## Carrier management

`App\Http\Controllers\Api\Admin\CarrierController`. Unchanged endpoints, with two
additions from this pass: `vehicles_count`/`employees_count`/`rating`/
`rating_count` on the response, and a fix to `statistics` (see note below).

| Method | Path | Notes |
|---|---|---|
| GET | `/api/admin/carriers` | `?status=`, `?search=` (company name/tin/email/username/state/location), `?per_page=` (1–100) |
| GET | `/api/admin/carriers/statistics` | `{ total, approved, pending, rejected }` |
| GET | `/api/admin/carriers/{carrier}` | Full admin view — locations, contacts, logo, counts, rating |
| POST | `/api/admin/carriers/{carrier}/approve` | Sets `status: approved`, `verified_at: now()`, `verified_by: <admin id>`, clears `rejection_reason` |
| POST | `/api/admin/carriers/{carrier}/reject` | Body: `reason` (required). Sets `status: rejected`, `verified_by`, `rejection_reason`, clears `verified_at` |
| PATCH | `/api/admin/carriers/{carrier}` | Update profile fields, optional `logo` upload, optional `password` reset |
| DELETE | `/api/admin/carriers/{carrier}` | Hard delete + removes the logo attachment/file |

### Carrier (admin) object
(`App\Http\Resources\Carrier\CarrierResource` — the same class the Carrier
itself sees at `GET /api/(carrier auth)/me`; this is intentional, an admin
sees everything the Carrier sees plus internal fields like `verified_by`)
```json
{
  "id": 12,
  "rating": 4.8,
  "rating_count": 15,
  "company_name": "Fast Freight LLC",
  "logo": { "id": 4, "url": "https://.../logo.png" },
  "vehicles_count": 6,
  "employees_count": 9,
  "state_incorporated": "Tashkent",
  "website": "https://fastfreight.example",
  "business_started_at": "2018-04-01",
  "years_in_business": "8 years",
  "tin": "123456789",
  "email": "ops@fastfreight.example",
  "username": "fastfreight",
  "agreed_terms": true,
  "agreed_terms_at": "2026-07-27 10:00:00",
  "status": "approved",
  "verified_at": "2026-07-28 09:00:00",
  "verified_by": 1,
  "rejection_reason": null,
  "locations": [ { "...": "CarrierLocationResource, with contacts" } ],
  "created_at": "2026-07-27 10:00:00",
  "updated_at": "2026-07-28 09:00:00"
}
```

### Note: carrier statistics fix
Before this pass, `GET /api/admin/carriers/statistics` computed its
`approved`/`pending`/`rejected` breakdown by calling `->where(...)->count()`
on the **already-paginated** result of `index`'s query (an
`Illuminate\Pagination\LengthAwarePaginator` forwards unknown method calls
to its *current page's* collection, not the full result set) — so the
counts were silently wrong for any Carrier table larger than one page
(default 15). `ListCarriersAction::stats()` now runs real `COUNT()` queries
against the (optionally search-filtered) full table.

---

## Reviews

`GET /api/reviews?reviewee_type=<carrier|driver>&reviewee_id=<id>`
(guard: `auth:driver,carrier,admin` — any authenticated actor, including
Admin) lists the reviews left for a Carrier/Driver.

**Admin-specific behavior**: when a review has `is_anonymous: true`, every
other caller gets `reviewer: null` in the response — an authenticated Admin
is the only actor who still sees the real `reviewer: { type, id, name }`.
The real reviewer is always stored in the `reviews` table
(`reviewer_type`/`reviewer_id`) regardless of `is_anonymous` — anonymity is
a display-layer decision in `App\Http\Resources\ReviewResource`, not a data
gap, so Admin can always resolve a reported abusive review back to its
author for moderation.

Admin has no dedicated review-moderation endpoints (no delete/edit) in this
pass — only the visibility behavior above.

---

## Guard summary

| Prefix | Guard | Actor model |
|---|---|---|
| `/api/admin/*` | `auth:admin` | `App\Models\Admin` |
| `/api/carrier/*` | `auth:carrier` | `App\Domain\Carrier\Models\Carrier` |
| `/api/driver/*` | `auth:driver` | `App\Models\Driver` |
| `/api/reviews` | `auth:driver,carrier,admin` | any of the above |

A token issued for one guard cannot authenticate against another — Sanctum
resolves each guard against its own configured model
(`config/auth.php`), so e.g. a Driver's bearer token is never accepted on
any `/api/admin/*` or `/api/carrier/*` route (`401 Unauthenticated`).
