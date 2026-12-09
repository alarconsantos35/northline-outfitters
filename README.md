# Northline Outfitters — WordPress/WooCommerce Store

Take-home assessment deliverable. This repo contains **only the code we
authored** — WordPress core, the parent theme (Hello Elementor), WooCommerce
and third-party plugins are installed from their official sources and are
intentionally not versioned here (see `docs/environment-workflow.md`, §1).

## What's in this repo

- `wp-content/themes/hello-elementor-child/` — child theme. All visual/
  frontend customization lives here so the parent theme is never touched.
- `wp-content/plugins/northline-base/` — site-specific plugin holding business
  logic (WooCommerce theme-support setup, an accessibility fallback that
  guarantees image alt text, an SEO meta-description fallback). Kept separate
  from the theme so it's portable to the 3 other client sites this base is
  meant to seed.
- `docs/environment-workflow.md` — local → staging → production workflow,
  what is/isn't portable between environments, and the go-live checklist.

## Stack

- WordPress + WooCommerce + Elementor (free) + Hello Elementor theme
- Yoast SEO (free) for meta descriptions / sitemap / Open Graph
- WooCommerce PayPal Payments (official, sandbox mode) for Problem 1

## Local setup

1. XAMPP (Apache + MariaDB + PHP), WordPress installed at `/northline`.
2. Copy this repo's `wp-content/themes/hello-elementor-child` and
   `wp-content/plugins/northline-base` into the corresponding folders of a
   fresh WordPress + WooCommerce install.
3. Activate the child theme and the `northline-base` plugin.
4. No secrets are required to run the site locally; payment gateway
   sandbox credentials are entered directly in WooCommerce settings and are
   never stored in this repo.
