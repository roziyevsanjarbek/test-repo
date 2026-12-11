# Transport Offer — Map endpoint added

Short addendum to the Transport Offer docs already shared — just the new
map endpoint, added on both surfaces (authenticated app + public
dashboard).

## New endpoints

| Method | URL | Auth |
|---|---|---|
| GET | `/api/transport-offers/browse/map` | `auth:driver,carrier` (Bearer token) |
| GET | `/api/dashboard/transport-offers/map` | None (public) |

Both hit the exact same backend logic — pick whichever matches where
you're building (in-app browse vs. the public website).

## Query params

| Param | Required | Notes |
|---|---|---|
| `min_lat`, `max_lat`, `min_lng`, `max_lng` | **Yes** | The visible map viewport (degrees) |
| `zoom` | No | 0–20, standard Leaflet/Mapbox/Google convention. Omit it and a reasonable default clustering is used |
| Same filters as the regular list endpoint (`transport_type_id`, `from_city_id`, `to_city_id`, `available_date`, `has_partial_cargo`, `min_price`, `max_price`, …) | No | Narrows which offers can appear on the map |

## Response

Always `{ "data": [...] }` — a flat array of points, no pagination:

```json
{
  "data": [
    { "type": "transport_offer", "id": 1, "lat": 38.06576, "lng": 23.76356, "route": { "from": {"id": 52931, "name": "Metamórfosi"}, "to": {"id": 9122, "name": "Wervik"} }, "price": "2815.90", "currency_id": 15, "transport_type_id": 1 },
    { "type": "cluster", "lat": 41.3, "lng": 69.2, "count": 4 }
  ]
}
```

- `type: "transport_offer"` — a single pin. Carries `route` (`{from:
  {id,name}, to: {id,name}}`) so you can label it without a follow-up
  request. Tap it and fetch full detail via the regular detail endpoint
  (`/transport-offers/browse/{id}` or `/dashboard/transport-offers/{id}`)
  when the user wants more.
- `type: "cluster"` — several offers grouped into one point because the
  map is zoomed out. It only ever carries `{lat, lng, count}` — there's no
  single detail to show for a cluster. Zoom in (send a smaller/tighter
  viewport with a higher `zoom`) and it resolves into individual pins.
- The pin sits at the offer's **origin city** coordinate — a Transport
  Offer's route is always city-level to begin with (no exact street
  address involved anywhere in this feature), so there's nothing hidden
  or approximated here; it's just the natural precision of the data.

## Update (2026-09-23)

Two follow-ups since this file was first shared:

1. Both map routes now accept a **Carrier** token too, not just Driver
   (see `docs/api/transport-offer-carrier-support.md`).
2. Each individual pin now carries `route` (see the example above) — it
   didn't when this endpoint first shipped.

Nothing else changed.
