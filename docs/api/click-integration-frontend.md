# Click Integration — frontend integration guide

Everything the frontend needs to build "pay by Click" screens: for a
Service payment (KazEPI, UzEPI, etc.) and for topping up a wallet. Read
this whole file before writing any UI — the confirmation is **asynchronous**
(a webhook, not the checkout page closing), which changes how you must
build the "waiting for payment" screen.

If you're a Claude session working on the frontend: this file is
self-contained — you don't need to read any other backend doc to
integrate Click. It assumes you've already read
`docs/api/services-wallet-frontend.md` (for the Service/Wallet endpoints
that exist independently of Click).

---

## 1. The big picture — two independent uses of Click

Click is wired into exactly two places in this backend, and they are
**completely independent of each other** (different checkout link
endpoint, different money destination, but the exact same underlying
mechanism):

| # | What the driver/carrier is paying for | Checkout link endpoint | What happens on confirmation |
|---|---|---|---|
| 1 | A specific Service request (KazEPI, UzEPI, Queue, ...) | `GET /driver/services/{type}/click-link` | That Service's `status` becomes `payment_approved` |
| 2 | Topping up their own wallet balance | `GET /{driver,carrier}/wallet/click-link?amount=` | Their wallet `balance` increases by that amount |

Both are driven by the exact same backend machinery
(`App\Domain\Click\*`) — the only difference is what gets updated once
Click confirms the payment. You do not need to (and cannot) tell the
backend which "mode" you're in — it's implied entirely by which checkout
link endpoint you called.

---

## 2. The critical thing to understand: confirmation is ASYNC

This is the #1 thing that trips up a frontend built for a "normal" payment
gateway. The flow is:

```
1. App calls GET .../click-link
2. Backend returns { url, click_transaction_id }
3. App opens `url` in a WebView (or browser)
4. User pays on Click's own page
5. Click's page closes / redirects to your return_url  ← this is NOT confirmation
6. Click's SERVERS call OUR backend directly (a webhook), separately,
   usually within a few seconds of step 4-5, but not synchronized with it
7. Only after step 6 does the Service status / wallet balance actually change
```

**Step 5 and step 6 are not the same event, and step 5 can happen before,
after, or without step 6 ever completing reliably in the exact same
moment.** Do NOT write code like:

```js
// WRONG — do not do this
webview.onClose(() => {
  showSuccessScreen(); // the backend might not have processed the payment yet!
});
```

Instead, after the WebView closes (for any reason — success, cancel, back
button), **poll the underlying resource** for a few seconds until it
reflects the new state, or until a timeout:

```js
// Right idea (pseudocode)
webview.onClose(async () => {
  showSpinner("To'lov tasdiqlanishini kutmoqdamiz...");
  const confirmed = await pollUntil(
    () => fetchServiceStatus(type) === 'payment_approved', // or fetchWalletBalance() increased
    { intervalMs: 2000, timeoutMs: 30000 }
  );
  confirmed ? showSuccessScreen() : showStillPendingScreen();
});
```

- For a **Service payment**: poll `GET /driver/services/{type}` (the
  "active request" endpoint you already use) and check
  `data.active.status === 'payment_approved'`, or that `data.active` has
  become `null` (also fine — it means status moved past what "active"
  returns) — either way, `GET /driver/services/{type}/{id}` (by the known
  id) always works regardless of status and is the more precise one to
  poll if you already have the id.
- For a **wallet top-up**: poll `GET /{guard}/wallet` and check if
  `data.balance` increased by the expected amount.
- If the timeout is reached without confirmation, **don't show an error**
  — show a neutral "still processing, check back shortly" screen. The
  payment may still complete a little later (Click's webhook call to us
  could be delayed, e.g. by their own retry logic) — a push
  notification already fires the moment it's actually confirmed (see §6),
  so the user doesn't have to keep the screen open.

---

## 3. Endpoint 1 — Pay for a Service via Click

### `GET /driver/services/{type}/click-link`

Auth: driver bearer token. `{type}` is the same 8 values as everywhere
else in the Service API (`queue`, `kazepi`, `uzepi`, `russia_queue`,
`insurance`, `guarantee`, `bakat`, `kazavtajuli`).

**Preconditions** (else you get an error, see §5):
- The driver must have an **active** request of this type already
  (created via `POST /driver/services/{type}` — same as before, unrelated
  to Click).
- That request must have a non-null `price` (it almost always does once
  pricing is seeded — see the existing Service docs).

**Query params**:
| Param | Required | Notes |
|---|---|---|
| `return_url` | No | Where Click's page redirects the browser/WebView after the user finishes paying. Use a deep link back into your app (e.g. `izidriver://services/queue`). If omitted, Click uses its own default post-payment page. |

**Response 200**:
```json
{
  "success": true,
  "message": "success",
  "data": {
    "url": "https://my.click.uz/services/pay?service_id=112571&merchant_id=...&amount=32000.00&transaction_param=42&return_url=izidriver%3A%2F%2Fservices%2Fqueue",
    "click_transaction_id": 42
  }
}
```

- Open `data.url` in a WebView. That's the entire integration on this
  side — you never construct this URL yourself, never touch Click's
  `merchant_id`/`service_id`, and never see a `secret_key`.
- `click_transaction_id` — you can ignore it entirely for a normal flow
  (polling the Service by its own id/type is enough). Keep it around only
  if you want to build a "payment history / debug" screen later — it's
  our own internal id for this specific checkout attempt, not something
  Click's UI shows the user.
- Calling this endpoint again (e.g. user backed out and wants to retry)
  is completely safe — it creates a **new** checkout attempt each time,
  with its own fresh `click_transaction_id`. There is no limit and no
  "you already have one pending" error.

### What changes once Click confirms

The Service's `status` field moves `waiting_payment` (or `pending_review`
for `russia_queue`/`insurance`, which skip the waiting-payment stage) →
`payment_approved` — **identical end state to paying from wallet**. Every
other field you already read from `ServiceResource` (see
`docs/api/services-wallet-frontend.md`) behaves exactly the same
afterward; there is nothing Click-specific in the Service's own JSON
shape.

---

## 4. Endpoint 2 — Top up my own wallet via Click

### `GET /{guard}/wallet/click-link`

Auth: `{guard}` is whichever you're logged in as — `driver` or `carrier`.
Same shape for both.

**Query params**:
| Param | Required | Notes |
|---|---|---|
| `amount` | **Yes** | How much to top up, in so'm. Any positive number — there is no minimum/maximum enforced today. |
| `return_url` | No | Same as above — your deep link back into the wallet screen. |

**Response 200** — identical shape to the Service one:
```json
{
  "success": true,
  "message": "success",
  "data": {
    "url": "https://my.click.uz/services/pay?service_id=112571&merchant_id=...&amount=20000.00&transaction_param=43&return_url=...",
    "click_transaction_id": 43
  }
}
```

Open `data.url` the same way. After confirmation, poll
`GET /{guard}/wallet` — `data.balance` will have increased by exactly
`amount`, and `data.transactions` (paginated, newest first) will have a
new entry:

```json
{ "id": 15, "type": "credit", "amount": "20000.00", "source": "click", "status": "completed", "reason": null, "created_at": "..." }
```

`source: "click"` is how you can tell a Click top-up apart from an
admin-manual one (`source: "manual"`) in the transaction history UI, if
you want to show a different icon/label for each.

---

## 5. Errors you need to handle

Both `click-link` endpoints use the project's standard error shape —
`422` with `App\Exceptions\ApiException`'s `{key, params}` body, same
pattern as every other endpoint you already handle:

| Situation | Endpoint | Response |
|---|---|---|
| No active Service request of this `{type}` yet | Service click-link | `404`, `{"success": false, "message": {"key": "response.service.no_active_request", "params": {"type": "queue"}}}` — same error `pay-from-wallet` already gives you; show "avval so'rov yarating" |
| Active request has no price set (pricing not seeded for that type/condition) | Service click-link | `422`, `{"key": "response.service.price_not_set"}` — same as the existing wallet-pay error; show "narx aniqlanmagan, admin bilan bog'laning" |
| `amount` missing/zero/negative | Wallet click-link | `422`, standard Laravel validation error shape (`{"message": "...", "errors": {"amount": [...]}}`) — same as any other `FormRequest`-validated endpoint |
| Not logged in | Either | `401` — same as every other authenticated endpoint |

There is **no "Click rejected the card" error you'll ever receive
directly** — that failure happens entirely on Click's own page (the user
sees it there, in their UI, before ever coming back to you). From your
side, a failed/cancelled Click payment simply means the Service/wallet
**never changes state** — the polling in §2 times out, and the user can
just try again (open the checkout link again).

---

## 6. Push notification — you don't have to rely on polling alone

The moment a Service payment is confirmed via Click, the driver already
gets a push notification (same mechanism as the existing "your service
payment was approved" notification — nothing new to integrate on your
end if you already handle the app's general notification channel):

- Title/message keys: `response.natification.service_payment_approved_title`
  / `..._message` (translated server-side into whatever the driver's app
  locale is).

There is currently **no push notification for a wallet top-up** — only
the Service payment path notifies. For wallet top-ups, polling (§2) is
the only signal today.

---

## 7. What did NOT change — don't touch these

- **The old "upload a payment receipt screenshot" flow is gone
  entirely** — `POST /driver/services/{type}/payment`,
  `approve-payment`, `reject-payment` no longer exist (`404` if you still
  call them). If your app has a "chek yuklash" button/screen for Services,
  **remove it** — there are now exactly two ways to pay: wallet, or Click.
- **"Pay from wallet" is completely unchanged** —
  `POST /driver/services/{type}/pay-from-wallet` still works exactly as
  documented in `docs/api/services-wallet-frontend.md`. Keep offering it
  as the other option alongside Click, same as before (see that doc for
  the "show the driver's balance first" UX advice — still applies).
- **Admin's wallet top-up/debit endpoints are unchanged** — Click is
  purely a new *self-service* path alongside the existing admin-manual
  one; nothing about the admin panel's wallet screens needs updating.

---

## 8. Quick reference — every new endpoint in one place

| Method | Path | Auth | Purpose |
|---|---|---|---|
| GET | `/driver/services/{type}/click-link?return_url=` | driver | Checkout link to pay for the driver's active Service request |
| GET | `/driver/wallet/click-link?amount=&return_url=` | driver | Checkout link to top up own wallet |
| GET | `/carrier/wallet/click-link?amount=&return_url=` | carrier | Same, for Carrier |

Everything else you need to read/poll afterward
(`GET /driver/services/{type}`, `GET /driver/services/{type}/{id}`,
`GET /{guard}/wallet`) already exists and is documented in
`docs/api/services-wallet-frontend.md` — this file only covers what's new.
