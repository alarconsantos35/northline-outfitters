# Accessibility & SEO Audit — Northline Outfitters

Audit tool: Lighthouse 13.8.0 (mobile emulation), run against the local
site. Raw reports (HTML + JSON) are in `docs/evidence/lighthouse/`.

## Scores

| Page | Accessibility | SEO | Best Practices | Performance |
|---|---|---|---|---|
| Home / Shop | 100 | 100 | 100 | 90 |
| Product (Beanie) | 100 | 100 | 73 | 74 |
| Cart | 100 (was 98) | 58 | 96 | 57 |

Cart's Performance and SEO numbers aren't comparable to Home/Product: it's a
transactional page, not a landing page, so a lower Performance score (no
caching configured yet — see the go-live checklist) and a low SEO score
(the page is deliberately `noindex`, see below) don't reflect the same kind
of problem a low score on Shop or Product would.

## Prioritized findings

### 1. High — Cart/Checkout skip-link had no target (fixed)

Lighthouse: "Skip links are not focusable" on Cart (the underlying cause
is a missing anchor, not a missing `tabindex`). Cart and Checkout render
through a block template whose main landmark is `id="content"`, while
every other page uses the classic template's `id="main"`. The original
accessibility fix (`hello_elementor_skip_link_url` filter, done for the
screen-reader complaint that triggered this whole audit) pointed every
page at `#main`, so on Cart and Checkout specifically the skip link went
nowhere — on exactly the two pages a screen-reader user is most likely to
need it, right before checking out.

Fixed in `hello-elementor-child/functions.php`: the filter now returns
`#content` on `is_cart() || is_checkout()`. Verified before/after with
Lighthouse: Cart accessibility went 98 → 100.

### 2. Medium — PayPal client-token errors on Product and Cart pages

Console errors on both pages (`docs/evidence/lighthouse/product.report.json`,
`cart.report.json`): the PayPal SDK still tries to fetch a client token for
its "Pay Later" messaging widget and gets a 500/503 back, same root cause
as the Checkout-blocking bug already documented in
`cross-browser-testing.md` (PayPal's client-token endpoint rejects
`localhost`). Disabling Pay Later/Venmo in WooCommerce → PayPal settings
stopped it from blocking checkout, but the SDK script still attempts the
call on Product and Cart, failing silently. It doesn't break rendering
there, but it's a real third-party-cookie / failed-network-request
best-practices hit, and worth re-checking once the site has a real domain
(the same way `environment-workflow.md`'s go-live checklist already flags
re-testing the checkout-blocking version of this).

Not fixed here: no WooCommerce/PayPal Payments setting currently exists to
suppress widget loading from Product/Cart without also removing it from
Checkout, and building a custom fix for a cosmetic console error wasn't in
scope.

### 3. Low — Cart/Checkout are not crawlable and have no meta description

Lighthouse flags both as SEO issues. Both are intentional: WooCommerce
marks Cart/Checkout `noindex` by default, and search visibility for a
page whose content is always "whatever's in your cart right now" would be
actively wrong. No action taken.

### 4. Informational — Performance gap is a caching/hosting gap, not code

Product (74) and Cart (57) Performance scores reflect unoptimized local
dev (no page cache, no CDN, fonts served locally). This is already called
out in `environment-workflow.md`'s go-live checklist ("Turn on page
caching and a CDN before go-live").

## What was already fixed before this audit (carried over from the original accessibility pass)

- Skip-link target on classic-template pages (`functions.php`)
- WooCommerce price/sale-badge color contrast (`style.css`)
- Missing image alt-text fallback (`northline-base/includes/accessibility.php`)
- Missing meta description fallback (`northline-base/includes/seo.php`) +
  Yoast SEO for the cases Yoast covers
- Physical `robots.txt` pointing at the sitemap
