# Transport Offer — Carrier support added

Short addendum to the Transport Offer docs already shared — Carrier can
now do everything a Driver could on this feature. Nothing else changed.

## What changed

Every Transport Offer endpoint now accepts **either** a Driver **or** a
Carrier bearer token (was Driver-only before):

- Post / browse / edit / delete a Transport Offer
- Contact another poster (opens a chat)
- Accept / reject / complete a booking request on your own offer
- Leave and receive reviews

Booking requests themselves are not sent from this API: they arrive from
another app through an API later (no sending endpoint exists here yet).

## What did NOT change

- **No new endpoints, no new fields.** Every URL, request body, and
  response shape is exactly what's already documented.
- **`owner`/`requester`/`reviewer` blocks already supported this** — they
  were always `{ "type": "driver"|"carrier"|..., "id": ..., "name": ... }`,
  generic from day one. Just render whatever `type` comes back; no new
  case to add beyond what your code should already handle.
- The public, no-auth dashboard endpoints
  (`/dashboard/transport-offers*`) were never guard-restricted to begin
  with — unaffected either way.

## The one thing to double check on your side

If your UI ever hard-coded an assumption like "the poster/requester is
always a Driver" (e.g. a label, an icon, a profile-link builder keyed only
off `driver_id`), that assumption is no longer safe — branch on
`type` (`"driver"` vs `"carrier"`).
