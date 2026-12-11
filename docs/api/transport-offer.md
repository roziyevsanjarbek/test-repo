# TransportOffer API

Base path: `/api`

This is the API for the **LogiHub load-board** feature: a Driver or Carrier
posts an empty-truck listing (route, available date, capacity, price), and
any other Driver or Carrier can browse it and contact the poster directly
(chat). Formal booking requests on a listing arrive from another app through
an API (there is no sending endpoint here yet); the poster accepts/rejects
them, completes the deal and rates the requester.

> **Driver + Carrier, not Driver/Organization.** As of 2026-09-23, every
> route below is `auth:driver,carrier` (was `auth:driver` only before
> that — see the Postman changelog entry dated 2026-09-23 "Carrier support
> added to Transport Offer"). The underlying model/actions were already
> fully polymorphic (`postable_type`/`requester_type` via `getMorphClass()`,
> no Driver-specific logic anywhere), so broadening the guard was the only
> change needed. The `Organization` actor/guard this doc used to mention is
> a **different, unrelated thing** — it was removed from the codebase
> entirely (see `docs/ai-onboarding/PROJECT_OVERVIEW.md` §2) and has not
> come back; if you see "organization" anywhere else referencing this
> feature, it's a stale leftover from before that removal, not Carrier.

Models: `App\Models\TransportOffer`, `App\Models\TransportOfferRequest`,
`App\Models\Review` (generic — see **Reviews** below). All controllers live
under `App\Http\Controllers\LogiHub\Transport`.

> **A public, no-auth "dashboard" surface also exists** for this feature —
> `GET /dashboard/transport-offers`, `.../{id}`, `.../{id}/similar`,
> `.../popular-routes` — for a website that shows listings without
> requiring login. Not covered here; see
> `docs/api/web-dashboard-frontend.md` § "Transport Offer Dashboard".

## Business flow

```
TransportOffer (active) → TransportOfferRequest (pending, from another app)
  → accept → TransportOffer(matched) + other pending requests auto-rejected
  → complete → TransportOfferRequest(completed)
  → Review (the offer owner rates the requester, once)

TransportOffer (active) → contact → Conversation (existing chat system)
```

- **Posting**: a Driver or Carrier creates a `TransportOffer` — it is
  `active` immediately (no draft/review state).
- **Discovery**: any Driver or Carrier browses `active` offers via the
  `/browse` endpoints (filterable, including by price range and radius).
- **Contact**: from a browsed offer, the viewer can open a direct chat with
  the poster (reuses the app's existing generic chat system — no new
  messaging infrastructure).
- **Booking**: a `TransportOfferRequest` (`pending`) arrives on the offer
  from another app through an API (not part of this API yet). The offer
  owner accepts (auto-rejecting every other pending request on the same
  offer, and flipping the offer to `matched`) or rejects it (optional
  reason).
- **Completion & review**: once accepted, the request can be marked
  `complete`. Only then can the offer owner leave exactly one `Review` (1–5
  rating + optional comment) about the requester.

## Authentication

Guard: `auth:driver,carrier` (Sanctum bearer token) for everything under
`/transport-offers*` (including `/transport-offers/browse*`) and
`/transport-offer-requests*`. The generic `GET /reviews` endpoint also
accepts `admin` — `auth:driver,carrier,admin` — since `Review` is a
feature-agnostic model any actor type can be a `reviewee` of;
`reply`/`report` accept `auth:driver,carrier` (not `admin` — an admin
resolves reports, it doesn't file them).

`Authorization: Bearer <token>` on every request.

## Response envelope

Plain Laravel JSON, not the `{success,message,data}` envelope used
elsewhere in some other modules:

- Single-resource mutations: `{ "message": "...", "data": { ... } }`
- Lists: standard Laravel paginator shape (`data`, `links`, `meta`).
- Validation/business-rule errors: `422` — either Laravel's standard
  `{"message": "...", "errors": {...}}` (FormRequest field validation, e.g.
  a missing/invalid `rating`) or, for domain/state guards (wrong state,
  ownership, duplicates), `App\Exceptions\ApiException`'s translation-key
  shape:
  ```json
  { "success": false, "message": { "key": "response.transport_offer.request_not_pending", "params": [] } }
  ```
  The frontend looks up `message.key` in its own translation table (the
  backend does not localize this string) and interpolates `message.params`
  if present. See **Error keys** below for the full list this feature can
  throw.

---

## TransportOffer (own listings)

All require `auth:driver,carrier`. Ownership is enforced in
`TransportOfferService` — you can only read/update/delete your own offers.

| Method | Path | Notes |
|---|---|---|
| GET | `/transport-offers` | Paginated, own offers only. `?status=`, `?per_page=` |
| POST | `/transport-offers` | Create — `status` is forced to `active` |
| GET | `/transport-offers/{id}` | Own offer only |
| PUT | `/transport-offers/{id}` | Only while `status = active` |
| DELETE | `/transport-offers/{id}` | Only while `status = active` |

### Create/update payload

```json
{
  "from_country_id": 1, "from_state_id": null, "from_city_id": 130005,
  "to_country_id": 1, "to_state_id": null, "to_city_id": 130010,
  "capacity_weight": 20.5, "capacity_volume": 82,
  "transport_type_id": 3,
  "available_date": "2026-09-20",
  "has_partial_cargo": false,
  "additional_info": "Refrigerated truck",
  "price": 1500000, "currency_id": 1,
  "advance_amount": 300000, "payment_type": "transfer"
}
```

`transport_type_id` is required on create (DB column is `NOT NULL`).
`currency_id` is required if `price` is given (`required_with:price`).
`payment_type` is one of `cash`, `card`, `transfer`. `available_date` must
be today or later on create.

## Browse (discover other actors' offers)

Public within the guard — any Driver or Carrier, not just the poster, can
browse. Only `active` offers are ever returned here.

| Method | Path | Notes |
|---|---|---|
| GET | `/transport-offers/browse` | List, see filters below |
| GET | `/transport-offers/browse/map` | Map viewport (clustered pins) — see below |
| GET | `/transport-offers/browse/{id}` | Detail |
| POST | `/transport-offers/{id}/contact` | Open/reuse a private chat with the poster |

### Filters (`GET /transport-offers/browse`)

| Query param | Type | Notes |
|---|---|---|
| `from_city_id` | int | Exact match |
| `to_city_id` | int | Exact match |
| `from_city_ids` | int[] or `"1,2,3"` | Any of these origin cities |
| `to_city_ids` | int[] or `"1,2,3"` | Any of these destination cities |
| `transport_type_id` | int | Exact match |
| `available_date` | date | Exact date match |
| `has_partial_cargo` | bool | |
| `min_price` / `max_price` | number | Inclusive range on `price` |
| `near_lat` / `near_lng` | number | Center point for radius search (compares against the offer's **origin** city coordinates) |
| `radius_km` | number | Optional; only applied when `near_lat`/`near_lng` are present. Omit to sort by distance with no cutoff |
| `per_page` | int | Default 20 |

When `near_lat`/`near_lng` are given, results are sorted by distance
(closest first) and each item gets a `distance_km` field. This scans up to
500 candidate rows in-memory (`App\Support\Geo::distanceKm`) — it is not a DB spatial
index, so it isn't meant for very large result sets.

### `GET /transport-offers/browse/map`

Query: `min_lat`, `max_lat`, `min_lng`, `max_lng` (all required, the visible
viewport), `zoom` (optional, 0–20). Same filters as `/browse` above also
apply. Response, always `{ "data": [...] }`:

```json
{ "data": [
  { "type": "transport_offer", "id": 1, "lat": 38.06576, "lng": 23.76356, "route": { "from": {"id": 52931, "name": "Metamórfosi"}, "to": {"id": 9122, "name": "Wervik"} }, "price": "2815.90", "currency_id": 15, "transport_type_id": 1 },
  { "type": "cluster", "lat": 41.3, "lng": 69.2, "count": 4 }
] }
```

Pins sit at the offer's **origin city** coordinates, server-clustered when
zoomed out (grid-cell grouping, precision increases with `zoom`). A `cluster`
entry has no single detail to show until the viewer zooms in further; tap
an individual pin and fetch its full detail via `/browse/{id}`. Only a
single `transport_offer` pin carries `route` (`{from: {id,name}, to:
{id,name}}`) — a cluster groups offers that may each run a different
route, so it has none to show.

### `POST /transport-offers/{id}/contact`

Body: `message?` (string, ≤2000 chars, optional). Opens (or reuses) a
private `Conversation` between the caller and the offer's poster, and — if
`message` was given — sends it as the first chat message. You cannot
contact your own offer. Response: `{ "data": { "conversation_id": 5 } }` —
the client then uses the existing Chat API (`docs` not covered here) to
continue the conversation.

## Booking requests

All require `auth:driver,carrier` and act on requests made on **your own**
offers. Requests are created by another app through an API (no sending
endpoint exists here yet), so there is no create/withdraw endpoint below.

| Method | Path | Actor | Notes |
|---|---|---|---|
| GET | `/transport-offer-requests` | offer owner | Requests on your own offers |
| POST | `/transport-offer-requests/{id}/accept` | offer owner | Accepts; auto-rejects every other pending request on the same offer; offer → `matched` |
| POST | `/transport-offer-requests/{id}/reject` | offer owner | Body: `rejection_reason?` |
| POST | `/transport-offer-requests/{id}/complete` | offer owner | Only while `accepted`. Marks the deal done |

### `GET /transport-offer-requests` filters

`?status=pending|accepted|rejected|withdrawn|expired|completed`,
`?transport_offer_id=`, `?per_page=`.

### Status machine (`TransportOfferRequestStatus`)

```
pending → accepted → completed
   │          
   ├→ rejected      (by offer owner, with optional reason)
   └→ withdrawn     (by requester)

pending → expired   (automatic, see below)
```

Once non-`pending`, a request cannot be accepted/rejected again.

### Automatic expiry

`php artisan transport-offer:expire` (scheduled hourly, see
`app/Console/Kernel.php`) marks any `active` offer whose `available_date`
has passed as `expired`, and cascades any still-`pending` requests on it to
`expired` too.

## Reviews

Generic, reusable feature — see `App\Models\Review` (`reviewer`/`reviewee`/
`reviewable`, all polymorphic). TransportOffer was the first feature to wire
into it; trips (one-off trip jobs) now do too, and any future feature can reuse the same
table/endpoints without feature-specific code.

| Method | Path | Guard | Notes |
|---|---|---|---|
| POST | `/transport-offer-requests/{id}/reviews` | `auth:driver,carrier` | Only on a `completed` request; only a party to it; one review each |
| GET | `/reviews?reviewee_type=&reviewee_id=` | `auth:driver,carrier,admin` | Generic — works for any reviewee type, not just TransportOffer participants |
| POST | `/reviews/{reviewId}/reply` | `auth:driver,carrier` | The **reviewed party's** one-time reply to a review about them |
| POST | `/reviews/{reviewId}/report` | `auth:driver,carrier` | Either party flags a review as unfair/false/abusive. Filing does **not** hide it — only an admin's upheld verdict does (`GET/POST /admin/review-reports*`, admin-only, not covered here) |

### Create review payload

```json
{ "rating": 5, "comment": "Great communication, on time.", "is_anonymous": false }
```

`rating`: required, integer 1–5. `comment`: optional, ≤1000 chars.
`is_anonymous`: optional boolean, default `false` — see below.
`categories` (per-aspect scores) is **not** accepted on this particular
endpoint (`StoreTransportOfferReviewRequest` only validates `rating`/
`comment`/`is_anonymous`) — that's a trip-review-only capability today.

### Reply / report payload

```json
// POST /reviews/{reviewId}/reply
{ "reply": "Thanks for the feedback, we'll do better next time." }

// POST /reviews/{reviewId}/report
{ "reason": "false_information", "details": "This never happened, wrong driver." }
```

`reply`: required, ≤1000 chars. `reason`: required, one of
`false_information`, `abusive`, `spam`, `wrong_person`, `other`
(`App\Domain\Review\Enums\ReviewReportReason`). `details`: optional
(≤2000 chars) for every reason **except** `other`, where it's required.

### `GET /reviews` response shape

```json
{
  "data": [
    {
      "id": 1,
      "rating": 5,
      "categories": null,
      "comment": "...",
      "is_anonymous": false,
      "reply": null,
      "replied_at": null,
      "reviewer": { "type": "driver", "id": 11, "name": "John Doe" },
      "created_at": "..."
    }
  ],
  "links": { ... }, "meta": { ... },
  "summary": { "average": 4.8, "count": 12 }
}
```

- **Anonymous reviews**: if `is_anonymous: true`, the `reviewer` block is
  hidden from every caller **except an authenticated admin** — the real
  reviewer is always stored, only the public-facing read hides it. Don't
  render a name/avatar when `reviewer` is absent from the response; render
  "Anonim" instead.
- `categories` is `null` unless the reviewer left per-aspect scores (not
  possible via the TransportOffer review endpoint today — see above).
- `reply`/`replied_at` are populated once the reviewed party answers via
  `POST /reviews/{reviewId}/reply` — render it as a single, one-time
  response thread under the review, not a chat.
- `summary.average` is served from a **cached** `rating_avg`/`rating_count`
  column on the reviewee (Driver/Carrier) when present, recomputed
  automatically by `ReviewObserver` on every write — no extra query per
  list request any more, and always current.

---

## Resource shapes

### TransportOffer

```json
{
  "id": 1,
  "from": { "country_id": 1, "state_id": null, "city": { "id": 130005, "name": "Tashkent", "latitude": 41.26465, "longitude": 69.21627 } },
  "to": { "country_id": 1, "state_id": null, "city": { "id": 130010, "name": "Samarkand", "latitude": 39.63, "longitude": 66.97 } },
  "capacity_weight": 20.5, "capacity_volume": 82,
  "transport_type": { "id": 3, "name": "Refrigerator" },
  "available_date": "2026-09-20",
  "has_partial_cargo": false,
  "additional_info": "Refrigerated truck",
  "price": "1500000.00", "currency": { "id": 1, "code": "UZS" },
  "advance_amount": "300000.00", "payment_type": "transfer",
  "status": "active",
  "distance_km": 12.4,
  "owner": { "type": "driver", "id": 42, "name": "John Doe", "rating": 4.8, "rating_count": 12 },
  "updated_at": "...", "created_at": "..."
}
```

`distance_km` is only present when the list was fetched with
`near_lat`/`near_lng`. `city.latitude`/`city.longitude` are always present
when the city relation is loaded — use them to plot the route on a map.
`owner.rating`/`owner.rating_count` are `null`/`0` when the poster has no
reviews yet — render "no reviews yet", never a 0-star rating.

### TransportOfferRequest

```json
{
  "id": 7, "status": "completed",
  "cargo_weight": "12.50", "cargo_volume": null,
  "message": "I need this route on the 20th",
  "rejection_reason": null,
  "responded_at": "...", "completed_at": "...",
  "requester": { "type": "driver", "id": 11, "name": "John Doe" },
  "transport_offer": { /* TransportOffer, as above */ },
  "created_at": "...", "updated_at": "..."
}
```

---

## Enums (PHP backed enums, stored as plain strings — no DB `ENUM` on
`transport_offer_requests`; `transport_offers.status` **is** a DB enum)

- `TransportOffer.status`: `active, matched, cancelled, expired`
  (`cancelled` currently has no dedicated endpoint — set via `PUT` if
  needed).
- `TransportOfferRequestStatus`: `pending, accepted, completed, rejected,
  withdrawn, expired`.
- `payment_type`: `cash, card, transfer`.

## Error keys

Every domain/state error in this feature is thrown as `App\Exceptions\
ApiException` (`{"success": false, "message": {"key": "...", "params": {}}}`,
`422`) — never a one-off Exception subclass, so the frontend has exactly one
error shape to handle for all of these. `params` is always `{}` for the
keys below (none of them interpolate a value today).

| Key | Thrown when |
|---|---|
| `response.transport_offer.not_active` | Accepting a request on an offer that isn't `active` |
| `response.transport_offer.request_not_pending` | Accepting/rejecting a request that isn't `pending` |
| `response.transport_offer.request_not_accepted` | Completing a request that isn't `accepted` |
| `response.transport_offer.request_not_completed` | Reviewing a request that isn't `completed` |
| `response.transport_offer.not_a_party` | Completing/reviewing a request you're not the offer-owner or requester of |
| `response.transport_offer.request_not_found` | Request id doesn't exist, or doesn't belong to you (existence isn't leaked) |
| `response.transport_offer.owner_not_found` | Contacting an offer whose poster record is missing |
| `response.transport_offer.cannot_contact_own_offer` | Contacting your own offer |
| `response.review.self_review` | Reviewer and reviewee resolved to the same actor |
| `response.review.already_reviewed` | You already reviewed this `reviewable` |
| `response.review.invalid_reviewee_type` | `GET /reviews?reviewee_type=` isn't a registered morph alias |
