# Cross-Browser / Cross-Viewport Testing

Tested with Playwright driving the actual installed Chrome and Edge
browsers (not the Chromium test binary) across 3 viewports, on the 4 pages
most relevant to the purchase flow.

- Viewports: 375×667 (mobile), 768×1024 (tablet), 1440×900 (desktop)
- Pages: Shop, Product (Beanie), Cart, Checkout
- 2 browsers × 3 viewports × 4 pages = 24 screenshots, in
  `docs/evidence/cross-browser/`

## A real bug this testing found

The first full run showed the checkout page stuck in a loading skeleton,
on every single browser/viewport combination. The order summary and
payment options just never rendered. At first that looked like it might be
an artifact of running the test too fast, but it kept happening even after
adding pacing delays between page loads, so something real was going on.

The cause: WooCommerce PayPal Payments' "Pay Later" messaging widget,
enabled on the product, cart and checkout pages, calls PayPal's SDK
client-token endpoint as soon as the page loads. That endpoint rejects
`localhost` as a domain outright, confirmed by replaying the exact request
with curl and getting PayPal's own HTTP 400 back. The plugin's circuit
breaker then marks the credentials as "dead," and on this version of the
plugin that failure is bad enough to stall the entire WooCommerce Blocks
checkout render, not just the one widget.

The fix: turn off Pay Later messaging and Venmo. Both depend on the same
client-token call, and neither is relevant to this store anyway (Venmo is
US-only). This is a settings change in WooCommerce → PayPal, not a code
change, so there's nothing to commit for it. The actual PayPal checkout
button, the payment path that matters for Problem 1, never depended on
this endpoint and worked the whole time.

Why it's worth mentioning beyond local dev: it's a real resilience gap. A
secondary, non-essential payment widget was able to take down the entire
checkout page, which is close to the exact kind of failure the client's
"orders left in an inconsistent state" concern is about. `localhost`
triggers it reliably here, but any brief PayPal API hiccup in production
could trip the same failure mode. Worth re-testing this specific scenario
once the site has a real domain, before go-live.

## After the fix

All 24 screenshots show the checkout rendering correctly, billing form,
payment method selection, order summary, an enabled "Place Order" button,
with no layout breakage at any size tested. The color-contrast fix from
Problem 2 (the darker price color) is also visible and legible across all
of them.
