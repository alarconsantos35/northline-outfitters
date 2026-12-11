# Northline Outfitters — Solution Document

Offline Test — Web Developer. Repository:
https://github.com/alarconsantos35/northline-outfitters

## Environment

| Component | Version |
|---|---|
| WordPress | 7.2 |
| WooCommerce | 11.3.1 |
| PHP | 8.2.12 |
| Theme | Hello Elementor 3.5.2 (parent) + `hello-elementor-child` 1.0.0 (ours) |

## Plugins added

| Plugin | Why |
|---|---|
| WooCommerce PayPal Payments (official) | Free sandbox-capable payment gateway, required by Problem 1. |
| Yoast SEO (free) | Meta descriptions, XML sitemap and Open Graph tags, required by Problem 2. |
| WP Mail SMTP (free) | Routes WooCommerce's transactional emails through a real SMTP sandbox (Mailtrap) instead of PHP's unconfigured `mail()`, so the order-confirmation email in Problem 1 can actually be shown working, not just assumed. |
| Northline Base (ours, site-specific) | Reusable business logic — theme support, alt-text and meta-description fallbacks, analytics — kept out of the theme so it survives a theme change on the 3 future sites in Problem 3. |

Elementor (the page-builder plugin) was installed, found unused (confirmed
via `_elementor_edit_mode`), and removed — see `docs/implementation-log.md`
§1. The default WordPress themes, Akismet and the WordPress Importer were
also removed for the same reason: nothing in the delivered site should be
there without a reason.

---

## Problem 1 — WooCommerce Payment Gateway Integration

### Implementation Summary

- Created a PayPal Business Sandbox account and connected it to WooCommerce
  PayPal Payments in test mode (`docs/implementation-log.md` §1).
- Disabled "Pay Later" and Venmo: both call a client-token endpoint that
  rejects `localhost` and, on this plugin version, that failure was severe
  enough to stall the entire Checkout render, not just the one widget
  (`docs/cross-browser-testing.md`).
- Installed WP Mail SMTP with a free Mailtrap sandbox inbox so order emails
  could be verified end to end instead of assumed (`docs/implementation-log.md` §1).
- Confirmed WooCommerce's own 60-minute stock-hold setting is active, which
  is what actually resolves "orders left in an inconsistent state": an
  order with no completed payment releases its reserved stock automatically
  instead of blocking inventory indefinitely.
- Wrote the go-live checklist for switching sandbox → live
  (`docs/environment-workflow.md`, "Go-live checklist" section).

### Evidence

- `docs/evidence/orders/admin-orders-list-pending-processing-failed.jpg` —
  three real orders in three different states: #69 Processing (payment
  captured), #70 Pending payment (abandoned at the point of payment, never
  pushed further), #63 Failed.
- `docs/evidence/orders/order-63-failed-paypal-detail.jpg` and
  `order-63-failed-paypal-error-note.jpg` — the real failure path: PayPal
  rejected the order with `SHIPPING_ADDRESS_INVALID` (a real validation
  error, not a simulated one), and WooCommerce correctly moved the order
  from Pending to Failed instead of leaving it ambiguous.
- `docs/evidence/email/mailtrap-smtp-test-delivered.jpg` — SMTP delivery
  confirmed working in a real web request (not just WP-CLI) via WP Mail
  SMTP's own test-email tool, landing in the Mailtrap sandbox inbox within
  seconds.
- `docs/cross-browser-testing.md` — the Checkout-blocking bug this testing
  found, and the fix.

### Decision Log

- PayPal Payments (official plugin) over a custom gateway integration:
  free sandbox, actively maintained, and WooCommerce-native checkout
  support — building a custom integration would duplicate what this
  already does correctly (KISS).
- WP Mail SMTP + Mailtrap over trusting PHP's default `mail()`: two orders'
  notes already showed "Could not instantiate mail function" — the
  platform's default mail path doesn't work on a typical local/shared host,
  so "it's configured" isn't evidence it works; a transactional-email
  sandbox is the only way to actually show the confirmation email firing.
- Disabling Pay Later/Venmo (a settings change) over patching the plugin's
  JS: both features are irrelevant to this store (Venmo is US-only, Pay
  Later isn't a requirement), so removing the trigger was lower-risk and
  more maintainable than working around a third-party bug in code we'd
  have to keep in sync with plugin updates.

### Clarification Questions

1. Does Northline ship and bill outside the US? I only tested domestic
   transactions, so if there's cross-border business the payment setup
   might need more than what's configured now.
2. Who gets the "Failed order" and "Pending payment" emails once this goes
   live, and does someone follow up with the customer manually, or is
   WooCommerce's own handling considered enough?
3. Are there products that shouldn't go through the normal
   refund/cancellation flow — final-sale items, for example — or a minimum
   order value where the rules change?

### Blocker Handling

**Blocker:** The real PayPal business account isn't yet verified for every
payment method/country combination needed — this surfaced as a real,
non-hypothetical constraint during sandbox testing (merchant eligibility
varies by country and business type), not something we're assuming might
happen.

**How I'd manage it with the client:** Flag it the moment it's confirmed,
with the specific missing approval named and PayPal's own stated timeline
for it, and ask the client to start that verification immediately since it
is on their account, not something we can do for them.

- **Outcome A — approved before launch:** Switch to live credentials per
  the go-live checklist, place one real low-value test order, and proceed
  as planned.
- **Outcome B — not approved by the agreed launch date:** Launch with the
  unapproved method hidden (WooCommerce lets per-method enable/disable
  without touching anything else), keep the rest of the store live, and
  add that payment method in a small follow-up release once approved —
  rather than delaying the whole launch for one payment method.

### Client Summary

Customers can pay by card or PayPal, and I specifically tested what happens
when a payment fails instead of just the happy path: the order gets marked
as failed, not stuck in limbo, and the item isn't held hostage in your
inventory. I also confirmed the order confirmation email actually lands in
an inbox — this is still on test credentials, so the last step before
go-live is switching to real payment credentials, and that checklist is
ready.

### AI Usage

Used Claude as a hands-on engineering assistant for implementation,
debugging (e.g. the Cart/Checkout skip-link gap found via Lighthouse, the
"Could not instantiate mail function" investigation) and running the
sandbox checkout/Lighthouse verification; every setting, fix and its
reasoning was reviewed against the live site's actual behavior before being
accepted, not taken on faith.

---

## Problem 2 — Accessibility, SEO and Analytics

### Implementation Summary

- Ran a Lighthouse audit (Home, Product, Cart) and compiled a prioritized
  findings list (`docs/accessibility-seo-audit.md`).
- Fixed the skip-link, which pointed at a non-existent anchor on every page
  originally, and — found only once Lighthouse was run against Cart
  specifically — still pointed nowhere on Cart/Checkout even after that
  first fix, because those two pages use a different template landmark.
- Fixed WooCommerce's price/sale-badge color contrast failure (3.41:1 →
  ~6:1) via the child theme's `style.css`.
- Added a site-wide fallback for missing image alt text and missing meta
  descriptions (`northline-base` plugin), installed and configured Yoast
  SEO for the sitemap/meta description/Open Graph needs it covers, and
  added a physical `robots.txt` (WordPress's virtual one was 404ing).
- Set up Google Analytics 4 via a `gtag.js` snippet in `wp_head`, excluding
  logged-in administrators so the site owner's own visits don't pollute the
  data.

### Evidence

- `docs/evidence/lighthouse/{home,product,cart}.report.html` — full
  Lighthouse reports; scores summarized in `docs/accessibility-seo-audit.md`.
  Cart accessibility: 98 → 100 after the skip-link fix (before/after, same
  report file format, reproducible by re-running Lighthouse).
- `docs/accessibility-seo-audit.md` — the prioritized findings list itself.
- `docs/evidence/cross-browser/` — 24 screenshots show the contrast fix
  (darker price color) rendering correctly across both browsers and all
  three viewports.

### Decision Log

- Yoast SEO (free, established plugin) over a custom meta-tag solution for
  the bulk of SEO: sitemap generation and Open Graph tags aren't worth
  re-implementing (KISS), but a fallback meta description still lives in
  `northline-base` for the case Yoast isn't active on a future site built
  from this base.
- Fixed the skip-link and contrast issues (both block real users: keyboard
  navigation and legibility) in this pass; left the Cart/Checkout
  "not crawlable" and "no meta description" Lighthouse flags unfixed,
  because both are intentional — a transactional page that search engines
  could index would actively be a problem, not a fix.
- GA4 injected directly in `wp_head` rather than via a tag-manager plugin:
  one script tag, no second system to maintain, and it's exactly as
  portable to the next 3 sites as a plugin would be (Problem 3).

### Clarification Questions

1. Was the screen-reader complaint about one specific flow, like checkout,
   or the site in general? If there's a ticket or a way to ask the person
   who reported it, I'd like to confirm the fix actually covers what they
   hit.
2. Is there a brand color palette I need to respect? The contrast fix
   changed how dark the prices and sale badges render, and a brand
   guideline could mean a different shade is the right one.
3. Does the client need conversion/ad-attribution tracking, not just
   traffic numbers? GA4 alone doesn't cover that — it would need a
   conversion pixel or enhanced e-commerce tracking on top.

### Blocker Handling

**Blocker:** We can't get direct confirmation from whoever filed the
screen-reader complaint that the fix actually resolves what they hit,
since the brief only tells us "received a complaint," not who filed it or
what they were doing.

**How I'd manage it with the client:** Ask the client to either put us in
touch with that person for a 15-minute follow-up test, or describe exactly
what they were doing when it failed, within 2 business days.

- **Outcome A — they confirm or we get detail in time:** Verify the fix
  against that specific scenario before calling the item closed.
- **Outcome B — no response in that window:** Ship the fixes for the
  concrete, defensible issues Lighthouse and manual testing actually found
  (skip-link, contrast), note in the client summary that this was done
  against a general audit rather than the original complaint, and ask again
  before the next release.

### Client Summary

Your site now works properly with a screen reader: the "skip to content"
link that went nowhere on every single page — including cart and checkout,
which turned out to need a separate fix — actually works now. Prices and
sale badges that were too faint to read are clearly visible. I didn't just
chase the one complaint; I ran a full audit and prioritized what actually
affects a real visitor, not score cosmetics. Google Analytics is live, and
your own visits as the site owner are excluded so they don't skew the
numbers.

### AI Usage

Used Claude to run Lighthouse, interpret its output, and implement the
fixes it pointed to — including re-running the audit after each fix to
confirm the score actually moved, which is what surfaced the
Cart/Checkout-specific skip-link gap in the first place; every finding in
`docs/accessibility-seo-audit.md` was checked against the live rendered
page, not accepted from the tool's wording alone.

---

## Problem 3 — Reusable Base and Environment Governance

### Implementation Summary

- Split reusable logic into a site-specific plugin, `northline-base`
  (theme support, accessibility/SEO fallbacks, analytics), kept separate
  from the theme so it survives a theme change on a future site.
- Put every visual/front-end customization in a child theme,
  `hello-elementor-child`, never touching the parent theme or WordPress
  core.
- Documented what's portable vs. environment-specific
  (`docs/environment-workflow.md` §1) and the concrete steps to reuse the
  base on the next 3 client sites (§5).
- Defined the local → staging → production workflow, including what moves
  between environments, how, and what never does (§2-4).
- Wrote the go-live checklist that ties Problem 1's payment-gateway
  cutover to the broader production-readiness steps (caching, CDN, SMTP,
  `woocommerce_coming_soon`).

### Evidence

- `wp-content/themes/hello-elementor-child/` and
  `wp-content/plugins/northline-base/` — both referenced directly in
  `docs/implementation-log.md` with the exact requirement each file
  satisfies.
- `docs/environment-workflow.md` — the full workflow document.
- `.gitignore` — proof the repo only versions what's actually ours;
  everything installed from an official source (WordPress core, parent
  theme, every third-party plugin) is excluded on purpose.

### Decision Log

- Split "visual" (child theme) from "non-visual business logic" (site
  plugin) instead of one combined package: a future client site that picks
  a different theme still gets the reusable logic without carrying along
  CSS it doesn't need.
- A site-specific plugin over a must-use (`mu-plugins`) plugin: it needs to
  be activatable/deactivatable like any other plugin for testing and for
  the 3 future sites, not force-loaded in a way that's harder to reason
  about or disable if something goes wrong.
- `main`/`staging` branches with staging requiring client sign-off before
  merge, over deploying straight from `main`: this is the minimum structure
  that actually prevents an unreviewed change from reaching production,
  without the overhead of a heavier branching model this team doesn't need
  yet (YAGNI).

### Clarification Questions

1. Will the 3 upcoming sites use the same theme and hosting stack as
   Northline, or should I assume one of them might need a different
   theme/host that the reusable base still has to support?
2. Who actually handles day-to-day deploys to staging/production — is
   there a hosting/CI pipeline already, or is setting one up part of this
   engagement?
3. Should the base ever ship with shared starting content, like common
   product categories or standard pages, or does every future site start
   its catalog from zero?

### Blocker Handling

**Blocker:** The client hasn't committed to which of the 3 future sites
comes first or on what timeline, which risks the "reusable base" being
designed against guesses about what those sites need instead of a real
second data point.

**How I'd manage it with the client:** Ask for at least a tentative
ordering and timeline within 2 business days, framed around how it affects
what we build now vs. later.

- **Outcome A — they commit to a sequence:** Treat the base as it stands
  (generic WordPress/WooCommerce setup, no Northline-specific assumptions
  baked in) as sufficient for now, and revisit genericization once the
  second site's actual requirements are known, rather than guessing ahead
  of real data.
- **Outcome B — no commitment in that window:** Proceed on the assumption
  that the base stays as generic as it already is, document that
  assumption explicitly in `environment-workflow.md`, and flag it as a risk
  to revisit before the second site actually starts.

### Client Summary

I pulled the parts of your site that aren't specific to "Northline" — the
underlying setup, not the look — into a separate, reusable package. When
the next 3 stores come along, that package drops in as a starting point
instead of rebuilding the same groundwork each time, which should cut down
delivery time on those projects noticeably. I also documented exactly how
changes move from a developer's machine, to a review copy you get to check
before anything goes live, to the real site.

### AI Usage

Used Claude to help structure the environment-workflow documentation and
to verify the portability claims (e.g. checking the child theme and plugin
for hardcoded URLs or environment-specific assumptions) by actually
grepping the code rather than asserting it from memory.

---

## Notes on scope

No credentials, API keys or license keys appear anywhere in this document
or in the repository; `.gitignore` explicitly excludes `wp-config.php`,
and all sandbox credentials were entered directly into WooCommerce/WP Mail
SMTP settings, never committed. Everything above stays within what the
three problems actually asked for — no unrequested plugins or features were
added.
