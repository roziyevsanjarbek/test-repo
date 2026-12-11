# Cargo Trip Jobs — "Work for one trip" API

A Carrier hiring an outside Driver for **one specific trip**, without either
side entering the Employee/Vacancy relationship (`docs/` has no dedicated doc
for that yet — see `App\Domain\Employee`, `App\Domain\Job`). Responses use
the standard API envelope, auth and error conventions.

## 1. What "work for one trip" is

A **CargoTripJob** is a job posting ("Need a driver for Tashkent -> Almaty,
12t, KamAZ, $500, loading Oct 3") that outside Drivers can apply to. The trip
itself was found by the Carrier outside the platform (nobody posts cargo on
this platform), so the posting carries its own description of it:
`cargo_name`, `from_location_id`/`to_location_id`, `weight`,
`transport_type_id`, `loading_at`/`unloading_at`.

Accepting an application creates the trip — a `CargoAssignment` — immediately;
there is no further approval step. The Driver then confirms and drives it
through the trip (assignment) endpoints: confirm, operational status, GPS,
reviews (see §6).

## 2. Why it's different from permanent employment

| | Employee / Vacancy | Cargo Trip Job |
|---|---|---|
| Relationship | Ongoing (`Employee.status=active` until ended/terminated) | Exactly one trip, then over |
| Driver commits to | The Carrier, indefinitely | This one trip only |
| Created via | `Vacancy` posting -> `VacancyApplication` -> hire -> `Employee` | `CargoTripJob` posting -> `CargoTripApplication` -> accept |
| Employment status checked? | N/A | Never — a Driver already employed elsewhere, or not employed at all, can take a one-trip job for any Carrier |
| After the trip | N/A (indefinite) | The posting is `closed`; the Driver is not "employed" afterward |

## 3. Entities

### `CargoTripJob` (`App\Domain\Cargo\Models\CargoTripJob`, table `cargo_trip_jobs`)
- `carrier_id` — owner (same convention as `Vacancy.carrier_id`).
- `cargo_name`, `from_location_id`/`to_location_id` (FK `locations`),
  `weight`, `transport_type_id`, `loading_at`/`unloading_at` — the trip.
- `vehicle_id` (nullable) — a specific truck from the Carrier's own fleet.
- `pay_amount`/`pay_currency_id` — what the Carrier pays the Driver (shown
  as the trip's `price`).
- `advance_amount`, `payment_terms`.
- `requirements` (text, nullable) — free-form driver/vehicle requirements.
- `status` — `draft | published | closed | cancelled`.
- `published_at`, `expires_at`, `cancelled_at`, `cancel_reason`.

### `CargoTripApplication` (`App\Domain\Cargo\Models\CargoTripApplication`, table `cargo_trip_applications`)
A Driver's application to a posting — `cargo_trip_job_id`, `driver_id`,
`status` (`pending | accepted | rejected | withdrawn`), `message`,
`rejection_reason`, `responded_at`.

### `CargoAssignment` (the trip)
- `cargo_trip_job_id` (required) — the posting whose accepted application
  produced this trip. Its route and pay are what the trip resource shows
  (`trip_job`, `price`).
- A driver change (`assign-driver`) closes the current row and inserts a new
  one with the same `cargo_trip_job_id` — history is never overwritten.

### `cargo_status_logs` (operational tracking)
- Keyed by `cargo_assignment_id` — one trip.

## 4. State machines

**CargoTripJob**:
```
draft ──publish──> published ──(application accepted)──> closed
  │                    │
  └──────cancel────────┘
                     (draft or published) ──cancel──> cancelled
```
- `draft -> published`: `POST /trip-jobs/{id}/publish`.
- `(draft|published) -> cancelled`: `POST /trip-jobs/{id}/cancel`. All
  pending applications are rejected. No trip exists yet at that point.
- `published -> closed`: automatic, the moment one application is accepted.
- `closed`/`cancelled` are terminal — no further edits, publishes, or
  cancels. Editing (`PUT`) only allowed in `draft`/`published`.

**CargoTripApplication**:
```
pending ──accept──> accepted
   │
   ├──reject───────> rejected
   │
   └──withdraw─────> withdrawn
```
Only a `pending` application can be accepted/rejected/withdrawn. A Driver
may re-apply after `withdrawn`/`rejected` (a fresh row).

**CargoAssignment** (the trip): `assigned -> accepted -> started ->
completed` via the confirm/status endpoints (§6).

## 5. Who can do what

| Action | Driver | Carrier (owner) | Carrier (other) |
|---|---|---|---|
| Create/edit/publish/cancel a trip job | – | ✅ | 404 |
| List/view own trip jobs | – | ✅ | – |
| Browse/view published trip jobs | ✅ | – | – |
| Apply to a published trip job | ✅ | – | – |
| View/withdraw own application | ✅ (own only) | – | – |
| View applications on own trip job | – | ✅ | 404 |
| Accept/reject an application | – | ✅ | 404 |

Ownership is enforced by scoping the lookup query itself
(`findForCarrier`/`findForDriver`), never leaking whether a row exists —
same convention as the rest of this domain (no Gate policy is used here).

## 6. Endpoints

### Carrier — `/api/carrier/...` (`auth:carrier`)

| Method | Path | Notes |
|---|---|---|
| POST | `trip-jobs` | Create — `cargo_name`, `from`, `to`, `loading_at` are required. Draft by default; pass `status: published` to publish immediately. |
| GET | `trip-jobs` | Own postings, paginated. `status` filter. Each includes `applications_count`. |
| GET | `trip-jobs/{id}` | Own posting detail. |
| PUT | `trip-jobs/{id}` | Edit pay/vehicle/requirements/expiry — draft or published only, never the route. |
| POST | `trip-jobs/{id}/publish` | draft -> published. |
| POST | `trip-jobs/{id}/cancel` | (draft\|published) -> cancelled; `reason` optional. |
| GET | `trip-jobs/{id}/applications` | Applications on this posting. `status` filter. |
| GET | `trip-jobs/{id}/applications/{appId}` | Single application detail. |
| POST | `trip-jobs/{id}/applications/{appId}/accept` | Accepts this one, auto-rejects the rest, creates the CargoAssignment (trip) immediately. |
| POST | `trip-jobs/{id}/applications/{appId}/reject` | Rejects this one only; posting stays published. `reason` optional. |

**Request body**:
```json
{
  "cargo_name": "Furniture batch",
  "from": { "country_id": 1, "city_id": 5, "latitude": 41.31, "longitude": 69.24 },
  "to": { "country_id": 1, "city_id": 9, "latitude": 39.62, "longitude": 66.97 },
  "weight": 8000,
  "transport_type_id": 3,
  "loading_at": "2026-10-03 08:00:00",
  "unloading_at": "2026-10-04 18:00:00",
  "pay_amount": 500,
  "pay_currency_id": 1,
  "advance_amount": 100,
  "payment_terms": "on_delivery",
  "requirements": "Category E, refrigerated experience preferred",
  "vehicle_id": 12,
  "expires_at": "2026-10-01 00:00:00",
  "status": "published"
}
```
Required: `cargo_name`, `from`, `to`, `loading_at`, `pay_amount`,
`pay_currency_id`. `from`/`to` are `Location` payloads: `country_id` (required),
`state_id` (optional), `city_id` (required), `address` (optional),
`latitude`/`longitude` (required).

### Driver — `/api/driver/marketplace/...` (`auth:driver`)

| Method | Path | Notes |
|---|---|---|
| GET | `trip-jobs` | Published, not-yet-expired postings. Filters: `from_country_id`, `from_city_id`, `to_country_id`, `to_city_id`, `transport_type_id`, `min_pay`, `max_pay`, `pay_currency_id`, `sort` (`pay_asc`\|`pay_desc`\|default latest). |
| GET | `trip-jobs/{id}` | Single posting; 404 if not published (or expired). |
| POST | `trip-jobs/{id}/apply` | `message` optional. |
| GET | `trip-job-applications` | Own applications, paginated, `status` filter. |
| GET | `trip-job-applications/{id}` | Own application detail. |
| POST | `trip-job-applications/{id}/withdraw` | Only while `pending`. |

**Response shape** (both sides): `id`, `route` (always present: `cargo_name`,
`from`, `to`, `weight`, `transport_type`, `loading_at`, `unloading_at`),
`pay_amount`, `pay_currency`, `advance_amount`, `payment_terms`,
`requirements`, `status`, `status_label`, `published_at`, `expires_at`,
`cancelled_at`, `cancel_reason`, `applications_count` /
`pending_applications_count` (carrier list), `carrier`, `vehicle`,
`created_at`.

**After acceptance** the Driver confirms and drives the trip through the
assignment endpoints:
```
GET  /api/driver/marketplace/assignments
GET  /api/driver/marketplace/assignments/{assignmentId}
POST /api/driver/marketplace/assignments/{assignmentId}/confirm
POST /api/driver/marketplace/assignments/{assignmentId}/status
GET  /api/driver/marketplace/assignments/{assignmentId}/tracking
POST /api/driver/marketplace/assignments/{assignmentId}/review
POST /api/driver/marketplace/location
```
The Carrier follows it via `GET /api/carrier/assignments`,
`GET /api/carrier/assignments/{id}`, `POST .../confirm`,
`POST .../assign-driver` (swap in one of its own Employees),
`GET .../tracking` and `POST .../review-driver`. Trip reviews are only
Driver <-> Carrier.

## 7. Database

```
cargo_trip_jobs
  id, carrier_id (FK)
  cargo_name, from_location_id (FK), to_location_id (FK),
  weight, transport_type_id (FK),
  loading_at, unloading_at
  vehicle_id (FK, nullable)
  pay_amount, pay_currency_id (FK), advance_amount, payment_terms, requirements
  status, published_at, expires_at, cancelled_at, cancel_reason
  timestamps, soft-deletes

cargo_trip_applications
  id, cargo_trip_job_id (FK), driver_id (FK)
  status, message, rejection_reason, responded_at
  pending_marker (generated, see below), timestamps

cargo_assignments
  + cargo_trip_job_id (FK, required, restrictOnDelete)

cargo_status_logs
  + cargo_assignment_id (FK, nullable, cascadeOnDelete)
```

`cargo_trip_job_id` on `cargo_assignments` is `restrictOnDelete()` — trip
jobs are never hard-deleted by the app (only soft-deleted), so this has no
behavioral effect.

**Partial unique index** on `cargo_trip_applications` (via a `storedAs()`
generated column — MySQL has no native partial/filtered unique index, so the
condition is baked into the indexed value itself; NULL never collides with
another NULL): `pending_marker = CASE WHEN status = 'pending' THEN driver_id
ELSE NULL END`, unique per `(cargo_trip_job_id, pending_marker)` — **at most
one pending application per (job, driver)**, while still allowing a fresh
application after a withdrawal/rejection.

## 8. Business rules

- **A Driver's current employment status is never checked** when applying
  to or being accepted for a trip job — the entire point of the feature.
- **"1 Driver = 1 active trip"** — checked at apply time (fail fast) and
  again at acceptance under a Driver-row lock (also enforced by
  `assign-driver`).
- **No cancellation-of-an-accepted-trip endpoint exists** — out of scope.

## 9. Concurrency rules

- **Double-accept** (two requests racing to accept two different
  applications on the same job): `AcceptCargoTripApplicationAction` locks
  the `CargoTripJob` and `CargoTripApplication` rows in a transaction before
  re-validating status.
- **Committing the same Driver twice from two different flows at once**
  (e.g. two acceptances on different jobs, or an acceptance racing
  `assign-driver`, naming the same Driver): the Driver's own row is locked
  directly (`Driver::whereKey($id)->lockForUpdate()`) before the
  availability check — locking only the job/application rows would not
  close this race.
- **Duplicate pending application** from the same Driver double-submitting:
  guarded both in PHP and, since a PHP check alone can't close a genuine
  insert-insert race, at the DB level via the `pending_marker` unique index.

## 10. Scenarios

**A — Driver looking for a one-off trip.** `GET
/api/driver/marketplace/trip-jobs?min_pay=400` — browses postings without
needing to be, or become, anyone's employee.

**B — Carrier hires a Driver for a trip it found outside the platform.**
`POST /api/carrier/trip-jobs` with `cargo_name`/`from`/`to`/`loading_at` — a
Driver applies, the Carrier accepts, and the `CargoAssignment` is created
immediately. The Driver confirms and drives it through the operational
lifecycle.

**C — Carrier rejects one application.** `POST .../applications/{appId}/reject`
— the posting stays published for others.

**D — Carrier cancels the whole posting.** `POST /trip-jobs/{id}/cancel` —
every pending application is rejected.

**E — Trip completed.** `POST .../assignments/{id}/status` through
`delivered`/`completed`.

**F — A Driver already employed by a different Carrier takes a one-trip job
for this Carrier.** No special-casing needed or present.
