# Public Web Dashboard — frontend integration guide

Two **public, no-auth** browse/detail endpoint groups built for a
website-style dashboard (any visitor — none of these require login): Truck
Marketplace listings and Transport Offers ("I have free capacity" posts).

## The one rule that applies to both

**No contact info, ever, on these endpoints.** Phone numbers and emails are
never included — poster identity is limited to a display name + aggregate
rating. This is enforced server-side (not just hidden in the UI), so don't
try to construct a workaround; if a real contact flow is needed, it goes
through Chat (authenticated) or a lead-capture form (not covered by this
doc).

## 0. Dashboard Stats

`GET /api/dashboard/stats` — cross-domain summary counts, for a landing
page hero stats row:

```json
{ "success": true, "message": "success", "data": {
  "truck_listings": { "active": 16 },
  "transport_offers": { "active": 15 }
} }
```

No filters, no auth. `active` is each domain's own "currently visible to
the public" count (TruckListing: `faol`; TransportOffer: `active`).

---

## 1. Truck Marketplace (public browse)

Active (`status=faol`) truck-for-sale listings. Also used by the mobile
apps — same endpoint, same fields.

| Method | URL | Purpose |
|---|---|---|
| GET | `/api/truck-listings` | Paginated list |
| GET | `/api/truck-listings/{id}` | One listing's detail |
| GET | `/api/truck-listings/{id}/similar?limit=` | Other listings of the exact same transport type |

**Filters**: `transport_type_id`, `brand`, `state_id`, `city_id`,
`price_min`, `price_max`, `per_page`. (No free-text `search` today — ask
backend if you need brand/model text search.)

```json
{
  "success": true,
  "message": "Operation successful",
  "data": [
    {
      "id": 25,
      "seller": { "type": "carrier", "id": 57, "name": "Prohaska, Farrell and Sauer", "rating": null, "rating_count": 0 },
      "transport_type_id": 1,
      "brand": "Scania", "model": "ja 5936",
      "year_manufactured": 2014, "year_commissioned": 2014,
      "vin": "8R1Y0E2H8W9E5X4D7", "vin_verified": false,
      "plate_number": null, "plate_hidden": true,
      "country_id": 156, "state_id": 2610, "city_id": 78841,
      "country": { "id": 156, "name": "Netherlands" },
      "state": { "id": 2610, "name": "Utrecht" },
      "city": { "id": 78841, "name": "Veldhuizen", "latitude": 52.07537, "longitude": 5.01234 },
      "price": "104738.28", "currency_id": 4, "price_type": "qatiy",
      "barter_allowed": false, "credit_allowed": false, "installment_allowed": true,
      "contact_phone": null,
      "mileage_km": 454021, "mileage_status": "original",
      "engine_condition_quick": "yaxshi", "transmission_condition_quick": "tamir_kerak",
      "tires_condition_quick": "yaxshi", "had_accident_quick": "bilmayman",
      "status": "faol", "completeness_percent": 82, "trust_score": 27,
      "published_at": "2026-09-22T10:22:20.000000Z", "created_at": "2026-09-22T10:22:20.000000Z"
    }
  ],
  "pagination": { "current_page": 1, "last_page": 16, "per_page": 1, "total": 16, "from": 1, "to": 1,
    "links": { "first": "...", "last": "...", "prev": null, "next": "..." } }
}
```

- **`contact_phone` is always `null` here** (recently fixed — it used to
  leak on this public endpoint; don't build any UI expecting a phone
  number from this response).
- `plate_number` is `null` whenever `plate_hidden` is `true` (the seller's
  choice) — show a "hidden" placeholder, not a blank field.
- `country_id`/`state_id`/`city_id` (raw ints) are kept for backward
  compatibility with the existing mobile app forms — **prefer the nested
  `country`/`state`/`city` objects** (with names, and `city` with
  lat/lng) for display; don't make the UI depend on both.
- `completeness_percent` / `trust_score` (0–100 each) are good candidates
  for a small quality badge on the card.
- price/mileage fields come back as **strings** (Laravel decimal cast) —
  parse before formatting/sorting client-side.

### Similar listings

`GET /api/truck-listings/{id}/similar?limit=10` — other publicly visible
listings of the **exact same `transport_type_id`** as `{id}` (e.g. other
"Tent Fura" trucks), excluding it itself, most recently published first.
`limit` (default 10, clamped 1–50). Same item shape as the main list
(`contact_phone` still always `null`). Unlike Transport Offer,
similarity here isn't route-based (a truck for sale has no route) — it's
category-based instead.

---

## 2. Transport Offer Dashboard

Active "I have free capacity on this route" posts (by Drivers and Carriers).

| Method | URL | Purpose |
|---|---|---|
| GET | `/api/dashboard/transport-offers` | Paginated list |
| GET | `/api/dashboard/transport-offers/{id}` | One offer's detail |
| GET | `/api/dashboard/transport-offers/{id}/similar?limit=` | Other offers on the exact same route |
| GET | `/api/dashboard/transport-offers/map?min_lat=&max_lat=&min_lng=&max_lng=&zoom=` | Map viewport (clustered pins) |
| GET | `/api/dashboard/transport-offers/popular-routes?limit=` | "Gavjum yo'nalishlar" — busiest routes, most-offered first |

**Filters**: `from_city_id`, `to_city_id` (or `from_city_ids`/
`to_city_ids`, comma-separated, for multi-city), `transport_type_id`,
`available_date`, `has_partial_cargo`, `min_price`, `max_price`,
`per_page`. Proximity: `near_lat`, `near_lng`, `radius_km`.

> ⚠️ **Different response envelope from the Truck Marketplace endpoints above.**
> This one is Laravel's default API Resource wrapping, not the project's
> usual `{success, message, data}` shape:

```json
{
  "data": [
    {
      "id": 15,
      "from": { "country_id": 207, "state_id": 1208, "city": { "id": 33931, "name": "Deza", "latitude": 41.46373, "longitude": -2.02046 } },
      "to":   { "country_id": 39,  "state_id": 873,  "city": { "id": 16980, "name": "Saint-Prime", "latitude": 48.58339, "longitude": -72.33244 } },
      "capacity_weight": "5.25", "capacity_volume": "26.78",
      "transport_type": { "id": 1, "name": "Labo" },
      "available_date": "2026-10-05",
      "has_partial_cargo": true,
      "additional_info": "Et laudantium ipsa reprehenderit enim dolores beatae tempora.",
      "price": "3157.29",
      "currency": { "id": 8, "code": "TMT" },
      "advance_amount": null,
      "payment_type": "transfer",
      "status": "active",
      "owner": { "type": "driver", "id": 33, "name": "Ramiro Herman", "rating": null, "rating_count": 0 },
      "updated_at": "2026-09-22T10:21:49.000000Z", "created_at": "2026-09-22T10:21:49.000000Z"
    }
  ],
  "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
  "meta": { "current_page": 1, "last_page": 8, "per_page": 2, "total": 15, "path": "...", "from": 1, "to": 2 }
}
```

- No `success`/`message` keys — check HTTP status instead (200 = ok).
- Pagination lives at top level under `meta`/`links`, **not** under
  `data.pagination` like the Truck Marketplace endpoints — write a small
  adapter if your frontend wants one unified "list response" shape across
  both dashboards.
- `from.city`/`to.city` (with lat/lng) is the only location detail — there
  is no exact address for a Transport Offer to begin with (a Driver's
  route is always city-level), so nothing was hidden here; this is just
  the offer's natural shape.
- There is a "Contact Offer Owner" action
  (`POST /transport-offers/{id}/contact`, `auth:driver,carrier`) that opens
  a real chat — **not exposed on this public dashboard** (it requires an
  authenticated actor on both ends). Don't build a "message the driver"
  button against this dashboard; that needs a logged-in Driver/Carrier
  session hitting the authenticated route instead.

### Similar offers / Popular routes / Map

Same **plain Laravel Resource envelope** as this section's main list (no `success`/`message`/`data.pagination`):

- `GET /dashboard/transport-offers/{id}/similar?limit=10` — other active
  offers on the exact same from-city/to-city route as `{id}`, excluding it
  itself, most recent first. `{ "data": [ /* same item shape as the list */ ] }`.
  Not paginated (top-N, `limit` default 10, clamped 1–50).
- `GET /dashboard/transport-offers/popular-routes?limit=10` — active
  offers grouped by from-city/to-city route, busiest first:
  ```json
  { "data": [
    { "from": {"city":{"id":52931,"name":"Metamórfosi"},"country":{"id":85,"name":"Greece"}},
      "to":   {"city":{"id":9122,"name":"Wervik"},"country":{"id":22,"name":"Belgium"}},
      "offer_count": 1 }
  ] }
  ```
  Field is `offer_count`.
- `GET /dashboard/transport-offers/map?min_lat=&max_lat=&min_lng=&max_lng=&zoom=` —
  viewport/zoom clustering:
  ```json
  { "data": [
    { "type": "transport_offer", "id": 1, "lat": 38.06576, "lng": 23.76356, "route": { "from": {"id": 52931, "name": "Metamórfosi"}, "to": {"id": 9122, "name": "Wervik"} }, "price": "2815.90", "currency_id": 15, "transport_type_id": 1 },
    { "type": "cluster", "lat": 41.3, "lng": 69.2, "count": 4 }
  ] }
  ```
  Pins are always at the offer's **origin city** coordinates — a Transport
  Offer has no more exact point to begin with; a `cluster` entry has
  no single detail to show until the viewer zooms in further and it
  resolves into individual pins. Only a single `transport_offer` pin
  carries `route` (`{from: {id,name}, to: {id,name}}`) — a `cluster`
  groups several offers that may each go to a different destination, so it
  has no one route to show; render the route label only on individual
  pins.

---

## Shared conventions across both

- A "city" object on TruckMarket and Transport Offer is `{ id, name,
  latitude, longitude }` — the city's own reference point, since neither
  has a more precise location to offer.
- `rating` is `null` (not `0`) when the poster/seller/driver has zero
  reviews — always branch on `null`, don't treat it as a numeric zero.
- All list endpoints are paginated — always send `per_page` explicitly
  rather than relying on the default (20), and read the actual page size
  back from the response (see envelope differences above) rather than
  assuming it matches what you asked for.
