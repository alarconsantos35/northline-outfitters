# Environment Workflow: Local → Staging → Production

This defines how Northline Outfitters (and the 3 similar client sites built from
the same base) move through environments, and what is/isn't allowed to cross
between them.

## 1. What is portable vs. environment-specific

Everything in this repo (`wp-content/themes/hello-elementor-child` and
`wp-content/plugins/northline-base`) is **portable**: it contains no hardcoded
URLs, credentials, or environment checks. It is installed identically on every
environment and every future client site.

Everything **not** in this repo is environment-specific and is never committed:

| Item | Where it lives | Why it's excluded |
|---|---|---|
| `wp-config.php` (DB credentials, `WP_DEBUG`, salts) | Server only | Differs per environment; contains secrets |
| Payment gateway API keys (PayPal, Mercado Pago, etc.) | WooCommerce settings (DB) | Secret; sandbox keys in dev, live keys in prod only |
| Media uploads (`wp-content/uploads`) | Server only | Large binary content, not code |
| WordPress core, parent themes, third-party plugins | Installed via WP-CLI / `wp-content/plugins` (not versioned) | Reinstalled from the official source per environment, never hand-edited, so there's nothing of ours to track |
| Database content (products, orders, pages) | Server only | Real customer/order data must never flow backward from prod to a lower environment |

## 2. The three environments

### Local (developer machine)
- XAMPP (Apache/MariaDB/PHP), site at `http://localhost/northline/`.
- `WP_DEBUG` on, `woocommerce_coming_soon` can be on or off depending on what's
  being tested.
- Payment gateways: **sandbox/test credentials only**, never live keys.
- Purpose: build and test features, including deliberately broken flows
  (declined payments, invalid data) without any real-world consequence.

### Staging
- A publicly reachable copy of the site (subdomain, e.g. `staging.client.com`)
  used for client review and final QA before go-live.
- Protected from search engines (`noindex` + optionally HTTP basic auth) and,
  ideally, from the public (password-gated) — it's a review copy, not the
  storefront.
- Payment gateways: still **sandbox/test credentials**. Staging proves the
  integration works in a production-like server environment, not that money
  moves correctly — that's validated once in production with a single real
  low-value transaction (see go-live checklist).
- Content: a snapshot of production content (or realistic seed content for a
  new build), refreshed from production periodically — never the reverse.

### Production
- The live, public storefront.
- `WP_DEBUG` off, `woocommerce_coming_soon` off, caching/CDN enabled.
- Payment gateways: **live credentials**, entered directly in the WP admin on
  the server — never typed into chat, a commit, or a doc.
- Real customer and order data lives here and **only** here; it is never
  copied down to staging or local except anonymized/sanitized if a realistic
  test dataset is ever needed.

## 3. What moves between environments, and how

| Direction | What moves | Method |
|---|---|---|
| Local/staging → staging/production | Code: child theme + site plugin | `git push` to the environment's branch, deployed via git pull or CI on the server |
| Production → staging/local | Content snapshot (for realistic testing) | Manual export/import of posts/products only, uploads synced separately; **never** the live `wp-config.php` or payment settings |
| Nowhere | Secrets (API keys, DB passwords) | Set once, directly on each server/environment; not stored in the repo, chat, or the solution document |

## 4. Branching

- `main` — tracks what's live in **production**.
- `staging` — tracks what's deployed to **staging**; merges into `main` only
  after client sign-off.
- Feature branches off `staging` for individual changes, merged back via PR.

## 5. Reusing this base for the next 3 client sites

1. Copy `wp-content/themes/hello-elementor-child` and
   `wp-content/plugins/northline-base` into the new site's own repo.
2. Rename the theme/plugin slugs and text (`Northline` → the new client name)
   — this is the only "search and replace" step; no logic changes.
3. `includes/accessibility.php` and `includes/seo.php` in the base plugin have
   no site-specific assumptions and work unchanged (the SEO fallback already
   detects whether an SEO plugin is active instead of assuming one).
4. Re-run this same local → staging → production path for the new site.

## 6. Go-live checklist (Problem 1 payment gateway)

- [ ] Switch WooCommerce PayPal Payments from sandbox to live credentials,
      entered directly in WP admin on the production server.
- [ ] Re-verify the merchant account's country/business type supports the
      payment methods enabled (card processing eligibility varies by country —
      confirmed as a real constraint during sandbox testing).
- [ ] Turn off `woocommerce_coming_soon`.
- [ ] Place one real, low-value test order and refund it, to confirm the live
      credentials capture correctly end-to-end (sandbox behavior does not
      always match live behavior 1:1 — confirmed firsthand when a sandbox-only
      capture bug was traced during this project).
- [ ] Confirm transactional emails send (local dev has no mail server; this
      must be verified with a real SMTP/transactional-email service in
      staging or production before go-live).
- [ ] Enable page caching / a CDN before go-live (Lighthouse performance was
      78/100 on unoptimized local dev; most of that gap is caching and
      font-hosting, not code).
