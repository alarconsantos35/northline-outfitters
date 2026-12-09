# Cross-Browser / Cross-Viewport Testing

Tested with Playwright driving the actual installed **Chrome** and **Edge**
browsers (not the Chromium test binary) across 3 viewports, on the 4 pages
most relevant to the purchase flow:

- Viewports: **375×667** (mobile), **768×1024** (tablet), **1440×900** (desktop)
- Pages: Shop, Product (Beanie), Cart, Checkout
- 2 browsers × 3 viewports × 4 pages = 24 screenshots, in `docs/evidence/cross-browser/`

## A real bug this testing found

The first full run showed the **Checkout page stuck in a loading skeleton**
(Order summary and Payment options never rendered) on **every** browser/
viewport combination. This looked at first like a side effect of running the
test quickly, but it reproduced consistently even after adding pacing delays
between page loads, so it wasn't a timing artifact — it needed a real cause.

**Root cause:** WooCommerce PayPal Payments' "Pay Later" messaging widget
(enabled on product/cart/checkout) calls PayPal's SDK `client-token` endpoint
on page load. That endpoint rejects `localhost` as a domain — confirmed by
replaying the exact request with `curl`, which got back PayPal's own `HTTP
400`. The plugin's own circuit breaker then marks the credentials "dead,"
and on this plugin version the failure is severe enough to stall the entire
WooCommerce Blocks checkout render — not just the Pay Later widget.

**Fix applied:** disabled Pay Later messaging and Venmo (both depend on the
same client-token call, and neither is relevant to this store — Venmo is
US-only). This is a one-time WooCommerce → PayPal settings change, not a code
change, so it is not in the repo. The core PayPal checkout button (the
payment path actually validated for Problem 1) never depended on this
endpoint and worked throughout.

**Why this matters beyond local dev:** it's a real resilience gap — a
secondary, non-essential payment widget failing was able to take down the
whole checkout page, exactly the kind of failure the client's "orders left
in an inconsistent state" concern is about. `localhost` triggers it
reliably, but any transient PayPal API hiccup in production could trigger
the same failure mode. Recommend re-testing this specific scenario once the
site has a real domain, before go-live.

## After the fix

All 24 screenshots show the checkout rendering correctly (billing form,
payment method selection, order summary, enabled "Place Order" button) with
no layout breakage across viewports. The color-contrast fix from Problem 2
(darker price color) is also visible and legible at every size tested.
