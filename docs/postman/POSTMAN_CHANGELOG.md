# Postman Collection Changelog

## 2026-11-17 — Client role and the platform cargo marketplace removed

Nobody posts cargo on this platform any more; the only loads are EGS loads from the Zanjeer CRM
(`carrier/egs-loads*`, unchanged). The Client role is gone completely. Mobile guide:
`docs/api/client-cargo-removal-mobile.md`. Server DB cleanup: `docs/deploy/2026-11-17-remove-client-and-cargo.sql`.

- **Removed — Client:** every `client/*` route (auth, profile, dashboard, cargos, offers, tracking, documents,
  public-cargos, carriers, drivers), `client/{wallet,notifications,privacy-policy,truck-listings}*`, `admin/clients*`,
  the `client` guard (chat, reviews, broadcasting, `recipient.client.{id}`), `client.*` permissions; role/permission
  `guard_name` is `admin|carrier`.
- **Removed — cargo marketplace:** `driver/marketplace/cargos*`, `driver/marketplace/offers*`,
  `driver/marketplace/consent-requests*`, `driver/marketplace/assignments/{id}/decline`, `carrier/cargos*`,
  `carrier/offers*`, `carrier/assignments/{id}/review-client`, `dashboard/cargos*`, `lookup/cargo-document-types`;
  commands `cargo:expire-offers`, `cargo:release-unconfirmed-assignments`, `cargo:seed-bulk`.
- **Removed — transport offer requests (client side):** `POST transport-offers/{id}/requests`,
  `POST transport-offer-requests/{id}/withdraw`, `GET transport-offer-requests/{id}/requester`. Requests will come
  from another app through an API later; the owner side (`GET transport-offer-requests`, accept, reject, complete,
  reviews) stays. `transport-offers/browse*` is `auth:driver,carrier`.
- **Changed — trip jobs** (`carrier/trip-jobs*`, `driver/marketplace/trip-jobs*`): external only — no `cargo_id`, no
  `type` (and no `type` filter), no `cargo`; `cargo_name`, `from`, `to`, `loading_at` required; `route` always set.
- **Changed — trips** (`*/assignments*`): resource lost `cargo_id`, `cargo_offer_id`, `is_external_trip`, `cargo`;
  `price` = the trip job's pay. Tracking lost `cargo_id` and `required_documents`; status history lost `documents`;
  `POST driver/marketplace/assignments/{id}/status` takes no `documents[]` (`documents_collected` stays as a step).
  Trip reviews: driver <-> carrier only. Swapping the driver now notifies both drivers (notifiable `cargo_trip_job`);
  every status step notifies the carrier.
- **Changed — dashboards:** `GET dashboard/stats` lost `cargos`. `GET carrier/dashboard` lost `offers` and
  `trips.earnings`; `trend` = `{weeks: [{week, trips}]}`; `active_trips[].is_external` gone. `GET admin/dashboard`
  lost `users.clients`, `attention.clients_to_verify`, `market.cargos`, `market.offers_pending`, `trend[].clients`,
  `trend[].cargos`, activity `client_joined` / `cargo_posted`.
- **Changed — misc:** saved searches `search_type` = `transport_offer` only (no `filters.cargo_class`); review
  categories `payment_punctuality` and `accurate_cargo_info` removed; notification types for cargo offers, cargo
  cancel/update, consent and direct-driver assignments are no longer sent; driver push category `cargo` now means trips.
- Migrations: 15 removed, 5 edited (file names kept). Fresh install: `php artisan migrate`. Existing DB: run the SQL above.

## 2026-11-17 — Driver push notification settings

- New `GET driver/notifications/settings` and `PUT driver/notifications/settings` (auth:driver). Envelope
  `{success, message, data}`; both return `data {push_enabled, has_push_token, categories [{key, enabled, label,
  description}]}` — labels in the driver's `language`. Mobile guide: `docs/api/notification-settings-mobile.md`.
  - `PUT` is partial: `{push_enabled?: bool, categories?: {<key>: bool}}`. Keys:
    `cargo|saved_search|transport_offer|service|vacancy|trip_declaration|account|chat`; another key or a non-boolean →
    `422`. Categories keep their state while `push_enabled` is false.
  - Only the Expo push is skipped: the notification is still stored, listed and counted as unread.
- Needs migration `2026_11_17_100000_create_notification_preferences_table` (no row = everything on).

## 2026-10-21 — Truck parkings (IRU TRANSPark)

- New read-only truck parkings, the same four endpoints for carriers (`carrier/parkings`, auth:carrier) and drivers
  (`driver/parkings`, auth:driver). Envelope `{success, data}`, list adds `pagination`. Full guide:
  `docs/api/truck-parkings.md`.
  - `GET …/summary` → `{total, with_details, synced_at, source, countries [{code, name, flag, total}],
    services [{key, count}], security_levels {level: count}}`.
  - `GET …?search&country&services[]&min_security&min_comfort&lat&lng&radius_km&per_page` — paged; `services[]` must
    all match (`guard|fences|video|lighting|fuel|electricity|dangerous_goods|cafe|hotel|sanitary|wash|repair|medical`);
    with `lat`+`lng` nearest first and rows get `distance_km`.
  - `GET …/map?min_lat&max_lat&min_lng&max_lng&zoom` (+ the same filters) → `[{type: cluster, lat, lng, count}` |
    `{type: parking, id, lat, lng, name, security_level, comfort_level}]`.
  - `GET …/{id}` → a parking `{id, name, company, country {code, name, flag}, latitude, longitude, address,
    nearest_town, zip, road, security_level, comfort_level, assessment (self_assessed|certified|null), services[],
    slots, tariff {hour, day, currency}, contacts {phone, email, website}, distance_km, source, synced_at}` + `nearby`
    (≤ 6 within 50 km).
- New command `transpark:sync {country?*} [--no-details] [--details-limit=1000] [--details-days=90]`, scheduled daily
  at 01:00 (log `storage/logs/transpark_sync.log`). Needs migration `2026_10_21_100000_create_truck_parkings_table`.

## 2026-10-12 — Admin dashboard

- New `GET admin/dashboard?days=7|30|90` (auth:admin; default 30, other values `422`). Envelope `{success, data}`:
  - `period {days, from, to}`.
  - `users {drivers {total, new, prev, pending, verified, incomplete}, carriers {total, new, prev, pending, approved,
    rejected}, clients {…same as carriers}}` — each role `null` without its permission (`driver.view|driver-verify.view`,
    `carrier.view`, `client.view`). `new` = joined in the period, `prev` = the period before.
  - `services {by_status {pending_review, waiting_payment, payment_approved, approved, rejected, cancelled},
    open_by_type [{type, count}], new, prev, revenue [{currency, amount, count, prev}]}` — revenue = services paid
    (`paid_at`) in the period, per currency.
  - `payments {completed {count, amount}, completed_prev, pending {count, amount}, wallet_top_ups}` — Click (UZS).
  - `market {cargos {open, assigned, in_progress, delivered, cancelled, new, prev}, trips_active, trips_finished,
    offers_pending, transport_offers_active, transport_requests_pending, vacancies_published, vacancy_applications_new,
    trip_jobs_published, truck_listings {active, draft, sold, archived}}`.
  - `support {unclaimed, total}`; `reviews {new, average, reports_pending}` (`null` without `review.view`).
  - `trend [12 × {week (Monday), drivers, carriers, clients, cargos, services}]` oldest first (`null` per role without
    permission).
  - `attention {drivers_to_verify, carriers_to_verify, clients_to_verify, services_to_review, services_to_finish,
    support_unclaimed, review_reports, truck_listings_draft}`.
  - `activity [{type: driver_joined|carrier_joined|client_joined|service_created|service_paid|cargo_posted|
    support_opened, id, title, meta, at}]` — latest 14, newest first.

## 2026-10-12 — Admin support inbox and admin profile

- `GET chat/conversations` rows gain `is_unclaimed_support` — `true` for an admin looking at a support chat no admin has
  answered yet (any admin may open it; the first reply takes it). Use `?type=support` for the support inbox.
- Admin profile, now open to every signed-in admin (the `admin.profile.*` permissions are no longer required for one's
  own profile):
  - `GET admin/profile` → `{admin: {…the admin with roles.permissions as before, avatar_url, stats {support_tickets,
    support_messages, unclaimed_support}}}`.
  - `PUT admin/profile` `{name, email, password?, password_confirmation?, current_password?}` — e-mail must be unique;
    a different e-mail or a new password needs `current_password` (`422` otherwise); a new password (min 8) deletes the
    admin's other tokens. Returns `data` = the same shape as `admin` above.
  - `POST admin/profile/avatar` (multipart `avatar`: jpg/png/webp ≤ 5 MB) and `DELETE admin/profile/avatar` — the photo
    users see next to the admin's name in support chats.

## 2026-10-12 — EGS loads on the map

- New `GET carrier/egs-loads/map?search=` (auth:carrier) — `{loads [rows exactly like carrier/egs-loads], scanned}`:
  the newest 300 CRM loads (3 pages × 100, `filter[cargo_name]` when searching), keeping only those with a loading
  point (`from_lat`/`from_lng`, not 0,0). Cached 5 minutes per search. CRM down → `502` like the list.

## 2026-10-12 — Carrier profile page

- New `GET carrier/profile` — the carrier (`CarrierResource` with `locations[].contacts[]`, `logo`, `vehicles_count`
  (not sold), `employees_count` (active)) plus `stats {vehicles, drivers, trips_finished, vacancies_published, rating,
  reviews, member_since}`. `auth/me` now fills `vehicles_count` / `employees_count` too (they were always 0).
- `PATCH carrier/profile` (also `POST`, for multipart with `logo`) — fixes and additions:
  - `company_name` and `state_incorporated` are now actually saved (they were validated and dropped); `company_name`
    can't be empty.
  - Only sent fields change: `website`, `state_incorporated`, `business_started_at` can be cleared with `null`.
  - New `business_started_at` (Y-m-d, not in the future) and `remove_logo` (bool).
  - `password` or a different `email` needs `current_password` (`422 current_password` when missing or wrong). A new
    password deletes every other token of the carrier; the current one stays.
- Locations: another carrier's location is now `404` (was `403`); deleting the primary office makes the oldest
  remaining one primary.
- New contacts at an office: `POST carrier/profile/locations/{location}/contacts` `{first_name, last_name, title?,
  phone? | email?, is_primary?}` (phone or email required; the first contact is primary), `PATCH
  carrier/profile/contacts/{contact}`, `DELETE carrier/profile/contacts/{contact}` (deleting the primary promotes the
  oldest). One primary per office. All return the carrier like `PATCH carrier/profile`.

## 2026-10-12 — Service reminders on the dashboard

- `GET carrier/dashboard` → `attention` gains `service_overdue`, `service_soon` (oil / tire / inspection jobs past or
  within 500 km / 14 days of their next due) and `vehicles_in_repair`.
- `GET carrier/vehicles?service_due=1` — only vehicles with an overdue or soon-due job.
- New scheduled command `vehicle-service:remind` (daily 09:00): carrier notification `vehicle_service_soon` /
  `vehicle_service_overdue`, `notifiable_type = vehicle_service_record` (the record; its `vehicle_id` via
  `GET carrier/service-records/{id}`). Message ":plate — :job: :left." in the carrier's language. Sent once per record per
  state; editing the record makes it eligible again. Needs the scheduler (`schedule:run` in cron) on the server.

## 2026-10-12 — Vehicle service log (oil, tires, repairs)

New tables `vehicle_service_records`, `vehicle_service_items` (migrations 2026_10_12_100000/100001). All auth:carrier,
own vehicles/records only (others `404`). Envelope `{success, data}` (+ `pagination` on lists).

- Record `{id, vehicle_id, vehicle?, type, performed_at, completed_at, in_repair, repair_days, mileage_km, service_place,
  cost, currency {id, code}, next_due_km, next_due_date, details, notes, items[], files [{id, name, url, mime_type,
  size}], created_at, updated_at}`. `type`: `oil_change | tire_change | repair | inspection | other`.
  - `repair`: `completed_at` = day it left the workshop (empty = still in); `items[]` (≥1) `{component: engine|gearbox|
    clutch|brakes|suspension|steering|electrics|cooling|fuel_system|exhaust|cabin|body|trailer|other, action: replaced|
    repaired|adjusted|checked, part_name, cost, quantity}`.
  - `tire_change`: `items[]` (≥1, each wheel once) `{axle 1–8 (1 = front), side: left|right|spare, place: outer|inner
    (twin wheels), tire_brand, tire_size, is_new}`; spare = no axle/place.
  - `oil_change`: `details {oil_brand, viscosity, liters, filters [oil|air|fuel|cabin]}`.
  - `oil_change`, `tire_change`, `inspection`: `next_due_km` (> mileage_km) / `next_due_date` (> performed_at).
  - Fields that don't fit the type → `422` (`prohibited`). `performed_at` not in the future; `cost` needs `currency_id`.
- `GET carrier/vehicles/{id}/service-records?type=&per_page=` — one vehicle's log, newest first.
- `POST carrier/vehicles/{id}/service-records` — JSON or multipart with `files[]` (≤10, jpg/png/webp/heic/pdf, 10 MB).
- `GET|PATCH|DELETE carrier/service-records/{id}` — PATCH replaces the whole record (items too); `type` can't change.
- `POST carrier/service-records/{id}/files` (`files[]`), `DELETE carrier/service-records/{id}/files/{fileId}`.
- `GET carrier/vehicles/{id}/service-summary` — `{vehicle {id, plate_number, mileage, status}, oil_change, tire_change,
  inspection, repair {open {id, performed_at, days, service_place} | null, last {id, performed_at, completed_at} | null},
  attention: overdue|soon|null, counts {type: n}, costs [{currency, amount}]}`. Each of oil/tires/inspection = latest
  record `{id, performed_at, days_ago, mileage_km, km_since, next_due_km, next_due_date, km_left, days_left, due:
  overdue|soon|ok|null}`; soon = ≤ 500 km or ≤ 14 days; km counted from the vehicle's current `mileage`.
- `GET carrier/service-records?type=&vehicle_id=&search=` — the whole fleet's log (`search`: plate, place, notes).
- `GET carrier/service-records/attention` — `{due [{vehicle {id, plate_number, brand, model}, type, …entry}] overdue first,
  in_repair [{vehicle, id, performed_at, days, service_place}]}`; sold vehicles left out.
- Vehicle status follows the log: an open repair sets `repair`; closing (`completed_at`) or deleting the last open repair
  sets `active`. A sold vehicle can't get an open repair (`response.vehicle_service.sold`); one open repair per vehicle
  (`response.vehicle_service.repair_open`). While a repair is open: `PATCH carrier/vehicles/{id}` with another status →
  `422 response.vehicle.repair_open`; `POST carrier/vehicle-rentals` → `422 response.vehicle.in_repair`; assigning it to
  a trip or a trip job → `422 "That vehicle is in repair."`.
- A record's `mileage_km` above the vehicle's `mileage` raises the vehicle's.
- `GET carrier/vehicles` and `GET carrier/vehicles/{id}` rows get `service` = the summary above (without counts/costs).

## 2026-10-12 — Fuel stations for carriers

All auth:carrier, envelope `{success, data}`. `fuel` = fuel group `diesel|petrol|lpg|methane|adblue|electric` (OSM's free-form
types are folded into these: `hgv_diesel`, `diesel:class2`… → diesel; `octane_95`… → petrol; `cng`, `metan`… → methane);
anything else `422`. Station row: `{id, name, brand, country {code, name, flag} | null, latitude, longitude, address,
fuels [groups], fuel_types [raw OSM values], distance_km | null, synced_at}` — placeholder brands (`АЗС`, `Independent`)
come back as `null`.

- New `GET carrier/fuel-stations/summary` — `{total, named, with_fuels, synced_at, fuels [{key, count}], countries
  [{code, name, flag, total, fuels {diesel, petrol, lpg, methane, adblue, electric}}], brands [{brand, count}] (top 12)}`.
  Fuel counts are stations, each counted once per group. Cached for an hour per data version.
- New `GET carrier/fuel-stations?search=&country=&fuel=&brand=&lat=&lng=&radius_km=&per_page=&page=` — paged
  (`pagination`), `search` matches name / brand / address. With `lat`+`lng` (both required together) nearest first and
  `distance_km` filled; `radius_km` (1–2000) cuts by distance. Otherwise named stations first.
- New `GET carrier/fuel-stations/map?min_lat=&max_lat=&min_lng=&max_lng=&zoom=&country=&fuel=&brand=` (`zoom` default 6)
  — points for the visible area: `{type: cluster, lat, lng, count}` / `{type: station, id, lat, lng, name, brand}`.
  Clustered on a ~64 px grid at that zoom (so clusters don't overlap and every station in view is counted, no 500-group
  cut like the public `fuel-stations/map`); from zoom 14 single stations only (up to 500).
- New `GET carrier/fuel-stations/{id}` — the row plus `nearby[]`: up to 6 stations within 30 km, nearest first.
- Public `fuel-stations/*` unchanged.

## 2026-10-12 — Border checkpoints for carriers

- New `GET carrier/checkpoints?date=Y-m-d` (auth:carrier; bad format `422`). No `date` = the latest day that has queue
  records (not later than today). Envelope `{success, data}`:
  - `date`, `dates[]` (up to 31 days that have records, newest first), `updated_at` (last scrape that day).
  - `summary {checkpoints, with_queue, in_queue, passed, canceled, busiest {id, name, in_queue} | null}`.
  - `checkpoints[]` — every checkpoint, most trucks in queue first: `{id, name, country {code, name, flag} | null,
    latitude, longitude, in_queue, passed, canceled, updated_at, week [7 in_queue counts, oldest first, ending on date]}`.
    Coordinates can be `null`.
  - `my_vehicles[]` — the carrier's own trucks in that day's queues (plates compared without spaces/dashes, any case):
    `{vehicle_id, plate_number, checkpoint {id, name}, status, time_slot_start, time_slot_end}`.
- New `GET carrier/checkpoints/{id}?date=Y-m-d` — `{date, checkpoint {…same row without week}, hours [24 × {hour,
  in_queue, passed, canceled}], days [14 × {date, in_queue, passed, canceled}, oldest first]}`.

## 2026-10-12 — Carrier dashboard

- New `GET carrier/dashboard?days=7|30|90` (auth:carrier; default 30, anything else `422`). Envelope `{success, data}`:
  - `period {days, from, to}`.
  - `trips {active, in_transit, awaiting_confirmation, needs_driver, finished, finished_prev, earnings [{currency, amount,
    prev}]}`. Finished = not cancelled and `completed` or past the `delivered` tracking step; a delivered trip is no
    longer active. Earnings = accepted offer (or cargo final price) per currency, never summed across currencies;
    `prev` = the period before. External one-trip jobs add trips but no earnings.
  - `offers {pending, sent, accepted, rejected, win_rate}` — `win_rate` = accepted ÷ (accepted + rejected) answered in
    the period, `%` or `null`.
  - `rating {average, count, unanswered}`.
  - `trend {currency, weeks [{week, trips, earnings, offers_sent, offers_accepted}]}` — 12 weeks oldest first, `week` =
    Monday; earnings only in `currency` (the one with the most money in the window).
  - `active_trips[]` (up to 6) `{id, status, step, stage 0-4, step_at, from {city, country}, to, loading_at,
    unloading_at, driver {id, name}, plate_number, price {amount, currency}, is_external}` — `step` = latest tracking
    status, `stage`: 0 pickup, 1 loaded, 2 on the road / border, 3 arrived / unloading, 4 delivered.
  - `fleet {vehicles {active, inactive, repair, sold, total, on_trip}, drivers {active, paused, ended, terminated,
    on_trip}}`.
  - `hiring {vacancies_published, new, late, received, hired, funnel [{status, count}]}` (funnel = pipeline stages).
  - `market {transport_offers_active, transport_requests_pending, truck_listings_active, trip_jobs_published,
    trip_applications_pending}`.
  - `attention {trips_to_confirm, trips_without_driver, new_applications, late_applications, trip_applications,
    transport_requests, reviews_unanswered}`.

## 2026-10-10 — EGS loads for carriers

- New `GET carrier/egs-loads?page=&search=` (auth:carrier; `search` = cargo name, sent to the CRM as `filter[cargo_name]`) — loads from the EGS chain (Zanjeer CRM), one CRM page per
  request. Envelope `{success, data, pagination}`; row `{id, title, from_address, to_address, from_lat, from_lng,
  transport_type_name, count_of_cars, loading_at, addresses [{address, is_from}] (loading stops first), operator {name, phone,
  email}}`. The CRM has no single-load endpoint — show a load from its list row. Read-only — the carrier calls the
  operator. `502` when the CRM does not answer.
- Needs `ZANJEER_API_TOKEN` (and optionally `ZANJEER_API_URL`, default `https://crm.zanjeer.uz/api/v1`) in `.env`.

## 2026-10-09 — Driver hiring pipeline (vacancy applications)

Mobile guide: `docs/api/vacancy-hiring-mobile.md`.

- **Statuses.** `vacancy_applications.status` is now one of `pending`, `screening`, `interview`, `documents`,
  `trial`, `offer`, `hired`, `rejected`, `withdrawn`, `reserve`. **`invited` is gone — it is `interview`** (old
  rows were migrated). `?status=invited` still filters interview; `change-status` still accepts `invited`. Final:
  `hired`, `rejected`, `withdrawn`. Stages only move forward; `hired` only from `offer`, when the driver accepts.
- Every application (carrier and driver) carries `status_changed_at`, `stage_deadline_at` (stage SLA: pending 24 h,
  screening 48, interview 72, documents 96, trial 120, offer 72), `is_late`, `interview {at, format, address,
  note}|null`, `offer {salary, currency, pay_period, start_date, expires_at, is_expired, note, responded_at}|null`;
  lists add `documents_summary {total, approved, to_review[, to_send]}`; detail adds `documents[]` (`{id, type,
  status, comment, uploaded_at, reviewed_at, file{id,name,url,mime_type,extension}|null}`) and `events[]`
  (timeline `{from_status, to_status, note, actor{type,id,name}, created_at}`). `vacancy.carrier {id,
  company_name}` when loaded.
- **Vacancies (carrier).** `POST/PATCH carrier/vacancies` accept `license_categories[]` (`B,BE,C,C1,CE,C1E,D,DE`),
  `min_experience_years`, `required_documents[]` (`passport, driving_license, medical_certificate,
  criminal_record, international_license, adr_certificate`), `has_trial`, `state_ids[]` (provinces; absent =
  unchanged, `[]` = cleared). Responses add those plus `states[{id,name}]`; carrier list/show add `funnel {views,
  applications, interviewed, hired, new, late, documents_to_review}`. Driver vacancy list/show return the same
  requirement fields and `states`.
- New `GET lookup/states?country_id=236` — provinces.
- **Carrier applications** (`carrier/applications`): `GET /` adds `group=active|closed`, `late=1`, row `match
  {score|null, license_match|null, missing_licenses, experience_years, rating}`; new `GET /board?vacancy_id=`
  (`statuses[{status,count,late,sla_hours,is_final}]`, `active`, `late`); `GET /{id}` adds `warnings[]`
  (`employed_elsewhere` with `carrier_name`); new `GET /{id}/events`, `PATCH /{id}/move {status:
  screening|documents|trial|reserve, note}`, `POST /{id}/interview {at, format: phone|office|online, address,
  note}`, `POST /{id}/documents {types[]}`, `PATCH /{id}/documents/{document} {status: approved|returned,
  comment (required when returned)}`, `POST /{id}/offer {salary, currency, pay_period: monthly|weekly|daily|hourly,
  start_date, expires_at, note}`, `POST /{id}/reject {reason}`. Entering `documents` requests the vacancy's
  `required_documents` automatically.
- **Driver applications** (`driver/applications`): `GET /` adds `group=active|closed`; `GET /{id}` returns the
  timeline, documents, interview and offer; new `POST /{id}/withdraw {note}`, `POST /{id}/documents/{document}`
  (multipart `file` jpg/png/webp/heic/pdf ≤ 10 MB, or `driver_file_id` of the driver's own document), `POST
  /{id}/offer/accept`, `POST /{id}/offer/decline {note}`. **`DELETE /{id}` no longer deletes — it withdraws.**
  Applying again after withdrawing brings the same application back to `pending` (still 409 otherwise).
- `POST/PATCH driver/resume` accept `license_categories[]`; the resume returns it.
- Errors (`message.key`): `response.vacancy_application.invalid_transition {from,to}`, `.trial_disabled`,
  `.closed {status}`, `.interview_not_allowed {status}`, `.document_not_expected {status}`,
  `.document_not_uploaded {status}`, `.return_comment_required`, `.no_open_offer`, `.offer_expired`;
  `response.employee.already_active`.
- Notifications (`?filter=vacancy`, `notifiable` = the vacancy): to the driver `vacancy_application_screening`,
  `_invited` (interview), `_interview_rescheduled`, `_documents_requested`, `_document_returned`, `_trial`,
  `_offer`, `_reserve`, `_hired`, `_rejected`; to the carrier `_received`, `_document_uploaded`, `_offer_accepted`,
  `_offer_declined`, `_withdrawn`.
- **Fixes.** `GET driver/vacancies` and `GET driver/vacancies/{id}` returned **another driver's** application as
  `my_application` (the first application of the vacancy) — now only the caller's own. `GET/POST driver/resume`
  answered 500 for any resume with transport types (`TransportType` was missing from the morph map). Files sent
  with an application are stored as `vacancy_<type>` and never count as verification documents.

## 2026-10-07 — "My reviews" page

- New `GET reviews/mine` (driver, carrier, client — always the caller): `?direction=received` (default — about me,
  visible ones only) or `given` (written by me, taken-down ones included with `is_visible: false`); filters
  `rating` (1-5), `replied` (0/1, received); `per_page` ≤ 100. Laravel resource page `{data, links, meta}`.
- New `GET reviews/mine/summary` → `{average, count, distribution{5..1}, categories{key: avg|null}, unanswered,
  given}` — `categories` lists exactly the aspects this kind of user is rated on.
- Review items (everywhere): `context` `{type, id, title}` when the deal is loaded — `title` is the trip route
  ("Toshkent → Samarqand") for cargo assignments, cargos and transport offer requests; `is_visible`. On
  `reviews/mine` also `my_report` (`{status}` of my complaint, or `null`).

## 2026-10-07 — Support chat for carriers and clients

- `POST chat/support` is open to **carriers and clients** too (it was driver-only, 403
  `response.chat.support_drivers_only`). Each user gets their own ticket, the same way a driver does; admins see it
  in the support queue under the company / client name. An admin calling it → 403
  `response.chat.support_not_for_admins`.

## 2026-10-07 — Chat: public sender card, safer sending, unread counts

- **Messages no longer carry the raw sender row.** Everywhere a message is returned (`GET chat/conversations/{id}`,
  `POST …/messages`, `PUT chat/messages/{id}`, both searches) `sender` is now `{id, type, name, avatar{id,url}|null}`
  — before, a driver's `phone_number`, `fcm_token`, `telegram_chat_id` (and a carrier's `email`, `tin`) reached
  everyone in the chat. `sender_type` / `sender_id` and the other message fields are unchanged. **Mobile: read the
  name from `sender.name`** (not `sender.fio` / `sender.company_name`).
- Messages also carry `reply_to` (`{id, type, preview, is_deleted, sender{…}}`) and, in `show` and on send,
  `is_read` (someone else has read it).
- `GET chat/conversations`: each row has `unread_count`, `last_message_mine` and `participant` (the other side of
  a private chat, same card as `sender`; `null` for groups). `show` returns `conversation.participant` too.
- `POST …/messages`: `type=system` is refused (422 — the server writes those itself); `text` needs a non-empty
  `message`; `location` needs `latitude`/`longitude`. A non-participant gets 403 **before** the file is stored.
- `POST chat/conversations/private` with yourself → 422 `response.chat.cannot_chat_with_yourself`.
- Deleting a message broadcasts `.support.message.deleted` `{id, conversation_id}` on `support.{conversationId}`.
- Personal channels `driver.{id}`, `carrier.{id}`, `client.{id}`, `admin.{id}` now check the guard: driver #43
  could subscribe to `carrier.43` (and hear its `chat.unread.updated`).
- `POST chat/conversations/{id}/mute` without `until` now mutes until unmuted (`muted_until: null`). It stored
  `now()`, which counted as already expired, so a plain mute never held.
- `.support.message.sent` also carries `reply_to_id`.

## 2026-10-07 — Truck market: photos, details and contact for buyers

- `GET truck-listings` (public browse): each row now has `cover_url` (first photo), `media_count`,
  `transport_type{id,name,image_url}` and `currency{id,code,symbol}`. New filters: `search` (brand/model),
  `country_id`, `currency_id`, `year_min`, `year_max`, `mileage_max`, `seller_type`; `sort` =
  `price_asc|price_desc|year_desc|mileage_asc` (default newest). `per_page` capped at 100.
- `GET truck-listings/{id}` (public detail): adds `media[]` (`{id, media_type, category, sort_order, url,
  mime_type}`), `documents[]` (admin-redacted ones only), `details{engine, transmission, axle, brakes,
  electronics, fuel_system, cabin, accident_history, suspension_components, tires, maintenance_records,
  defects}` (each `null`/`[]` when not filled) and **`contact_phone`** — the list never carries it.
- `{guard}/truck-listings` (my listings): `status` filter, same list fields as above. `show` / `update`
  return the full detail (media, all documents, details). Document `original_file_url` is now a signed
  30-minute URL — the plain one always answered 403.
- `PATCH {guard}/truck-listings/{id}` also accepts `transport_type_id`, `year_manufactured`,
  `year_commissioned`, `vin`, `country_id`, `state_id`, `city_id`. Changing `vin` resets `vin_verified`.
- `POST {guard}/truck-listings/{id}/publish` on a listing in moderation → 422
  `response.truck_listing.in_moderation` (only an admin approves/rejects it).
- `DELETE {guard}/truck-listings/{id}` also removes the photos/documents' files and attachment rows.
- `POST {guard}/truck-listings`: sending `null` for `mileage_status`, `service_history_exists`,
  `had_accident_quick`, `price_type`, `plate_hidden` or the `*_allowed` flags now falls back to the default
  (it was a 500), and the response carries those defaults and `status` (they came back `null`).

## 2026-10-07 — Transport offers are booked by clients

- **Only a client sends a request** to a transport offer: `POST transport-offers/{id}/requests` and
  `POST transport-offer-requests/{id}/withdraw` are now `auth:client` (a driver/carrier gets 401; the action
  also refuses a non-client with 422 `response.transport_offer.only_clients_request`).
- Browsing (`transport-offers/browse`, `/browse/map`, `/browse/{id}`, `/{id}/contact`) is open to clients too
  (`auth:driver,carrier,client`). Posting and managing offers stays `auth:driver,carrier`.
- `GET transport-offer-requests`: the `role` param is gone — a client gets the requests it sent, a
  driver/carrier the requests to its offers. `complete` and `reviews` accept all three guards.
- New `GET transport-offer-requests/{id}/requester` (offer owner only): the client's card —
  `{id, name, type, is_verified, contact_person_name, phone_number, website, city, country, avatar, rating,
  rating_count, stats{transport_requests, completed_deals, cargos_posted}, member_since}`. `phone_number`
  is `null` until the request is accepted. Reviews: `GET reviews?reviewee_type=client&reviewee_id=…`.
- Reviews: `reviewer.name` / `reviewee.name` are filled for carriers and clients (display name).

## 2026-10-07 — Transport offers for carriers

- `Transport offers > Store / Update`: `advance_amount` may not exceed `price` (on update: the new price if
  sent, otherwise the stored one) → 422 on `advance_amount`. Store and update now return `from.city` /
  `to.city` / `transport_type` / `currency` (they were missing from the response).
- `Transport offers > My list`: new `requests_count` and `pending_requests_count`.
- `owner.name` (browse) and `requester.name` (requests) are filled for carriers (company name); they were
  `null` because only `name`/`fio` were read. `requester` also carries `rating` and `rating_count`.
- `per_page` is capped at 100 on my offers, browse and requests.

## 2026-10-07 — Carrier cargo market and assignments

- `Carrier > Assignments > Tracking`: `driver_location` is only returned while the assignment is active
  (assigned / accepted / started); after it is completed or cancelled it is `null`. Before, the carrier
  could keep following a driver's live position after the trip ended.
- `Carrier > Assignments > List / Show`: new `price` `{amount, advance_amount, currency}` — the accepted
  offer for a platform cargo, or the trip job's pay for a one-off trip. `driver.phone_number` is included
  for the carrier that owns the assignment.
- `Carrier > Cargos > List`, `Carrier > Offers > List`, `Carrier > Assignments > List`: `per_page` is capped at 100.

## 2026-10-07 — Carrier one-trip jobs

- `Carrier > Trip jobs > Create / Update`: `vehicle_id` is an integer (it was validated as a
  string, so a numeric vehicle id was rejected). The vehicle must still belong to the carrier.
- `Carrier > Trip jobs > Update`: `advance_amount` may not exceed the pay (the new `pay_amount`
  if sent, otherwise the stored one) → 422 on `advance_amount`.
- `Carrier > Trip jobs > List / Show`: new `pending_applications_count` next to `applications_count`.
- `Carrier > Trip jobs > Applications`: `data[].driver` now carries `phone_number`, `avatar{url}`,
  `rating`, `rating_count` and `experience_years` (was only `id`, `name`).
- `Carrier > Trip jobs > Applications` (list): each row has `history_summary`
  `{workplaces, months, fired, employer_rating, employer_reviews, employed_now}` — the driver's work
  history in one line, so a long applicant list can be compared without opening each one.
  `per_page` is capped at 100.
- `Lookup > Cities`: each city has `latitude` / `longitude` (needed for a trip's `from` / `to`).

## 2026-10-07 — Carrier fleet and employee fixes

- `Carrier > Vehicles` (list/show/update/delete) is scoped to the authenticated carrier.
  The list ignores `carrier_id` and never returns another carrier's vehicles; show/update/delete
  of another carrier's vehicle → 404 (before, any carrier could read, edit or delete any vehicle).
- `Carrier > Vehicles > Create` returns the real `data.id` (was `null`).
- `Carrier > Vehicles > List`: new filter `assigned` (`1` = has a driver now, `0` = free);
  `search` also matches the assigned driver's name. `data[].active_rental.driver` =
  `{id, fio, phone_number, avatar}`; `data[].carrier.name` is the company name.
- `Carrier > Vehicles > Delete`: a vehicle with an active rental → 422 `response.vehicle.has_active_rental`.
- `Carrier > Vehicle rentals > Create`: only an **active** rental blocks the vehicle (a cancelled one
  no longer does). A driver who already has an active rental on this carrier's vehicles →
  422 `vehicle_rental.driver_has_active`. The response carries `status: "active"`.
- `Carrier > Vehicle rentals` (list/show/create/update) answer through a resource:
  `{id, vehicle_id, driver_id, status, started_at, ended_at, notes, vehicle{id, plate_number, brand, model,
  transport_type_id}, driver{id, fio, phone_number, avatar}}`. Before, the raw driver row was returned,
  including `fcm_token` and `telegram_chat_id`.
- `Carrier > Employees > Update`: moving an active employee to `ended` / `terminated` sets
  `ended_at` (today if not sent) and completes the driver's active rental of this carrier's vehicle.
- `Carrier > Employees > List`: `search` also matches the driver's name and phone.
- `Carrier > Employees > Store with driver`: `employee_number` is now really generated when omitted
  (the previous entry said so, but the code did not do it).
- `Carrier > Applications > List`: `data[].driver.resume.transport_types` is included.

## 2026-10-07 — Carrier hiring fixes

- `Carrier > Applications > Change status`: `rejection_reason` is now actually stored
  (the controller read a blank key, so the reason was always lost).
- `Carrier > Vacancies > Publish / Archive` (`POST carrier/vacancies/{id}/publish|archive`)
  now work (the routes existed without controller methods → 500). Publish sets
  `status=published` and `published_at` (if unset); archive sets `status=closed`.
  Another carrier's vacancy → 404. A vacancy created as `draft` has `published_at: null`.
- `Carrier > Employees > Store with driver`: a phone that already belongs to a driver
  attaches that driver instead of failing on the unique phone. Driver already active at
  this carrier → 422 `response.employee.already_active`; active at another carrier →
  422 `response.employee.employed_elsewhere`. `employee_number` is generated when omitted.
- `Carrier > Employees > Store` (hire from an application): "already an active employee"
  is now 422 `response.employee.already_active` (ApiException shape). Hiring still requires
  the carrier's own **invited** application (validation on `vacancy_application_id`).
- `Carrier > Drivers > History` and `Carrier > Drivers > Show` are only open for drivers
  linked to the carrier — applicants to its vacancies or one-off trips, and its current or
  former employees; anyone else → 404. History gains `employment_reviews`
  (`[{employee_id, rating, comment, created_at}]`), the review each employer left on that
  employment.

## 2026-09-29 — Service prices moved to `service_prices`

New services are priced from the new `service_prices` table (one row per
service type and `variant`) instead of the legacy `service_pricings`.

- New `Admin > Service Prices [NEW]` folder: list (filter `service_type`,
  `is_active`), show, add variant, update price/titles, switch off.
  Permissions `service-pricing.view` / `service-pricing.update`; no delete.
- `Driver > Services > Create request` gets a `variant` form field
  (from `data.pricing[].variant`); `details[has_cmr]` / `details[country]`
  stay as the legacy fallback. Unknown or inactive variant →
  422 `response.service.invalid_variant`.
- `Driver > Services > My active request or pricing`: `data.pricing` rows now
  carry `variant`, `title` (driver's language), `price` (decimal), `currency`,
  plus the legacy `service_key` / `condition` / `label`.
- The old `Service Pricings` folder is renamed to
  `Service Pricings (legacy table — old per-service screens only)`.

## 2026-09-29 — Collection synced with the live routes (458 → 501 requests)

Diffed `IziDriver_API_FULL.postman_collection.json` against `php artisan route:list`
and filled every gap from the notifications, services, privacy-policy,
support-chat and verification work, plus older endpoints that were never added.

**Added**
- **Notifications** (`Api\Shared\NotificationController`) — new `Notifications`
  folders under `Carrier`, `Client` and `Admin`, and `Driver > Notifications`
  rebuilt: list / unread count / show / mark one / mark all / mark a type.
  List, count and mark-all carry an optional `?filter=` (the `notifiable_type`:
  cargo, cargo_trip_job, service, driver, trip_declaration, transport_offer, vacancy).
- **Services** — `Driver`: *My service history* (`GET driver/services`),
  *Show one by id* (`GET driver/services/{id}`), *Click checkout link*.
  `Admin`: *Show one by id* (`GET admin/services/{id}`); *Approve* now notes it
  only works on a `payment_approved` request.
- **Wallet** — *Top Up via Click* (`GET {guard}/wallet/click-link`) for Driver,
  Carrier, Client; `Admin > Wallet > Debit Actor Wallet`.
- **Cargo** — *Contact Cargo Poster* (Driver, Carrier, Client public cargos),
  `Client > Offer's Driver Profile` and *Contact Offer Proposer*,
  `Driver > Decline Assignment`, driver consent requests (list / grant / decline).
- **Verification** — `Admin > Verification Request Detail`
  (`GET admin/driver-verify/{id}`); the driver upload request documents the
  optional `company_license` type.
- **Chat** — `Common > Chat > Open Support Chat (driver)` (`POST chat/support`).
- **Reviews** — `Common > Reply To Review`, `Report Review`;
  new `Admin > Review Reports [NEW]` (list / show / resolve).
- **Public** — `Privacy Policy page (HTML)` at `{{app_url}}/privacy-policy`
  (new collection variable `app_url`, default `http://127.0.0.1:8000`).
- **Webhooks** — `Click Webhook (Click server → us)`, for reference only.

**Fixed**
- `Driver > PIN Reset`: URLs were `auth/driver/*-pin-reset`; the routes are
  `driver/request-pin-reset` and `driver/confirm-pin-reset`.
- Privacy policy *Get Acceptance Status* descriptions mention the new `url` field.

**Removed**
- `Carrier > Carrier Profile > Update Profile Logo [DEPRECATED]` —
  `POST carrier/profile` no longer exists.

**Deliberately not added**
- The legacy service routes (`driver/service`, `driver/service-details`,
  `driver/service-history`, `driver/service-card-info/{key}`,
  `driver/file/download/{id}`), in line with this collection's
  "new Services only" rule.
- Swagger's own routes (`api/documentation`, `api/oauth2-callback`) and
  verb aliases of requests already present (`PATCH` twins of `PUT` routes and
  vice versa, `GET broadcasting/auth`).

## 2026-09-24 — Service "upload payment receipt" flow removed entirely

Following the Click integration, the manual "upload a payment receipt
screenshot, admin confirms it" path is gone from the new
`App\Domain\Service` system: `payment_uploaded`/`payment_rejected`
statuses, `UploadServicePaymentAction`/`ApprovePaymentAction`/
`RejectPaymentAction`, and their routes are all deleted. Removed from both
collections: `Service — Driver > Upload payment receipt (card/manual)`,
`Service — Admin > Approve payment`, `Service — Admin > Reject payment`
(in `docs/api/services-wallet.postman_collection.json` and the
`Driver`/`Admin > Services (App\Domain\Service — new)` folders of
`IziDriver_API_FULL.postman_collection.json`). Every request now confirms
itself straight to `payment_approved`, no admin step: wallet pay
(unchanged) or Click (in progress). `Set waiting-payment` is untouched —
that stage still exists. See `docs/api/services-wallet-frontend.md` and
`docs/architecture/services-redesign.md` for the updated status lifecycle.

## 2026-09-23 — Transport Offer map pins now carry `route`

`TransportOfferRepository::pinFromOffer()` (used by both
`/transport-offers/browse/map` and `/dashboard/transport-offers/map`) now
includes `route: { from: {id,name}, to: {id,name} }` on every single
`transport_offer` pin — previously a pin had no route info at all, forcing
a follow-up detail request just to label it on the map. `cluster` pins
still carry no route (a cluster can group offers running different
routes). Docs updated: `docs/api/transport-offer.md`,
`docs/api/web-dashboard-frontend.md`, `docs/api/transport-offer-map-update.md`.

## 2026-09-23 — Postman: Transport Offer folders added under Carrier

Follow-up to "Carrier support added to Transport Offer" below — the API
change was made but the collection was never updated, so `Carrier` had no
"Transport Offers (LogiHub)" / "Transport Offer Requests (LogiHub)"
folders at all (only `Driver` did), even though every one of those routes
now accepts a Carrier token too. Copied both folders from `Driver` into
`Carrier` (17 requests total: 9 + 8), with every request's auth switched
from `{{driver_token}}` to `{{carrier_token}}` — request bodies/URLs
otherwise identical, since the endpoints are the same ones, just reachable
by either actor now.

## 2026-09-23 — Carrier support added to Transport Offer

`routes/api/LogiHub/transport_offer.php` and `transport_offer_request.php`
guards broadened from `auth:driver` to `auth:driver,carrier` — a Carrier
can now post/browse/edit/delete Transport Offers, contact posters, send
and manage booking requests, and leave/receive reviews, exactly like a
Driver. No other code changed: `postable_type`/`requester_type` were
already resolved generically via `getMorphClass()` throughout
(`CreateTransportOfferRequestAction`, `TransportOfferRequestRepository`,
`RecipientNotificationService`, …) with zero Driver-specific logic to
begin with, so widening the guard was the only change needed. Verified
end-to-end: a Carrier-posted offer received and processed a real booking
request from a Driver. See `docs/api/transport-offer.md` (updated
throughout) and `docs/api/transport-offer-carrier-support.md` for a short
frontend-facing summary.

## 2026-09-23 — Transport Offer map endpoint added (both surfaces)

`GET .../transport-offers/map?min_lat=&max_lat=&min_lng=&max_lng=&zoom=` —
new, on both `Driver > Transport Offers (LogiHub)` (`/transport-offers/browse/map`,
authenticated) and `Common > Public (no auth) > Transport Offer Dashboard [NEW]`
(`/dashboard/transport-offers/map`, public) — same controller action shared
by both routes. Same viewport/zoom clustering as the Cargo marketplace's
map, but grouped by each offer's origin-city coordinates (no more exact
point exists for a Transport Offer, so no privacy floor applies here,
unlike Cargo). `TransportOfferRepository::mapActive()` +
`TransportOfferService::mapActive()`. See `docs/api/transport-offer.md` §
"GET /transport-offers/browse/map" and
`docs/api/web-dashboard-frontend.md` § "Similar offers / Popular routes / Map".

## 2026-09-23 — TruckMarket: similar listings endpoint added

`GET /api/truck-listings/{id}/similar?limit=` — new endpoint under
`Common > Public (no auth)`. Other publicly visible listings of the exact
same `transport_type_id` as `{id}`, excluding it itself, most recently
published first (category-based, not route-based — a truck listing has no
route). `Api\TruckMarket\PublicTruckListingController@similar`. `limit`
default 10, clamped 1–50. See `docs/api/web-dashboard-frontend.md` §
"Similar listings".

## 2026-09-23 — Transport Offer Dashboard: similar offers + popular routes

Mirrors what Cargo Dashboard already has:

- `GET /api/dashboard/transport-offers/{id}/similar?limit=` — other active
  offers on the exact same from-city/to-city route, excluding `{id}`
  itself, most recent first.
- `GET /api/dashboard/transport-offers/popular-routes?limit=` — active
  offers grouped by route, busiest first (`offer_count` desc).

`TransportOfferRepository::popularRoutes()`/`similarByRoute()` (+ thin
wrappers on `TransportOfferService`), new actions on the existing
`LogiHub\Transport\TransportOfferBrowseController` (no duplicated
controller). Same plain-Resource envelope as the rest of this dashboard's
Transport Offer endpoints (no `success`/`message`). See
`docs/api/web-dashboard-frontend.md` § "Similar offers / Popular routes".

## 2026-09-23 — Dashboard Stats endpoint added

`GET /api/dashboard/stats` — new endpoint under `Common > Public (no
auth)`. Cross-domain summary counts (active Cargo/TruckListing/
TransportOffer) for a landing page hero stats row.
`Api\Shared\DashboardStatsController@index`, no filters, no auth. See
`docs/api/web-dashboard-frontend.md` § "Dashboard Stats".

## 2026-09-23 — "Similar cargos" (same route) endpoint added

`GET /api/dashboard/cargos/{cargo_id}/similar?limit=` — new endpoint under
`Common > Public (no auth) > Cargo Dashboard [NEW]`. Other open cargos on
the exact same from-city/to-city route as `{cargo_id}` (e.g. every other
Toshkent → Namangan load), excluding it itself, most recent first — for a
"similar cargos" block under a cargo's detail page.
`CargoRepository::similarByRoute()` + `CargoDashboardController::similar()`.
Same item shape as the list endpoint; does not increment `view_count`
(that already happens on the detail fetch). `limit` default 10, clamped
1–50. See `docs/api/web-dashboard-frontend.md` § "Similar cargos".

## 2026-09-22 — "Gavjum yuklar" (popular routes) endpoint added

`GET /api/dashboard/cargos/popular-routes?limit=` — new endpoint under
`Common > Public (no auth) > Cargo Dashboard [NEW]`. Groups every open,
published, not-expired cargo by its from-city/to-city route and returns
the busiest routes first (`cargo_count` desc), for a "most in-demand
routes" widget on a landing page. `CargoRepository::popularRoutes()` +
`CargoDashboardController::popularRoutes()`. Not paginated (top-N list,
`limit` default 10, clamped 1–50). See `docs/api/web-dashboard-frontend.md`
§ "Popular routes" for the response shape.

## 2026-09-22 — Cargo Dashboard reconciled with the route-privacy policy change

A separate branch of work landed on this branch in the meantime and changed
project policy: Cargo's route (pickup/delivery `Location`, exact
coordinates included) is no longer trimmed for any audience — see
`CargoMarketplaceResource`'s docblock and `LocationResource` (its
`approximate()` variant was removed). The Cargo Dashboard endpoints below
were built one policy version earlier (hiding the exact address, showing
only city-level coordinates) and have been updated to match the current
policy: `CargoDashboardResource` now extends `CargoMarketplaceResource`
directly (full route, exact coordinates) and only adds
`required_documents` + a rating on `posted_by`. The map endpoint now calls
the same `CargoRepository::mapAvailable()` the Driver/Carrier marketplace
map uses (the dashboard-only `mapDashboard()` method was removed as
redundant). **Contact info is still never exposed** — that part of the
original design is unchanged. See `docs/api/web-dashboard-frontend.md`
for the corrected response shape.

## 2026-09-22 — Client+Carrier web dashboard endpoints added (Cargo, Transport Offer)

`docs/postman/IziDriver_API_FULL.postman_collection.json`: **432 → 437
requests**. Added under `Common > Public (no auth)`:

- **Cargo Dashboard [NEW]** (3 requests) — `GET /dashboard/cargos`,
  `GET /dashboard/cargos/{cargo_id}`, `GET /dashboard/cargos/map`. New
  no-auth routes/controller/resource
  (`App\Http\Controllers\Api\Shared\CargoDashboardController`,
  `App\Http\Resources\Cargo\CargoDashboardResource`). Never reveals a
  Client's exact pickup/delivery address (only country/state/city + that
  city's own coordinates) or any contact info; shows route, cargo
  requirements, required documents, price, dates, poster name+rating, and
  view count. Once a Driver is assigned, the exact address still reaches
  them separately (unchanged, existing `CargoAssignmentResource`).
- **Transport Offer Dashboard [NEW]** (2 requests) — `GET
  /dashboard/transport-offers`, `GET /dashboard/transport-offers/{id}`. New
  no-auth route reusing the existing
  `LogiHub\Transport\TransportOfferBrowseController@index/show` directly
  (no duplicated controller) — its resource was already contact-free and
  city-level; only addition is a `rating`/`rating_count` on `owner`.

**Also updated (bug fix, not a new endpoint):** `Browse active listings` /
`Listing detail` under the same `Public (no auth)` folder — descriptions
now note that `TruckListingResource`'s `contact_phone` field, previously
always present (a real leak on this public, no-auth endpoint), is now
`null` unless the requester is the listing's owner; `seller` gained
`name`/`rating`/`rating_count`, and `country`/`state`/`city` gained
name(+coordinates for city) alongside the original `*_id` fields.

Fake test data was also seeded for both domains (`TruckListingSeeder`,
`TransportOfferSeeder` + matching factories, wired into
`DatabaseSeeder`) — local dev DB now has 24 `TruckListing` and 17
`TransportOffer` rows to browse against.

---

## 2026-09-22 — Full collection across all modules (new Services only)

New file: `docs/postman/IziDriver_API_FULL.postman_collection.json` — **432
requests**, Postman Collection Format v2.1.0. This is a superset covering
every API endpoint in the project (Driver, Carrier, Client, Admin, plus
shared/public endpoints), built specifically so it can be imported as one
collection instead of juggling the four separate files below.

**The one deliberate exclusion — legacy "Services":** the old, 7-model
Services system (`Queue`, `KazEpiRequest`, `Uzepi`, `RussiaQueue`,
`Insurance`, `Guarantee`, `BakatKazavtajuliService` — see
`docs/architecture/services-redesign.md`) is left out entirely:

- `routes/api/Admin/admin-queue-services.php` — the whole file (all admin
  Queue/KazEpi/Uzepi/RussiaQueue/Insurance/Guarantee/Bakat-Kazavtajuli
  endpoints).
- `routes/api/driver.php` lines 54–84 — the matching legacy driver-side
  routes (`/queue`, `/kazepi`, `/uzepi`, `/russia-queue`, `/insurance`,
  `/guarantee`, `/bakat-kazavtajuli`) plus the old aggregate
  `App\Http\Controllers\Driver\ServiceController` routes (`/driver/service`,
  `/driver/service-details`, `/driver/service-history`,
  `/driver/file/download/{fileId}`, `/driver/service-card-info/{serviceKey}`).
- `routes/api/Admin/admin.php` — only `GET /download/{service}/{id}`
  (`Admin\ServiceController@download`), which `match()`es exclusively over
  the old model classes (`Queue`, `Insurance`, `Uzepi`, `KazepiRequest`,
  `Guarantee`, `BakatKazavtajuliService`, `RussiaQueue`).

Everything else in `Admin\ServiceController` (`service-pricings` CRUD —
`PUT/GET /admin/service-pricings/{id}`, `GET /admin/services-pricings`,
`GET /admin/service-pricings/search/{serviceKey}`) **is kept**, under
`Admin > Service Pricings` — that table is shared infrastructure read by
both the old and the new Service layer, not old-service-only.

**Included as "the 2 new services"**: the full unified
`App\Domain\Service` system from `routes/api/service.php`
(`driver/services/{type}`, `admin/services/{type}`, 8 `ServiceType` values),
under each actor's `Services (App\Domain\Service — new)` folder — reused
as-is from `docs/api/services-wallet.postman_collection.json`.

**How it was built**: reused the existing collections' requests where a
route was already documented (`IziDriver_API_UPDATED` for HH/job-board +
Cargo Marketplace + Admin Carrier/Client management,
`services-wallet.postman_collection.json` for the new Services + Wallet,
`truck-marketplace.postman_collection.json` for TruckMarket,
`cargo-map.postman_collection.json` for the 3 map endpoints), and
freshly authored every remaining route file against its real `Route::`
definition and `FormRequest`/inline `validate()` rules: `broadcasting.php`,
the driver phone-auth/telegram/PIN-reset endpoints in `auth.php` not
already covered, the non-legacy parts of `driver.php` (profile, location
tracking, PIN login, loads, notification, order-file uploads, document
verification) and `Admin/admin.php` (admins/roles/permissions/actor-roles,
admin profile, driver tracking, upload-files, driver-verify, service
pricings, checkpoint scrape), `LogiHub/transport_offer*.php` +
`saved_search.php`, all of `TruckFlow/*.php`, `lookup.php`, `chat.php`,
`checkpoint.php`, `fuel-station.php`, and `privacy-policy.php`.

**Stale "Organization" actor dropped.** Both `services-wallet` and
`truck-marketplace`'s source collections still had leftover
`Organization`/`organization_token` folders and requests from before that
guard was removed from the codebase (see
`docs/ai-onboarding/PROJECT_OVERVIEW.md` §2) — confirmed against the real
route files (`routes/api/TruckMarket/truck-market.php` only loops
`driver, carrier, client`; `routes/api/wallet.php` and
`routes/api/privacy-policy.php` likewise). Those stale entries were not
carried into the merged file.

This is additive — none of the four source files below were modified.

---

Source of truth: the currently-published collection at
https://documenter.getpostman.com/view/42493137/2sBY4SLdzH (workspace name
**"Drivers Head Hunter"**, `collectionId 42493137-f1513630-ef1a-4a9d-a5a2-5de3f05bdadf`,
published 2026-07-28). The Documenter page itself is a JS-rendered SPA and
returns no content to a plain fetch, but its own page source references the
Postman gateway API it calls to render itself
(`https://documenter.gw.postman.com/api/collections/42493137/2sBY4SLdzH?segregateAuth=true&versionTag=latest`),
which returns the real collection JSON — that response is the actual
original used for this comparison (68 requests, 5 top-level folders:
Carrier, Admin, Driver, Common, Client).

Output: `docs/postman/IziDriver_API_UPDATED.postman_collection.json` —
standard **Postman Collection Format v2.1.0** (the original used a
non-standard, Documenter-only JSON shape — `url` as a plain string plus a
separate custom `urlObject`, and `auth.bearer` as `{basicConfig: [...]}`
instead of the real array form — which is very unlikely to round-trip
cleanly through Postman's own **Import**; the updated file uses the
standard, universally-importable shape throughout). The original online
collection was not modified or republished — this is a new, separate file.

Total: **130 requests** (67 kept from the original's 68 + **63 new**),
same 5 top-level folders, same names/order for everything that was kept.

---

## How every endpoint was verified

For each of the original 68 requests, the exact path was matched against a
real `Route::` definition in this repository (`routes/HH/api.php`,
`routes/api/*.php`) and, where the body mattered, against the actual
`FormRequest` class's `rules()`. Every new request added here is likewise
tied to a real route — no URL, field, or guard was invented. See inline
`description` fields on the new/changed items in the collection itself for
the exact file/class each one maps to.

---

## Structural fixes (apply to the whole collection)

1. **Introduced `{{base_url}}`.** The original never actually used its own
   declared `url`/`auth`/`admin`/`driver`(×2 duplicate)/`client` collection
   variables — every request had the host hardcoded as a literal `api` or
   empty string path segment instead. Worse, the entire **Client** folder
   was missing the `/api` prefix that every other folder had (e.g.
   `/client/auth/register` instead of `api/client/auth/register`) — a real
   bug in the published docs, not a stylistic choice. Every request now
   uses `{{base_url}}/...` (default `http://127.0.0.1:8000/api` — point it
   at local/staging/prod as needed), fixing both problems at once.
2. **Introduced one token variable per actor**: `carrier_token`,
   `client_token`, `driver_token`, `admin_token`, plus `any_actor_token`
   for the multi-guard `GET /reviews` endpoint. Every request's Bearer auth
   now references the right variable instead of an empty/placeholder
   string — log in once per actor, paste the token, and every request in
   that actor's folder works.
3. **Removed one broken placeholder request**: `Carrier > Employee > New
   Request` — a blank, URL-less leftover in the original, not a real
   endpoint.
4. **Sanitized a real-looking credential.** The original `Admin > Auth >
   Login` request body hardcoded `admin@izidriver.uz` /
   `izidriver2025` — replaced with `admin@example.com` /
   `{{admin_password}}` (a new, empty collection variable you fill in
   yourself). Nothing else in the original collection looked like a real
   secret (other example credentials use `example.com`/`.test` domains and
   generic passwords like `Password123!`).
5. **Renamed the collection** to "Drivers Head Hunter (Updated)" with a
   fresh `_postman_id`, so importing it never collides with or offers to
   overwrite the original if both are open in the same Postman workspace.

---

## Found issues (flagged in the collection's descriptions, not fixed here — this was a documentation task)

- **`POST /api/auth/register` (Carrier registration) is currently broken.**
  `CarrierAuthController` imports `App\Http\Requests\Carrier\RegisterCarrierRequest`,
  but that class does not exist anywhere in the codebase (only
  `App\Http\Requests\Driver\Carrier\RegisterCarrierRequest` does, at a
  different namespace). Every call to this endpoint currently throws a 500
  `Class not found` error — confirmed with
  `php artisan tinker --execute="class_exists('App\Http\Requests\Carrier\RegisterCarrierRequest')"` → `false`.
  Flagged directly on the "Register" request's description. **Recommend a
  follow-up fix**: point the import at the request class that actually
  exists (a one-line change), then re-verify the example body against its
  real rules (see next point).
- The Register example body's `security_question`/`security_answer`/
  `location` fields are **not validated by the current
  `RegisterCarrierRequest`** (`company_name`, `state_incorporated?`,
  `website?`, `business_started_at?`, `email`, `username`, `tin`,
  `password`+confirmation, `phone?` only) — left in the example verbatim
  (harmless extra fields) rather than silently rewritten, with a note
  explaining the mismatch.
- `POST api/carrier/profile` ("Update Profile Logo") **is not a real
  route** — only `PATCH /carrier/profile` exists, and it already accepts
  an optional multipart `logo` file in the same request as the other
  profile fields. Kept in the collection (not deleted) but renamed to
  `Update Profile Logo [DEPRECATED — use "Update Profile Information"]`
  with a description pointing at the correct one.
- `Carrier > Driver > Get Driver History` (`GET /carrier/drivers/history/{id}`)
  has a known, unresolved cross-carrier data leak (returns a driver's full
  employment history across every carrier that ever hired them, not just
  the requester) — flagged by `USER_CLIENT_CARRIER_API_AUDIT.md` §7 #2 and
  still unresolved. Noted directly on the request's description; not part
  of this documentation pass's fix list.

---

## Added (genuinely new endpoints — did not exist in the original docs)

### Rating / review system (all brand new this pass)
| Folder | Request | Method & Path |
|---|---|---|
| Client > Cargo (own) | Review Carrier | `POST /client/cargos/{id}/review` |
| Carrier > Cargo Marketplace | Review Client | `POST /carrier/assignments/{id}/review-client` |
| Carrier > Cargo Marketplace | Review Driver | `POST /carrier/assignments/{id}/review-driver` |
| Driver > Cargo Marketplace | Review Carrier | `POST /driver/marketplace/assignments/{id}/review` |
| Carrier > Employee | Review Employee (Driver) | `POST /carrier/employees/{id}/review` |
| Driver > Employers | Review Employer (Carrier) | `POST /driver/employers/{id}/review` |
| Common | Get Reviews For a Reviewee | `GET /reviews?reviewee_type=&reviewee_id=` |

All six write endpoints share one body shape: `rating` (required, integer,
1–5), `comment?` (string, max 1000), `is_anonymous?` (boolean, default
`false`). The reviewer is always the authenticated actor and the reviewee
is always derived from the assignment/employment relationship in the URL —
**never** taken from the request body. Each requires a real, provable
relationship (a `completed` `CargoAssignment` for the first four, a real
`Employee` row for the last two) — not "any authenticated actor can review
anyone." See each request's `description` in the collection, and
`docs/api/client.md#reviews` / `docs/api/cargo-marketplace.md#reviews-carrier-and-driver`
for the full write-up.

**Anonymous reviews**: documented on `Get Reviews For a Reviewee` — a
review with `is_anonymous: true` hides its `reviewer` from every caller
except an authenticated Admin, who still sees the real one (the real
reviewer is always stored, only the public API hides it).

### Client — Cargo, Offers, Tracking, Directories (pre-existing features, never previously published)
- Folder **Cargo (own) [NEW]**: List/Create/Get/Update/Delete/Cancel — the
  Client's own Cargo CRUD + lifecycle (`/client/cargos*`).
- Folder **Cargo Offers [NEW]**: List/Get/Accept/Reject offers on the
  Client's own cargo (`/client/cargos/{id}/offers*`).
- Folder **Tracking & Documents [NEW]**: `/client/cargos/{id}/tracking`,
  `/client/cargos/{id}/documents`.
- Folder **Carrier Directory [NEW]**: `/client/carriers`,
  `/client/carriers/{id}` — now includes `?search=`, `rating`/
  `rating_count`, and (on the detail view) `reviews` — all added in the
  current task (previously the list endpoint silently ignored every query
  parameter).
- Folder **Driver Directory [NEW]**: `/client/drivers`,
  `/client/drivers/{id}` — same `?search=` + `rating` additions.

### Carrier — Cargo Marketplace (pre-existing feature, never previously published)
Folder **Cargo Marketplace [NEW]**: browse (`GET /carrier/cargos*`), send/
list/withdraw offers (`/carrier/offers*`), assignments incl.
**Assign Driver (+Vehicle)** (`POST /carrier/assignments/{id}/assign-driver`)
and tracking. The Assign Driver request's description records that
`AssignDriverToCargoAction` was re-read in full for this task and already
correctly verifies the target driver is an **active** `Employee` of the
calling Carrier and the target vehicle belongs to it — **no fix was
needed there**, only confirmation.

### Driver — Cargo Marketplace + Employers (pre-existing feature, never previously published)
Folder **Cargo Marketplace [NEW]**: the Driver-side mirror of the above
(browse/offer/assignments/confirm/status/tracking/location). Folder
**Employers [NEW]**: currently only the new review endpoint, since that's
the only Driver-facing action on an `Employee` record today.

### Admin — Client management (brand new this pass)
Folder **Client [NEW]** under Admin, mirroring the pre-existing `Admin >
Carrier` folder: Get All Clients, Stats, Get Client Full Info, Approve,
Reject (`reason` required), Update, Delete. Before this pass there was
**no admin API for Client at all** — a Client registered through the
public API had `status: pending` with no way to ever become `approved`,
permanently blocking every `client.approved`-gated endpoint (post/edit/
cancel cargo, accept/reject offers). This closes that gap.

### Small existing-route gaps filled in (real routes, just never documented)
- `Carrier > Vacancy`: **Publish Vacancy**, **Archive Vacancy**
  (`POST .../vacancies/{id}/publish|archive`).
- `Carrier > Employee`: **Delete Employee** (`DELETE /carrier/employees/{id}`).
- `Carrier > Carrier Profile`: **Store Location**
  (`POST /carrier/profile/locations`), **Delete Location**
  (`DELETE /carrier/profile/locations/{id}`).
- `Carrier > Driver`: **Get Driver** (`GET /carrier/drivers/{id}`) — the
  basic profile lookup, distinct from the pre-existing "Get Driver History".
- `Admin > Carrier`: **Delete Carrier** (`DELETE /admin/carriers/{id}`).
- `Driver > Auth`: **Refresh Token** (`POST /auth/refresh`), **Delete
  Profile** (`DELETE /auth/delete`), **Logout** (`POST /auth/logout`) —
  siblings of the already-documented check-phone/verify-login.

---

## Updated (same endpoint, corrected/enriched)

- **All 67 kept endpoints**: URL rewritten onto `{{base_url}}` (see
  Structural fixes above); nothing about the path, method, or business
  behavior changed for these.
- `Carrier > Vehicle > Rentals` (Get All / Get / Store / Update): **security
  fix**, same URLs — description updated to record that these were
  completely un-scoped before this task (any Carrier could list/view/
  mutate any other Carrier's rentals) and are now scoped to the
  authenticated Carrier's own vehicles throughout; `store` now also
  verifies `driver_id` is an active `Employee` of the caller. See
  `docs/api/cargo-marketplace.md#carrier--vehicle-rentals-tenant-scoped`.
- `Carrier > Carrier Profile > Update Profile Information`: description
  clarified to record it already accepts an optional multipart `logo`
  file in the same PATCH request (so the deprecated "Update Profile Logo"
  POST request is fully redundant, not a separate feature).
- `Admin > Carrier > Stats`: description records a real bug fix — the
  `approved`/`pending`/`rejected` breakdown used to be computed by calling
  `->count()` on an already-**paginated** result (only the current page,
  default 15 rows), silently wrong past page 1. Now backed by real
  `COUNT()` queries. (The new `Admin > Client > Stats` was built correctly
  from the start, avoiding the same trap.)
- `Admin > Carrier > Get Carrier Full Info`: now includes `vehicles_count`,
  `employees_count`, `rating`, `rating_count` in the response (previously
  absent).

## Removed / Deprecated

- **Removed**: `Carrier > Employee > New Request` — a blank placeholder,
  not a real endpoint, never had a URL.
- **Deprecated (kept, renamed, not deleted)**: `Carrier > Carrier Profile >
  Update Profile Logo` → renamed to `... [DEPRECATED — use "Update Profile
  Information"]`. No `POST /carrier/profile` route exists in the current
  codebase; the only real route is `PATCH /carrier/profile`, already shown
  under "Update Profile Information".
- Nothing else was removed. Every other endpoint from the original
  collection is present, at the same URL (modulo the `{{base_url}}` /
  missing-`/api`-prefix fix), under the same folder and name.

## Authentication changes

- No guard/middleware changed on any pre-existing endpoint. What changed
  is purely how the **collection** represents auth:
  - Every actor now has its own token variable (`carrier_token`,
    `client_token`, `driver_token`, `admin_token`) instead of an unused
    hardcoded empty string, so a login response can be pasted once and
    reused across that actor's whole folder.
  - Genuinely public endpoints (`Carrier`/`Client`/`Admin` Login &
    Register, `Driver` check-phone/verify-login, `work-formats`,
    `transport-types`) are now explicitly marked `No Auth` — the original
    had most of these typed as `bearer` with an empty token, which is
    harmless but misleading in the docs UI.
  - `GET /reviews` is explicitly documented as multi-guard
    (`auth:driver,organization,carrier,admin,client`) — any one of the
    actor tokens works; a new `any_actor_token` variable makes this
    explicit rather than silently reusing one specific actor's token.
- Confirmed unchanged guard boundaries: a Client token is still rejected
  by every `/admin/*` and `/carrier/*` route and vice versa — Sanctum
  resolves each guard against its own model
  (`App\Domain\Client\Models\Client`, `App\Domain\Carrier\Models\Carrier`,
  `App\Models\Admin`, `App\Models\Driver`), so tokens are not
  interchangeable across actors.

## Security endpoints / scenarios documented

- **VehicleRental IDOR fix** — see "Updated" above and each of the four
  Rentals requests' descriptions: previously zero tenant scoping, now
  fully scoped, with `store` additionally validating vehicle/driver
  ownership at the request-validation layer.
- **AssignDriverToCargoAction — verified secure, not changed** — see the
  "Assign Driver (+Vehicle)" request's description: re-read in full this
  pass, already correctly rejects a driver who isn't an active employee
  of the calling Carrier and a vehicle that doesn't belong to it.
- **Review ownership/anti-spoofing** — documented once, centrally, on
  every review request: reviewer is always the authenticated actor
  (never `reviewer_id` from the body), reviewee is always derived from a
  verified relationship (assignment or employment), self-review and
  unrelated-actor review are both rejected server-side (`422`/`404`), and
  duplicate reviews of the same transaction are blocked by a DB unique
  constraint — not a client-side-only check.
- **Client admin approval gap closed** — documented on `Admin > Client >
  Approve Client`: before this pass there was no way to ever approve a
  Client through the API at all.

---

## 2026-09-17 — One Trip Jobs added, Carrier offer requires `driver_id`

**11 new requests** across two new folders (see `docs/api/cargo-trip-jobs.md`
for the full business-logic writeup):

| Location | Request | Endpoint |
|---|---|---|
| Carrier > One Trip Jobs [NEW] | Create Internal Trip Job | `POST /carrier/trip-jobs` (`cargo_id` set) |
| Carrier > One Trip Jobs [NEW] | Create External Trip Job | `POST /carrier/trip-jobs` (no `cargo_id`) |
| Carrier > One Trip Jobs [NEW] | Get My Trip Jobs | `GET /carrier/trip-jobs` |
| Carrier > One Trip Jobs [NEW] | Get Trip Job | `GET /carrier/trip-jobs/{id}` |
| Carrier > One Trip Jobs [NEW] | Update Trip Job | `PUT /carrier/trip-jobs/{id}` |
| Carrier > One Trip Jobs [NEW] | Publish Trip Job | `POST /carrier/trip-jobs/{id}/publish` |
| Carrier > One Trip Jobs [NEW] | Cancel Trip Job | `POST /carrier/trip-jobs/{id}/cancel` |
| Carrier > One Trip Jobs [NEW] | Get Applications for a Trip Job | `GET /carrier/trip-jobs/{id}/applications` |
| Carrier > One Trip Jobs [NEW] | Get Application Detail | `GET /carrier/trip-jobs/{id}/applications/{appId}` |
| Carrier > One Trip Jobs [NEW] | Accept Application | `POST /carrier/trip-jobs/{id}/applications/{appId}/accept` |
| Carrier > One Trip Jobs [NEW] | Reject Application | `POST /carrier/trip-jobs/{id}/applications/{appId}/reject` |
| Driver > One Trip Jobs [NEW] | Browse Published Trip Jobs | `GET /driver/marketplace/trip-jobs` |
| Driver > One Trip Jobs [NEW] | Get Trip Job Detail | `GET /driver/marketplace/trip-jobs/{id}` |
| Driver > One Trip Jobs [NEW] | Apply to a Trip Job | `POST /driver/marketplace/trip-jobs/{id}/apply` |
| Driver > One Trip Jobs [NEW] | Get My Trip Job Applications | `GET /driver/marketplace/trip-job-applications` |
| Driver > One Trip Jobs [NEW] | Get Trip Job Application Detail | `GET /driver/marketplace/trip-job-applications/{id}` |
| Driver > One Trip Jobs [NEW] | Withdraw Trip Job Application | `POST /driver/marketplace/trip-job-applications/{id}/withdraw` |

**Updated**: Carrier > Cargo Marketplace [NEW] > **Send Offer** — body now
includes a required `driver_id`. A Carrier can no longer win a Cargo and only
then go looking for a Driver: it must name a specific, available Driver
(active Employee, or one reserved via an accepted internal one-trip-job
application) at offer-submission time, re-checked again when the Client
accepts. See `docs/api/cargo-marketplace.md`'s "1 Driver = 1 active
Cargo/trip" section.

Not yet reflected in the totals/tables above (written for the original
68-vs-130 comparison pass) — treat this section as the current addendum.

---

# Release 2026-09-18 — driver consent, driver profile, rating system

## Status tags now describe THIS release only

The collection previously carried `[NEW]` markers from whenever an endpoint
was first added, which stopped meaning anything once several releases had
gone by: `[NEW]` on something six months old tells a reader nothing.

From now on the tag answers "what changed in the release I am reading about":

| Tag | Meaning |
| --- | --- |
| `[NEW]` | Did not exist before this release |
| `[UPDATED]` | Existed, but its request or response contract changed here |
| *(no tag)* | Unchanged this release |
| `[DEPRECATED]` | Lifecycle, not release — still works, do not build on it |

Every tag is cleared at the start of a release pass and re-applied, so an
endpoint that was `[NEW]` last time is simply untagged now. The 6 markers
inherited from the previous pass were cleared this way; `[DEPRECATED]` was
left alone, because it describes the endpoint's future rather than its last
change. The convention is repeated in the collection's own description so it
travels with the file into Postman.

Collection totals now: **156 requests**, 84 with a description, **29 with at
least one example response** (all 9 new ones, plus the 20 whose shape changed
here). Example responses for the remaining endpoints are a separate pass.

## [NEW] — 9 endpoints

### Driver — data-sharing consent

| Endpoint | Purpose |
| --- | --- |
| `GET /driver/marketplace/consent-requests` | Offers naming this driver, awaiting their answer |
| `POST /driver/marketplace/consent-requests/{offerId}/grant` | Allow this Client to see my phone, documents and reviews |
| `POST /driver/marketplace/consent-requests/{offerId}/decline` | Refuse, optionally with a reason |

A Carrier must already name a specific Driver to bid at all (that rule
predates this release). What is new is that the named Driver now has a say in
whether the Client sees *them*. Consent is per offer — this driver, this
cargo, this client — and answered once; there is no take-back, because a
Client who has already read a driver's documents cannot un-read them.

A Driver bidding on their own behalf never sees these endpoints: sending the
offer is itself the act of offering themselves, so consent is `granted` at
creation.

### Client — the person behind an offer

| Endpoint | Purpose |
| --- | --- |
| `GET /client/cargos/{cargoId}/offers/{offerId}/driver` | Full driver profile, gated on that driver's consent |

Always returns the professional picture: rating average and count,
per-category averages, recent reviews with their replies, completed cargos,
experience years, transport types. Returns `contact` (phone, telegram) and
`documents` only when `personal_data_visible` is `true`.

Both keys are always present — `null` until consent — so the app renders
"waiting for the driver to agree" rather than guessing why a field vanished.

`documents` carries **type and verification status only, never the file**. A
Client needs to know the licence is on file and checked; handing over a scan
of someone's passport is a different thing entirely.

All of it is decided in one place,
`App\Domain\Driver\Services\ClientDriverProfileService`, so the next change
to what a Client may learn about a person is one file.

### Reviews — reply and report

| Endpoint | Purpose |
| --- | --- |
| `POST /reviews/{reviewId}/reply` | The reviewed party's single answer |
| `POST /reviews/{reviewId}/report` | Complain that a review is unfair, false or abusive |
| `GET /admin/review-reports` | Moderation queue (`review.view`) |
| `GET /admin/review-reports/{reportId}` | One complaint in full (`review.view`) |
| `POST /admin/review-reports/{reportId}/resolve` | Uphold or dismiss (`review.moderate`) |

Filing a complaint does **not** hide the review. An accusation is not a
verdict, and letting a report silence a review on its own would hand every
bad actor a mute button. Only an admin's *upheld* verdict hides it — which
also removes it from the reviewee's rating average.

## [UPDATED] — 31 endpoints

### Route shape: `pickup_location`/`delivery_location` are gone

**Breaking.** Each end of a route now comes back whole in `from` / `to` — the
exact point *and* the country/state/city it sits in, in one block:

```json
"from": {
  "id": 51, "address": "12 Amir Temur ko'chasi",
  "latitude": 41.3111, "longitude": 69.2797,
  "country": {"id": 236, "name": "Uzbekistan"},
  "state":   {"id": 2216, "name": "Toshkent"},
  "city":    {"id": 129909, "name": "Tashkent"}
}
```

Previously a caller had to stitch a coordinate from `pickup_location`
together with a city name from `from`. The Location owns the route, so it now
serves the whole of it. On the Driver/Carrier marketplace these stay under
`route.from` / `route.to`; only their contents grew. A Client browsing another
client's cargo gets the same two keys with the exact point withheld.

Affects every cargo-returning endpoint: Client cargo CRUD, public cargos,
dashboard, and both marketplace browse/detail endpoints.

### Offers: new `driver_consent` block

```json
"driver_consent": {
  "status": "pending",
  "status_label": "Awaiting driver consent",
  "is_granted": false,
  "responded_at": null,
  "declined_reason": null
}
```

Additive — nothing was removed. It says whether the Driver on this offer has
agreed to the Client seeing their personal data, and **nothing about the
offer's price or status**. Present on all 12 offer endpoints.

### Reviews: categories, replies, and a fixed Client to Driver path

- **`categories`** — optional per-aspect scores (1-5) next to the overall
  `rating`. Which keys apply depends on the reviewee: driver gets
  `punctuality`, `communication`, `cargo_condition`, `professionalism`;
  carrier gets `punctuality`, `communication`, `professionalism`; client gets
  `communication`, `payment_punctuality`, `accurate_cargo_info`. Keys that do
  not apply are dropped; keys that are not categories at all are a `422`.
- **`reply` / `replied_at`** — the reviewed party's single answer.
- **Client to Driver reviews now work at all.** On a cargo run by a Driver
  directly, with no Carrier in the middle, the reviewee used to resolve to a
  null carrier and *neither side could review the other*. Direct runs are now
  Client to Driver; runs through a Carrier are unchanged.
- Hidden reviews (an upheld complaint) drop out of listings and averages.

---

## File

```
docs/postman/IziDriver_API_UPDATED.postman_collection.json
```
