# Postman Collection — v3

```
docs/postman/v3/IziDriver_API_v3.postman_collection.json
```

Standard **Postman Collection Format v2.1.0**, importable as-is. Built from
the v2 file (`docs/postman/IziDriver_API_UPDATED.postman_collection.json`),
which stays where it is as the previous release's record — v3 is a new file,
not an edit of that one. For the history of how the collection got here
(the original published Documenter collection, the `{{base_url}}` and
per-actor token variables, the 63 endpoints added in v2), read
`docs/postman/POSTMAN_CHANGELOG.md`; none of that is repeated here.

156 requests, 5 top-level folders (Carrier, Admin, Driver, Common, Client) —
unchanged from v2. **11 requests carry an `[UPDATED]` tag in this release and
no request was added or removed.**

---

## Status tags

Same convention as v2: tags describe *this* release, not all time. Every
`[NEW]` / `[UPDATED]` from v2 was cleared at the start of this pass, and the
v2 release notes embedded in those endpoints' descriptions went with them —
an endpoint that says "[UPDATED this release]" in the v3 file changed in v3.
`[DEPRECATED]` is left alone; it describes an endpoint's future rather than
its last change.

---

## What changed

One feature, in the Cargo domain: **how a cargo states what it pays and in
what form.** Everything below is additive to the request contract — a client
app that sends exactly what it sent against v2 keeps working — with a single
exception, flagged under *Behaviour change* below, that is worth reading
before you ship.

### 1. `payment_methods` — a cargo accepts several forms of payment

A Client ticks any combination of three:

| value | meaning |
| --- | --- |
| `cash` | Naqd |
| `transfer` | Perechisleniye / bank transfer |
| `half_cash_half_transfer` | Yarim naqd, yarim perechisleniye |

```json
"payment_methods": ["cash", "transfer"]
```

Optional on create and on update. Leave it out or send `[]` and the cargo
states no form of payment — that is a normal posting, not an incomplete one,
and it means the form of payment is part of what gets agreed.

- A value outside the table is a `422` on `payment_methods.<index>`; so is a
  duplicate.
- Stored and returned in the enum's own order, so two cargos accepting the
  same pair always serialise identically regardless of tick order.
- On the way out it is **always an array, never `null`** — a caller rendering
  tick-boxes never has to branch on "none chosen". A second key,
  `payment_method_labels`, carries the display strings for the same entries
  in the same order (`["Cash", "Bank transfer"]`). Render the labels, match on
  the values; the values go straight back into a create/update body.

### 2. `note` — the Client's own remark

Free text, max 2000 characters, `null` when unset. It sits **next to**
`additional_info`, which describes the load itself; neither replaces the
other. Send `"note": null` on an update to clear it. It is also matched by the
existing `?search=` filter, alongside `name` and `additional_info`.

### 3. Price and "kelishiladi" are now two independent optional choices

`initial_price` used to be **required unless** `is_negotiable` was `true`.
It is now simply optional, and so is the tick:

| you send | you get |
| --- | --- |
| a price, no tick | fixed price, `is_negotiable: false` |
| a price **and** the tick | that price stands as an **asking** price, `is_negotiable: true` |
| no price at all (tick or not) | `is_negotiable: true` |

The last row is an invariant, not a default: a cargo with no price is always
negotiable, on create and on update alike. Sending
`{"is_negotiable": false}` with no price does not produce a cargo that names
neither a price nor a willingness to negotiate one — there is no such state.

**The `POST /client/cargos` validation error on `initial_price` is therefore
gone.** If your client app tests for it, that test now fails.

#### Behaviour change: ticking negotiable no longer wipes the price

Previously `PUT /client/cargos/{id}` with `{"is_negotiable": true}` silently
set `initial_price` and `initial_currency_id` to `null`. It no longer does —
the price survives, and the tick only marks it as open to offers.

To actually remove a price, send `"initial_price": null`. The cargo then goes
back to `is_negotiable: true` and `initial_currency` is cleared with it.

This is the one change in v3 that can alter what an unmodified client app
produces, which is why it is called out on both write endpoints and in the
collection's own description.

### 4. `payment_method` filter on the browse/listing endpoints

```
?payment_method=cash
```

Matches on **contains, not equals**: it returns a cargo that accepts cash
*and* transfer, not only the cash-only ones — a Driver looking for cash work
wants both. A cargo that named no method is excluded, since the filter asks
for a stated method and that cargo states none. Combines with every existing
filter.

Available on `GET /client/cargos`, `GET /client/public-cargos`,
`GET /driver/marketplace/cargos` and `GET /carrier/cargos`.

### 5. `dangerous` — no change

Listed here only because it came up as a requirement: the hazardous-cargo
flag already existed and still works exactly as before. `dangerous` (and
`fragile`, `temperature_controlled`) are booleans on create/update, are
returned on the Client and marketplace cargo views, and are filterable via
`?dangerous=true`. Nothing about them changed in v3.

---

## The 11 tagged endpoints

| Folder | Endpoint | What changed |
| --- | --- | --- |
| Client > Cargo (own) | `POST /client/cargos` | new request fields, price optional, new response keys |
| Client > Cargo (own) | `PUT /client/cargos/{id}` | same, plus the negotiable/price behaviour change |
| Client > Cargo (own) | `GET /client/cargos` | new response keys, `payment_method` filter |
| Client > Cargo (own) | `GET /client/cargos/{id}` | new response keys |
| Client > Cargo (own) | `POST /client/cargos/{id}/cancel` | new response keys (returns the cargo) |
| Client > Dashboard | `GET /client/dashboard` | new response keys on `recent_cargos` |
| Client > Public Cargos | `GET /client/public-cargos` | `payment_method` filter |
| Driver > Cargo Marketplace | `GET /driver/marketplace/cargos` | new response keys, `payment_method` filter |
| Driver > Cargo Marketplace | `GET /driver/marketplace/cargos/{id}` | new response keys |
| Carrier > Cargo Marketplace | `GET /carrier/cargos` | new response keys, `payment_method` filter |
| Carrier > Cargo Marketplace | `GET /carrier/cargos/{id}` | new response keys |

### Endpoints deliberately left untagged

`payment_methods`, `payment_method_labels` and `note` also appear inside the
embedded `cargo` block wherever an **offer**, **assignment** or **trip-job**
response carries one — they all render the cargo through the same
`CargoMarketplaceResource`. Those endpoints are not tagged, because nothing
about their own contract changed and tagging thirty endpoints for an additive
key three levels down is how a release tag stops carrying information. If you
read a `cargo` block anywhere in this collection, expect the three keys.

---

## How this was verified

Every field, rule and error above was read off the actual classes, not
inferred from the endpoint:

- `App\Domain\Cargo\Enums\CargoPaymentMethod` — the three values and labels
- `App\Http\Requests\Api\Client\Cargo\StoreCargoRequest` /
  `UpdateCargoRequest` — which fields are optional and what returns `422`
- `App\Domain\Cargo\Actions\CreateCargoAction` / `UpdateCargoAction` — the
  price/negotiable invariant and the clearing rules
- `App\Http\Resources\Client\CargoResource` and
  `App\Http\Resources\Cargo\CargoMarketplaceResource` — response key order,
  which is the order the example responses in the collection use
- `App\Repositories\Cargo\CargoRepository::applyCargoFilters` — the
  contains-not-equals semantics of `payment_method`
- `tests/Feature/Api/CargoPricingApiTest` — all 14 cases pass, including the
  six added for this release
