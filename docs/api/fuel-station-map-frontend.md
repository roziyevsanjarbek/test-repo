# Fuel Station Map — frontend integration guide

Short, practical guide for the new viewport/bbox map endpoint.

```
GET /api/fuel-stations/map
```

No auth required (same as the existing `GET /api/fuel-stations`).

## The core idea

**Call this every time the map stops moving** (pan or zoom) — not once on
mount, and don't use plain `GET /api/fuel-stations` for a map screen (it
returns every matching row with no bounds — there are ~47k stations).

```
onRegionChangeComplete(region) {
  const bbox = boundsFromRegion(region);
  fetch(`${BASE_URL}/fuel-stations/map` +
    `?min_lat=${bbox.south}&max_lat=${bbox.north}` +
    `&min_lng=${bbox.west}&max_lng=${bbox.east}` +
    `&zoom=${Math.round(region.zoom)}`)
    .then(r => r.json())
    .then(({ data }) => renderPoints(data));
}
```

Debounce it (~200–300ms) if your map fires the event rapidly during a drag.

## Query params

| Param | Required | Notes |
|---|---|---|
| `min_lat`, `max_lat` | yes | `-90..90` |
| `min_lng`, `max_lng` | yes | `-180..180` |
| `zoom` | no | `0..20` (Leaflet/Mapbox/Google convention). Controls clustering granularity — see the table below. Omit for a reasonable default. |
| `country` | no | ISO 3166-1 alpha-2, e.g. `UZ` |
| `fuel_type` | no | e.g. `diesel` |

`country`/`fuel_type` combine with the bbox exactly like they already do on
the plain list endpoint.

## Reading the response

```json
// A cluster — many stations grouped together
{ "type": "cluster", "lat": 41.3, "lng": 69.2, "count": 47 }

// A single station — resolved because you're zoomed in enough / it's alone
{ "type": "station", "id": 18757, "lat": 41.2889554, "lng": 69.3023388, "name": "Gate Way Korea", "brand": "Lukoil" }
```

- **`cluster`** → render a badge with `count`. Nothing to fetch — just let
  the user zoom in; the next call at higher zoom naturally splits it up.
- **`station`** → render a normal pin, already has enough for a
  marker + short label.
- **Tapping a `station` pin** for full detail (all fuel types, address,
  country flag, etc.) → this map endpoint intentionally returns a light
  shape only. If you need the full station object, filter/find it from
  `GET /api/fuel-stations` (e.g. by `country`) client-side, or ask backend
  if a dedicated `GET /api/fuel-stations/{id}` should be added — it doesn't
  exist yet.
- **Tapping a `cluster`** → zoom the map in on that point, nothing to fetch.

## `zoom` → clustering granularity

| zoom | grouping |
|---|---|
| ≤ 5 | whole countries/continents |
| 6–8 | ~11 km |
| 9–11 | ~1.1 km |
| 12–14 | ~110 m |
| ≥ 15 | no server clustering — raw pins (capped at 500) |

The response is always capped at **500 points** (clustered or raw),
regardless of bbox size — tested against the full ~47k-row table: a
whole-world bbox at low zoom still returns in well under 100ms.
