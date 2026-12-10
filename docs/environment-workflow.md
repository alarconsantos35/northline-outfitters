# Environment Workflow: Local → Staging → Production

How Northline Outfitters, and the 3 similar client sites built from the same
base, move through environments, and what's allowed to cross between them.

## 1. What's portable vs. environment-specific

Everything in this repo (`wp-content/themes/hello-elementor-child` and
`wp-content/plugins/northline-base`) is portable. It has no hardcoded URLs,
credentials or environment checks baked in, so it installs the same way on
every environment and on every future client site.

Everything that isn't in this repo is environment-specific and never gets
committed:

| Item | Where it lives | Why it's excluded |
|---|---|---|
| `wp-config.php` (DB credentials, `WP_DEBUG`, salts) | Server only | Different per environment, and contains secrets |
| Payment gateway API keys (PayPal, Mercado Pago, etc.) | WooCommerce settings (DB) | Secret; sandbox keys in dev, live keys only in production |
| Media uploads (`wp-content/uploads`) | Server only | Large binary content, not code |
| WordPress core, parent themes, third-party plugins | Installed via WP-CLI, not versioned | Reinstalled from the official source on each environment, never hand-edited, so there's nothing of ours to track |
| Database content (products, orders, pages) | Server only | Real customer and order data should never flow backward from production into a lower environment |

## 2. The three environments

### Local (developer machine)
XAMPP (Apache/MariaDB/PHP), the site sitting at `http://localhost/northline/`.
`WP_DEBUG` is on, and `woocommerce_coming_soon` gets toggled depending on
what's being tested at the moment. Only sandbox/test payment credentials
ever touch this environment. This is where features get built and tested,
including flows that are supposed to fail (declined payments, bad data)
without any real-world consequence.

### Staging
A publicly reachable copy of the site, something like
`staging.client.com`, used for client review and final QA before launch. It
stays out of search engines (`noindex`, and ideally HTTP basic auth or a
password) since it's a review copy, not the real storefront. Payment
gateways still run on sandbox credentials here; staging proves the
integration behaves correctly on a production-like server, not that money
actually moves, that part only gets validated once, in production, with a
single real low-value transaction (see the go-live checklist below).
Content is a periodic snapshot from production, or realistic seed content
for a brand-new build. It only flows one direction: production into
staging, never back.

### Production
The live, public storefront. `WP_DEBUG` is off, `woocommerce_coming_soon`
is off, and caching/a CDN are enabled. Payment gateways run on live
credentials, entered directly in the WP admin on the server itself, never
typed into a chat, a commit, or a document. Real customer and order data
lives here and only here; it never gets copied down to staging or local
unless it's anonymized first, and only if a realistic test dataset is
actually needed.

## 3. What moves between environments, and how

| Direction | What moves | Method |
|---|---|---|
| Local/staging → staging/production | Code: the child theme and the site plugin | `git push` to the environment's branch, deployed via git pull or CI on the server |
| Production → staging/local | A content snapshot, for realistic testing | Manual export/import of posts and products only; uploads sync separately; never the live `wp-config.php` or payment settings |
| Nowhere | Secrets (API keys, DB passwords) | Set once, directly on each server; not stored in the repo, in chat, or in the solution document |

## 4. Branching

`main` tracks what's live in production. `staging` tracks what's deployed
to staging, and only merges into `main` after the client signs off.
Individual changes branch off `staging` and come back through a PR.

## 5. Reusing this base for the next 3 client sites

1. Copy `wp-content/themes/hello-elementor-child` and
   `wp-content/plugins/northline-base` into the new site's own repo.
2. Rename the theme/plugin slugs and text (`Northline` becomes the new
   client's name). That's the only search-and-replace step; nothing about
   the logic changes.
3. `includes/accessibility.php` and `includes/seo.php` in the base plugin
   carry no site-specific assumptions, so they work unchanged (the SEO
   fallback already checks whether an SEO plugin is active instead of
   assuming one is).
4. Run the same local → staging → production path for the new site.

## 6. Go-live checklist (Problem 1 payment gateway)

- [ ] Switch WooCommerce PayPal Payments from sandbox to live credentials,
      entered directly in WP admin on the production server.
- [ ] Re-check that the merchant account's country and business type
      actually support the payment methods being enabled. Card-processing
      eligibility varies by country, and this turned out to be a real
      constraint during sandbox testing, not a hypothetical one.
- [ ] Turn off `woocommerce_coming_soon`.
- [ ] Place one real, low-value test order and refund it, to confirm the
      live credentials capture correctly end to end. Sandbox behavior
      doesn't always match live behavior exactly, something we ran into
      firsthand tracing a sandbox-only capture bug during this project.
- [ ] Swap the Mailtrap sandbox SMTP (used locally so order emails could be
      verified without risking a real send) for a real transactional-email
      service in WP Mail SMTP before launch. Mailtrap catches mail for
      testing; it never actually reaches a customer's inbox.
- [ ] Turn on page caching and a CDN before go-live. Lighthouse Performance
      sat at 78/100 on unoptimized local dev, and most of that gap is
      caching and font-hosting, not the code itself.
