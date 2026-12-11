# Truck parkings — API guide (carrier panel + driver app)

Truck parking areas from **IRU TRANSPark** (https://transpark-app.iru.org/),
synced every night by `transpark:sync`. Read-only. Show **"Manba: IRU
TRANSPark"** (the `source` field) wherever the data is shown.

Countries: UZ, KZ, KG, TJ, TM, TR, CN, LT, BY, RU (~4 300 parkings, most in
RU and KZ). The map data (name, position, services, levels) is complete
from the first night; owner details (phone, tariff, slots) fill in over a
few nights — until then those fields are `null`.

| Who | Base path | Auth |
|---|---|---|
| Carrier panel | `/api/carrier/parkings` | `auth:carrier` (Bearer) |
| Driver app | `/api/driver/parkings` | `auth:driver` (Bearer) |

Both serve the same four endpoints and the same JSON. Envelope:
`{success, message, data}`; the list adds `pagination`.

```
GET {base}/summary
GET {base}/map?min_lat&max_lat&min_lng&max_lng&zoom
GET {base}?search&country&services[]&min_security&min_comfort&lat&lng&radius_km&per_page&page
GET {base}/{id}
```

## Filters (list and map)

| Param | Notes |
|---|---|
| `country` | ISO 3166-1 alpha-2, e.g. `KZ` |
| `services[]` | Repeatable; the parking must have **all** of them. Values below. |
| `min_security` | `1..5` — TRANSPark "locks" |
| `min_comfort` | `1..5` — TRANSPark "stars" |
| `search` (list only) | name, company, address, nearest town, road (e.g. `E40`) |
| `lat` + `lng` (list only) | nearest first, each row gets `distance_km` |
| `radius_km` (list only) | with `lat`/`lng`, `1..2000` |
| `per_page` (list only) | `1..100`, default 25 |

`services` values: `guard`, `fences`, `video`, `lighting`, `fuel`,
`electricity`, `dangerous_goods`, `cafe`, `hotel`, `sanitary`, `wash`,
`repair`, `medical`.

Bad values → `422` with `errors` (e.g. `services.0`, `min_security`, `lng`).

## Map

Call on every pan/zoom stop (debounce ~250 ms) with the visible bounds and
the rounded zoom. Below zoom 12 nearby parkings come back as clusters on a
~64 px grid; from 12 on every parking is a pin (max 500).

```json
{ "type": "cluster", "lat": 43.21, "lng": 76.88, "count": 37 }
{ "type": "parking", "id": 2053, "lat": 54.2763475, "lng": 25.3750223,
  "name": "DURGA Šalčininkai Terminal", "security_level": 3, "comfort_level": 1 }
```

Cluster → badge with `count`, zoom in on tap. Parking → pin, tap opens
`GET {base}/{id}`.

## A parking (list row, detail, nearby)

```json
{
  "id": 2053,
  "name": "DURGA Šalčininkai Terminal",
  "company": "JSC \"DURGA\"",
  "country": { "code": "LT", "name": "Litva", "flag": "https://flagcdn.com/w80/lt.png" },
  "latitude": 54.2763475,
  "longitude": 25.3750223,
  "address": "Pamūrinės km. 5",
  "nearest_town": "Šalčininkai",
  "zip": null,
  "road": "A15, E85",
  "security_level": 3,
  "comfort_level": 1,
  "assessment": "self_assessed",
  "services": ["guard", "dangerous_goods", "fences", "lighting", "cafe", "sanitary", "video"],
  "slots": 100,
  "tariff": { "hour": "one hour is free", "day": "36h - 10 €", "currency": "EUR" },
  "contacts": { "phone": "+370 315 71090", "email": "info@durga.lt", "website": "www.durga.lt" },
  "distance_km": null,
  "source": "IRU TRANSPark",
  "synced_at": "2026-10-21T10:49:31+05:00"
}
```

- `security_level` / `comfort_level`: `0..5` or `null` (not rated).
- `assessment`: `self_assessed` (the owner rated it), `certified`, or `null`.
- `tariff.hour` / `tariff.day` are **free text** typed by the owner — show
  as is, next to `currency` (ISO code, may be an old one like `LTL`).
- `contacts` belong to the parking owner: show them (call / mail buttons),
  don't copy them anywhere else.
- `distance_km` only on a list called with `lat`/`lng`.

`GET {base}/{id}` returns the same object plus `nearby`: up to 6 parkings
within 50 km, nearest first, each with `distance_km`. Unknown id → `404`.

## Summary

```json
{
  "total": 4300,
  "with_details": 1200,
  "synced_at": "2026-10-21T01:20:00+05:00",
  "source": "IRU TRANSPark",
  "countries": [{ "code": "RU", "name": "Rossiya", "flag": "…", "total": 3200 }],
  "services": [{ "key": "guard", "count": 900 }],
  "security_levels": { "0": 154, "1": 269, "2": 27, "3": 23, "4": 2, "5": 3 }
}
```

`countries` is sorted by count; `services` follows the order of the values
list above; `security_levels` is always an object with all six keys
`"0"`…`"5"` (parkings with exactly that level; unrated ones are not counted).
