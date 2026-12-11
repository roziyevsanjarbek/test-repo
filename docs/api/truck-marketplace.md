# Truck Marketplace API

Documents the new Truck Marketplace ("fura oldi-sotdi" — used-truck classifieds)
endpoints: a seller (Driver or Carrier — never Admin,
see below) posts a listing in two stages (a 2–3 minute "quick" form, then any
number of optional detail blocks), a buyer (no account needed) browses and
searches published listings, and an Admin moderates listings before they go
live.

This is a **brand-new** feature — it does not touch or reuse any existing
TransportOffer/TripDeclaration endpoint. See
`docs/architecture/truck-marketplace.md` for the full design rationale (why
the schema looks the way it does, what was adapted from the original
proposal, and what was verified end-to-end against a real database).

## The workflow

```
Seller (Driver | Carrier) submits the quick form
  -> TruckListing created, status: qoralama (draft), completeness ~40%
  -> Seller optionally fills any of the 12 detail blocks (engine, transmission,
     axle, brakes, electronics, fuel system, cabin, accident history, tires,
     suspension components, maintenance records, defects) and adds photos/
     videos/documents — in any order, over any timeframe, even after publishing.
     Each save recomputes completeness_percent and trust_score.
  -> Seller calls .../publish
       -> status: moderatsiyada is NOT automatic — publish sets status
          straight to faol (active) UNLESS your team decides listings must
          be admin-approved first, in which case wire publish to set
          moderatsiyada instead and use the Admin approve endpoint (see
          "Open decision" below — this is intentionally left to you).
  -> Buyer browses/searches PUBLIC endpoints (no auth) — only ever sees
     status: faol listings.
  -> Admin (separate, moderation-only surface) can review anything in
     moderatsiyada, approve (-> faol) or reject (-> qoralama, with a reason).
  -> Seller marks the listing sotilgan (sold) once it's off the market, or
     arxivlangan (archived) to hide it without deleting it.
```

> **Open decision for your team:** right now `POST /{guard}/truck-listings`
> creates a listing as `qoralama` and `.../publish` moves it straight to
> `faol` — nothing currently forces every listing through Admin moderation
> before it's public. If you want mandatory moderation, either (a) call
> `.../publish` from a step that instead sets `moderatsiyada` and rely on the
> Admin `approve` endpoint to reach `faol`, or (b) leave it as self-serve
> publish and reserve Admin moderation for reports/takedowns only. Nothing on
> the backend enforces either policy today — this is a product decision, not
> a backend limitation.

## Conventions shared with the rest of the API

- **Response envelope**: `{ "success": bool, "message": string, "data": {} }`
  — same as every other endpoint in this API. Paginated list endpoints add a
  `pagination` object (`current_page`, `last_page`, `per_page`, `total`,
  `from`, `to`, `links`).
- **Auth**: Sanctum bearer token, one guard per seller type —
  `auth:driver`, `auth:carrier`
  (both pre-existing guards, reused as-is — no new signup flow). Public
  browse/search endpoints need no token at all. Admin endpoints use
  `auth:admin`.
- **The exact same controllers serve both seller guards.** Every seller
  endpoint below is documented once as `/{guard}/truck-listings/...` — swap
  `{guard}` for `driver` or `carrier` and the
  request/response shape is byte-for-byte identical; only the bearer token's
  guard changes which "seller" ends up owning the listing.
- **Validation errors**: standard Laravel `422` with an `errors` object.
- **Ownership errors**: acting on a listing you don't own returns `403` with
  `message: "response.truck_listing.not_owner"`. No token at all on a
  seller-only route returns `401` (`response.truck_listing.unauthenticated`).
- **Not found**: `404`, standard Laravel model-not-found response.
- All enums are **PHP backed enums stored as plain strings** — no native DB
  `ENUM` type is used anywhere in this feature (see architecture doc §0.1).

## Enums used in request/response bodies

| Enum | Values |
|---|---|
| `ListingStatus` (`status`) | `qoralama`, `faol`, `sotilgan`, `arxivlangan`, `moderatsiyada` |
| `PriceType` (`price_type`) | `qatiy`, `kelishiladi` |
| `MileageStatus` (`mileage_status`) | `original`, `aniqlanmagan`, `ozgartirilgan`, `hujjat_bilan_tasdiqlangan` |
| `ConditionRating` (any `*_condition*`/`condition_rating` field) | `juda_yaxshi`, `yaxshi`, `ortacha`, `tamir_kerak` |
| `YesNoUnknown` (any `had_*`/`*_exists`/`*_done`/`*_repaired` field) | `ha`, `yoq`, `bilmayman` |
| `TransmissionType` | `mexanika`, `avtomat`, `robot` |
| `FuelType` | `dizel`, `benzin`, `gaz`, `gibrid`, `elektr` |
| `SeverityLevel` (`severity`) | `yengil`, `ortacha`, `jiddiy` |
| `MediaType` | `photo`, `video` |
| `MediaCategory` (`category`) | `old`, `orqa`, `chap`, `ong`, `salon`, `panel`, `motor`, `motor_raqami`, `vin`, `shina`, `rama`, `kabina`, `tirkama`, `nuqson`, `video_sovuq_ishga_tushirish`, `video_motor_ishlayotgan`, `video_kabina_paneli`, `video_harakatlanayotgan` |
| `DocumentType` (`doc_type`) | `tex_pasport`, `vin_hujjat`, `servis_hujjatlari`, `texnik_korik`, `bojxona_hujjatlari`, `servis_fakturalari` |
| `SuspensionComponentType` (`component_type`) | `amortizator`, `ressora`, `stupitsa`, `rul_tyagasi`, `sharnir`, `podshipnik`, `kardan`, `boshqa` |
| `TirePosition` (`position`) | `old`, `orqa`, `zapas` |

`transport_type_id` and `currency_id` are **not enums** — they're foreign
keys into the pre-existing `transport_types` and `currencies` lookup tables
(fetch the option lists from whatever lookup endpoint your app already uses
for those — nothing new was added for them).

---

## 1. Create + manage a listing

Base path: `/{guard}/truck-listings` where `{guard}` is `driver` or
`carrier`. Auth: `auth:{guard}`.

### `POST /{guard}/truck-listings` — quick create

The 2–3 minute form. Only `truck_listings`' own mandatory fields.

**Body**
```json
{
  "transport_type_id": 3,
  "brand": "Volvo",
  "model": "FH16",
  "year_manufactured": 2015,
  "year_commissioned": 2016,
  "vin": "YV2RT40A5FA123456",
  "plate_number": "01A123BC",
  "plate_hidden": true,
  "country_id": 1,
  "state_id": 12,
  "city_id": 45,
  "price": 45000,
  "currency_id": 2,
  "price_type": "kelishiladi",
  "barter_allowed": false,
  "credit_allowed": false,
  "installment_allowed": false,
  "contact_phone": "+998901234567",
  "mileage_km": 500000,
  "mileage_status": "aniqlanmagan",
  "service_history_exists": "ha",
  "engine_condition_quick": "yaxshi",
  "transmission_condition_quick": "yaxshi",
  "tires_condition_quick": "ortacha",
  "had_accident_quick": "yoq"
}
```
Required: `transport_type_id`, `brand`, `model`, `year_manufactured`,
`country_id`, `city_id`, `price`, `currency_id`, `contact_phone`,
`mileage_km`. Everything else is optional. See
`App\Http\Requests\TruckMarket\StoreTruckListingRequest` for exact rules.

- **Success 201**: the created [TruckListing](#truck-listing-object)
  (`status: qoralama`, `completeness_percent: 40`).

### `GET /{guard}/truck-listings` — my listings

Paginated, newest first. Query: `per_page?` (default 20).

### `GET /{guard}/truck-listings/{id}` — my listing detail

Owner-only. `403` if it belongs to another seller.

### `PATCH /{guard}/truck-listings/{id}` — update core fields

Any subset of the quick-create fields **except** `status`/seller — status
only ever changes via the dedicated endpoints below. See
`UpdateTruckListingRequest`. Recomputes `trust_score` afterwards (e.g.
changing `service_history_exists` can change the score).

### `DELETE /{guard}/truck-listings/{id}` — delete

Hard-deletes the listing and **cascades every detail block, media,
document, and trust-score log row with it** (all FKs are `cascadeOnDelete`).
There is no soft-delete/undo — prefer `.../archive` if you just want it off
the market.

### `POST /{guard}/truck-listings/{id}/publish`

`qoralama`/`moderatsiyada` → `faol`, sets `published_at` if not already set.
`422` if the listing is `sotilgan` or `arxivlangan`.

### `POST /{guard}/truck-listings/{id}/sold`

Any status → `sotilgan`. `422` if already `arxivlangan`.

### `POST /{guard}/truck-listings/{id}/archive`

Any status → `arxivlangan`. No further status change is possible from here
via these endpoints (delete the row if you truly need to undo it).

---

## 2. Detail blocks — 8 "one per listing" blocks

Each is `PUT` (full replace/upsert — call it again to overwrite the previous
values, there's no partial-patch semantics per block). All require the
listing to belong to the caller. Every call recomputes both
`completeness_percent` and `trust_score` on the parent listing.

| Endpoint | Body fields |
|---|---|
| `PUT /{guard}/truck-listings/{id}/engine` | `volume_l`, `engine_code`, `horsepower`, `fuel_type`, `euro_standard`, `engine_mileage_km`, `capital_repair_done`, `capital_repair_km`, `capital_repair_date`, `turbo_status`, `oil_consumption_note`, `oil_change_mileage`, `oil_change_date`, `condition_rating`, `notes` |
| `PUT /{guard}/truck-listings/{id}/transmission` | `transmission_type`, `gear_count`, `model`, `was_repaired`, `clutch_replaced`, `clutch_replaced_date`, `condition_rating` |
| `PUT /{guard}/truck-listings/{id}/axle` | `axle_type`, `reductor_type`, `ratio`, `oil_change_date`, `was_repaired`, `condition_rating`, `oil_leak` |
| `PUT /{guard}/truck-listings/{id}/brakes` | `has_abs`, `has_ebs`, `compressor_status`, `air_system_status`, `air_leak`, `pads_status`, `discs_or_drums_status`, `overall_condition` |
| `PUT /{guard}/truck-listings/{id}/electronics` | `check_engine_on`, `abs_fault`, `ebs_fault`, `adblue_fault`, `dpf_fault`, `scr_fault`, `retarder_fault`, `other_faults_note`, `diagnostics_done`, `diagnostics_date`, `diagnostics_service_name`, `fault_codes_note` |
| `PUT /{guard}/truck-listings/{id}/fuel-system` | `fuel_type`, `tank_capacity_l`, `adblue_present`, `adblue_system_original`, `dpf_original`, `dpf_serviced_or_replaced` |
| `PUT /{guard}/truck-listings/{id}/cabin` | `air_conditioner`, `autonomous_heater`, `heater`, `fridge`, `cruise_control`, `power_windows`, `power_seat`, `multifunction_wheel`, `multimedia`, `sleeping_berth`, `condition_rating` |
| `PUT /{guard}/truck-listings/{id}/accident-history` | `had_accident` (required), `part_affected`, `accident_date`, `severity`, `frame_damaged`, `cabin_replaced`, `airbag_deployed` |

**Example**
```
PUT /driver/truck-listings/2/engine
Authorization: Bearer <driver-token>
Content-Type: application/json

{ "horsepower": 480, "fuel_type": "dizel", "condition_rating": "yaxshi" }
```
```json
{
  "success": true,
  "message": "response.truck_listing.engine_detail_saved",
  "data": { "truck_listing_id": 2, "horsepower": 480, "fuel_type": "dizel", "condition_rating": "yaxshi", "...": "..." }
}
```

## 3. Detail blocks — 4 "many per listing" blocks

Each has `index`/`store`/`destroy`. `store` always **adds a new row**
(except `suspension-components`, see below); it doesn't replace existing
ones. `destroy` recomputes completeness (+ trust score where relevant).

| Endpoint | Notes |
|---|---|
| `GET/POST /{guard}/truck-listings/{id}/tires`<br>`DELETE .../tires/{tireId}` | Body: `position` (required), `brand`, `size`, `tread_percent` (0–100), `is_new`, `quantity` (default 1). |
| `GET/POST /{guard}/truck-listings/{id}/suspension-components`<br>`DELETE .../suspension-components/{componentId}` | Body: `component_type` (required), `condition_rating` (required). **Upsert by `component_type`** — POSTing the same type again updates its condition instead of creating a duplicate (there's a unique DB constraint per listing+type). |
| `GET/POST /{guard}/truck-listings/{id}/maintenance-records`<br>`DELETE .../maintenance-records/{recordId}` | Body: `part_name` (required), `action_taken` (required), `service_date`, `mileage_at_service`. |
| `GET/POST /{guard}/truck-listings/{id}/defects`<br>`DELETE .../defects/{defectId}` | Body: `component` (required), `description` (required), `severity` (required). **Disclosing defects earns positive trust points** — it is not held against the listing. |

## 4. Photos / videos

```
GET    /{guard}/truck-listings/{id}/media
POST   /{guard}/truck-listings/{id}/media
DELETE /{guard}/truck-listings/{id}/media/{mediaId}
```

`POST` is **multipart/form-data**, not JSON:

| Field | Type | Notes |
|---|---|---|
| `file` | file (required) | image (`jpg`/`jpeg`/`png`/`webp`) or video (`mp4`/`mov`/`3gp`), max 50 MB. `media_type` is derived automatically from the file's mime type — don't send it. |
| `category` | string (required) | one of `MediaCategory` above |
| `sort_order` | integer (optional) | display order, default 0 |

**Example response**
```json
{
  "success": true,
  "message": "response.truck_listing.media_added",
  "data": { "id": 9, "media_type": "photo", "category": "old", "sort_order": 0, "url": "https://.../storage/truck-listings/media/....jpg" }
}
```

## 5. Documents (tech passport, VIN document, etc.) — read this before wiring it up

```
GET    /{guard}/truck-listings/{id}/documents
POST   /{guard}/truck-listings/{id}/documents
DELETE /{guard}/truck-listings/{id}/documents/{documentId}
```

`POST` is **multipart/form-data**: `file` (required, `jpg`/`jpeg`/`png`/`pdf`,
max 20 MB), `doc_type` (required, one of `DocumentType` above).

**This is the one place in the whole API where the response shape
deliberately changes depending on who's asking:**

```json
// What the SELLER (owner) sees, and what a buyer sees, right after upload:
{ "id": 4, "doc_type": "tex_pasport", "is_redacted": false, "file_url": null, "original_file_url": "https://.../storage/...(only for the owner)" }
```

- `file_url` is **only ever populated once `is_redacted` is `true`** — until
  an Admin has manually reviewed the document and produced a
  privacy-scrubbed copy (passport number/address blurred), a buyer gets
  `file_url: null` and nothing else. There is currently **no automatic
  blurring** — an Admin uploads the redacted copy by hand via a separate
  admin-only endpoint (`POST /admin/truck-listings/documents/{documentId}/redacted-file`,
  not exposed to sellers or buyers). **Don't build a UI that shows the
  document as "ready" until `is_redacted` is `true` and `file_url` is
  non-null** — it may sit unredacted for a while after upload; show a
  "pending review" state instead.
- `original_file_url` is **only ever included for the listing's own
  owner**, never for a buyer, never before redaction happens for anyone but
  the owner. Don't cache or re-expose this field anywhere buyer-facing.

---

## 6. Public browse/search (buyer-facing, no auth)

```
GET /truck-listings
GET /truck-listings/{id}
```

Only `status: faol` listings are ever returned. `GET /truck-listings/{id}`
on a non-`faol` listing (or one that doesn't exist) returns `404` — a buyer
can't distinguish "draft" from "doesn't exist".

**`GET /truck-listings` query params**

| Param | Type | Notes |
|---|---|---|
| `transport_type_id` | integer | exact match |
| `brand` | string | exact match (not fuzzy — if you need fuzzy search, ask backend, it isn't implemented yet) |
| `state_id` | integer | exact match |
| `city_id` | integer | exact match |
| `price_min`, `price_max` | number | inclusive range |
| `per_page` | integer | default 20 |

Sorted newest-published first. Response objects hide `contact_person`-level
sensitive fields the same way the owner's own view would (plate number is
masked unless `plate_hidden` is `false`) — see
[TruckListing object](#truck-listing-object) below for exactly what a buyer
does vs. doesn't see.

---

## 7. Admin — moderation only (never a seller)

Base path: `/admin/truck-listings`. Auth: `auth:admin`.

### `GET /admin/truck-listings`
All listings, any status. Query: `status?` (one of `ListingStatus`), `per_page?`.

### `GET /admin/truck-listings/{id}`
Full detail, owner-view fields included (unmasked plate, `rejection_reason`,
document `original_file_url`).

### `POST /admin/truck-listings/{id}/approve`
Same effect as the seller's own `.../publish` (→ `faol`). Use this if your
team decides on mandatory pre-publish moderation (see the "Open decision"
note above).

### `POST /admin/truck-listings/{id}/reject`
Body: `reason` (required, string, max 500). Sets `status: qoralama` and
`rejection_reason` — the seller sees it in their own `GET
/{guard}/truck-listings/{id}` response and can fix + resubmit.

### `POST /admin/truck-listings/documents/{documentId}/redacted-file`
Multipart: `file` (required, `jpg`/`jpeg`/`png`/`pdf`, max 20 MB) — the
privacy-scrubbed copy an admin produced by hand. Sets `is_redacted: true`
and `file_url_redacted` to the uploaded file's URL; from that point on,
buyers can see it via the document's `file_url`.

---

## Reference: TruckListing object

```json
{
  "id": 2,
  "seller": { "type": "driver", "id": 1 },
  "transport_type_id": 3,
  "brand": "Volvo",
  "model": "FH16",
  "year_manufactured": 2015,
  "year_commissioned": null,
  "vin": null,
  "vin_verified": false,
  "plate_number": null,
  "plate_hidden": true,
  "country_id": 1,
  "state_id": 12,
  "city_id": 45,
  "price": "45000.00",
  "currency_id": 2,
  "price_type": "kelishiladi",
  "barter_allowed": false,
  "credit_allowed": false,
  "installment_allowed": false,
  "contact_phone": "+998901234567",
  "mileage_km": 500000,
  "mileage_status": "aniqlanmagan",
  "mileage_at_last_service": null,
  "service_history_exists": "ha",
  "engine_condition_quick": null,
  "transmission_condition_quick": null,
  "tires_condition_quick": null,
  "had_accident_quick": "bilmayman",
  "status": "faol",
  "rejection_reason": null,
  "completeness_percent": 55,
  "trust_score": 35,
  "published_at": "2026-09-15T07:13:44.000000Z",
  "created_at": "2026-09-15T07:13:44.000000Z"
}
```

`seller.type` is the app's morph-map alias — `"driver"` or `"carrier"`.

**Fields that differ for the owner vs. everyone else (buyer, other sellers):**
- `plate_number`: `null` unless `plate_hidden` is `false`, **or** the caller
  is the listing's own owner (owner always sees it in full).
- `rejection_reason`: only ever populated for the owner's own view.

`completeness_percent` (0–100) drives a "78% complete" progress UI: 40
points for having created the listing at all, +5 for each of the 12 detail
blocks/sections that has at least one row (engine, transmission, axle,
brakes, electronics, fuel system, cabin, accident history, suspension
components, tires, media, documents).

`trust_score` (0–100) is a separate signal — how much of what's disclosed
is independently meaningful (VIN verified +15, service history disclosed
+10, defects disclosed +10, accident history disclosed +10, diagnostics run
+10, maintenance history disclosed +10, documents verified/redacted +15, ≥5
photos/videos +10, 100% complete +10). It is **not** the same number as
completeness — a listing can be 100% "filled in" while still scoring low on
trust if none of those specific facts are verifiable, and vice versa. If you
want to show *why* a listing has the trust score it has, there's no public
endpoint for the point breakdown yet (`truck_listing_trust_score_logs` is
backend-only right now) — ask backend if the UI needs to display it.

---

## Endpoint summary

| Actor | Method | Path | Purpose |
|---|---|---|---|
| Seller | GET | `/{guard}/truck-listings` | My listings |
| Seller | POST | `/{guard}/truck-listings` | Quick create |
| Seller | GET | `/{guard}/truck-listings/{id}` | My listing detail |
| Seller | PATCH | `/{guard}/truck-listings/{id}` | Update core fields |
| Seller | DELETE | `/{guard}/truck-listings/{id}` | Delete (cascades everything) |
| Seller | POST | `/{guard}/truck-listings/{id}/publish` | → faol |
| Seller | POST | `/{guard}/truck-listings/{id}/sold` | → sotilgan |
| Seller | POST | `/{guard}/truck-listings/{id}/archive` | → arxivlangan |
| Seller | PUT | `/{guard}/truck-listings/{id}/engine` | Engine block |
| Seller | PUT | `/{guard}/truck-listings/{id}/transmission` | Transmission block |
| Seller | PUT | `/{guard}/truck-listings/{id}/axle` | Axle block |
| Seller | PUT | `/{guard}/truck-listings/{id}/brakes` | Brake system block |
| Seller | PUT | `/{guard}/truck-listings/{id}/electronics` | Electronics/diagnostics block |
| Seller | PUT | `/{guard}/truck-listings/{id}/fuel-system` | Fuel system block |
| Seller | PUT | `/{guard}/truck-listings/{id}/cabin` | Cabin features block |
| Seller | PUT | `/{guard}/truck-listings/{id}/accident-history` | Accident history block |
| Seller | GET/POST | `/{guard}/truck-listings/{id}/tires` | List/add tires |
| Seller | DELETE | `/{guard}/truck-listings/{id}/tires/{tireId}` | Remove a tire row |
| Seller | GET/POST | `/{guard}/truck-listings/{id}/suspension-components` | List/upsert suspension components |
| Seller | DELETE | `/{guard}/truck-listings/{id}/suspension-components/{componentId}` | Remove a component |
| Seller | GET/POST | `/{guard}/truck-listings/{id}/maintenance-records` | List/add maintenance records |
| Seller | DELETE | `/{guard}/truck-listings/{id}/maintenance-records/{recordId}` | Remove a record |
| Seller | GET/POST | `/{guard}/truck-listings/{id}/defects` | List/add disclosed defects |
| Seller | DELETE | `/{guard}/truck-listings/{id}/defects/{defectId}` | Remove a defect |
| Seller | GET/POST | `/{guard}/truck-listings/{id}/media` | List/upload photo or video |
| Seller | DELETE | `/{guard}/truck-listings/{id}/media/{mediaId}` | Remove media |
| Seller | GET/POST | `/{guard}/truck-listings/{id}/documents` | List/upload a document |
| Seller | DELETE | `/{guard}/truck-listings/{id}/documents/{documentId}` | Remove a document |
| Buyer (public) | GET | `/truck-listings` | Browse/search active listings |
| Buyer (public) | GET | `/truck-listings/{id}` | Listing detail |
| Admin | GET | `/admin/truck-listings` | All listings, any status |
| Admin | GET | `/admin/truck-listings/{id}` | Full detail |
| Admin | POST | `/admin/truck-listings/{id}/approve` | → faol |
| Admin | POST | `/admin/truck-listings/{id}/reject` | → qoralama + reason |
| Admin | POST | `/admin/truck-listings/documents/{documentId}/redacted-file` | Upload redacted document copy |

`{guard}` above is one of `driver`, `carrier` — same
controllers, same request/response shape, only the bearer token differs.
