# Implementation Log — Northline Outfitters

Internal reference: file/location of every change and which problem it
satisfies. For quick lookup during the live defense.

Repo: https://github.com/alarconsantos35/northline-outfitters

---

## 1. Settings changes (WordPress database, not files in the repo)

| Change | Where | Why |
|---|---|---|
| Disabled "Coming Soon" mode | `woocommerce_coming_soon` option | Storefront was invisible to visitors/crawlers. Problem 2. |
| Homepage set to Shop page | `show_on_front` / `page_on_front` | Was showing the blog archive. Problem 2. |
| PayPal Business Sandbox connected | WooCommerce → Payments → PayPal Payments | Problem 1: sandbox gateway, test mode. |
| Pay Later + Venmo disabled | Same screen, Payment Methods | Pay Later's client-token call fails on `localhost` and stalled the whole Checkout render; neither method applies to this store. |
| Yoast SEO installed + configured | `wp plugin install wordpress-seo` | Problem 2: meta description, Open Graph, sitemap. |
| Physical `robots.txt` added | web root | WordPress's virtual one 404'd. |
| Elementor removed | `wp plugin delete elementor` | Confirmed unused (`_elementor_edit_mode`); unjustified-plugin rule. |
| Unused default plugins/themes removed | Akismet, Hello, Twenty Twenty-*, WordPress Importer | Same reasoning. |
| `admin_email` corrected | off the developer's personal address | WooCommerce order notifications were going to the wrong inbox. |
| WP Mail SMTP + Mailtrap sandbox | `wp plugin install wp-mail-smtp` | Needed to actually verify the order-confirmation email, not just assume it. |

**One-time PayPal connection bug (not in the repo, not a permanent fix):**
the "Connect" button failed because the plugin's own REST endpoint caps
the Client ID field at 80 chars, but the real sandbox ID is 82. Worked
around once with a disposable `wp-cli eval-file` script that raised the
limit via a temporary `rest_endpoints` filter and resent the same
connection request. Not touched again after the connection succeeded —
it's a workaround for a third-party bug, not a feature.

---

## 2. Child theme — `hello-elementor-child/`

Only place any visual/CSS/markup change lives. Parent theme untouched.

**`functions.php`** — two things:
- Skip-link filter (`hello_elementor_skip_link_url`): branches on
  `is_cart()/is_checkout()` to target `#content` there and `#main`
  everywhere else, since those two pages render through a different
  template landmark. Fixes "skip to content" going nowhere for
  keyboard/screen-reader users (Problem 2). Lighthouse accessibility
  94 → 100 after this + the contrast fix.
- Standard `wp_enqueue_style` call so the child theme's own `style.css`
  actually loads.

**`style.css`** — overrides WooCommerce's price/sale-badge color
(`#958e09`, 3.41:1 contrast) with `#6b6600` (~6:1), matching WooCommerce's
own selector specificity so the rule isn't silently overridden. Problem
2's other accessibility fix.

---

## 3. Site plugin — `northline-base/`

Non-visual, reusable logic — kept separate from the theme so it survives
a theme change on a future site (Problem 3).

| File | What it does |
|---|---|
| `northline-base.php` | Plugin header + loader for the files below. |
| `includes/setup.php` | Baseline `add_theme_support` calls every site needs. |
| `includes/accessibility.php` | Falls back missing image alt-text to the attachment title. |
| `includes/seo.php` | Fallback meta description, only when Yoast isn't active. |
| `includes/analytics.php` | GA4 `gtag.js` in `wp_head`, excludes logged-in admins. Measurement ID is public by design — no conflict with the "no credentials" rule. |

---

## 4. Repository hygiene

`.gitignore` tracks only `hello-elementor-child/`, `northline-base/`, and
`docs/` — WordPress core, the parent theme, and every third-party plugin
are excluded (installed from official sources, not ours). `wp-config.php`
is explicitly excluded, which is what keeps credentials out of the repo.

**Two things found only after the initial pass, both fixed:**
- *Cart/Checkout skip-link* — Lighthouse flagged Cart at 98/100
  accessibility after the first skip-link fix was already in. Cause: Cart
  and Checkout use a block template with `id="content"` as the landmark,
  not `id="main"`. Fixed per above; confirmed 98 → 100 on re-run.
- *Order emails* — orders #63 and #69 logged "Could not instantiate mail
  function" (PHP's native `mail()`, unconfigured), meaning WP Mail SMTP
  wasn't intercepting at those moments despite being installed. Re-checked
  with WP Mail SMTP's own test-email tool in the same real-request
  context: delivered to Mailtrap within seconds
  (`docs/evidence/email/mailtrap-smtp-test-delivered.jpg`). The two
  historical failures aren't reproducible now, most likely predating the
  SMTP settings being fully saved — flagged on the go-live checklist to
  re-verify on a real order.

---

## 5. Quick file-to-requirement map

| Requirement | Satisfied by |
|---|---|
| Child theme, no parent-theme edits | `hello-elementor-child/` |
| Site-specific plugin baseline | `northline-base/` |
| Payment gateway, sandbox, test mode | PayPal Payments plugin + WooCommerce settings |
| Full purchase flow incl. failure paths | Orders #69/#70/#63 — `docs/evidence/orders/` |
| Go-live checklist | `docs/environment-workflow.md` |
| Accessibility fixes | `style.css` (contrast), `functions.php` (skip-link), `accessibility.php` (alt text) |
| Accessibility/SEO audit + findings | `docs/accessibility-seo-audit.md` + `docs/evidence/lighthouse/` |
| SEO | Yoast SEO + `seo.php` fallback + `robots.txt` |
| Analytics | `analytics.php` |
| Reusable base for 3 future sites | `northline-base/` + child theme |
| Local → staging → production workflow | `docs/environment-workflow.md` |
| 2 browsers × 3 viewports | `docs/cross-browser-testing.md` + 24 screenshots |
| No credentials/keys in repo or doc | `.gitignore` excludes `wp-config.php` |
| No unjustified plugins | Elementor, Akismet, default themes, Importer removed |
