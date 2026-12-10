# Northline Outfitters — WordPress/WooCommerce Store

Take-home assessment deliverable. This repo holds only the code we actually
authored. WordPress core, the parent theme (Hello Elementor), WooCommerce and
every third-party plugin are installed from their official sources, so they
aren't versioned here (see `docs/environment-workflow.md`, section 1, for why).

## What's in this repo

- `wp-content/themes/hello-elementor-child/` — the child theme. Every visual
  or front-end customization lives here, so the parent theme never gets
  touched directly.
- `wp-content/plugins/northline-base/` — a site-specific plugin for the
  business logic that isn't visual: WooCommerce theme-support setup, a
  fallback that guarantees image alt text, and an SEO meta-description
  fallback. It's kept separate from the theme because that's what makes it
  portable to the other 3 client sites this base is meant to seed.
- `docs/environment-workflow.md` — the local → staging → production
  workflow, what's portable between environments and what isn't, and the
  go-live checklist.

## Stack

- WordPress + WooCommerce + Hello Elementor theme
- Yoast SEO (free), for meta descriptions, the sitemap and Open Graph tags
- WooCommerce PayPal Payments (official, sandbox mode), for Problem 1

### A note on Elementor

Hello Elementor (the theme) was originally paired with the Elementor
page-builder plugin, on the assumption we'd use it to lay out pages. In
practice, WooCommerce's native templates plus the child theme ended up
covering everything the store needed (shop, product, cart, checkout), with
no page actually built in the page builder. We confirmed this by checking
which content had `_elementor_edit_mode` set, and the only hit was
Elementor's own internal "Default Kit," not a real page. So the plugin came
out. Hello Elementor has no hard dependency on it and runs fine as a normal
theme on its own, which means the "theme + child theme" requirement still
stands.

## Local setup

1. XAMPP (Apache + MariaDB + PHP), WordPress installed at `/northline`.
2. Copy this repo's `wp-content/themes/hello-elementor-child` and
   `wp-content/plugins/northline-base` into the matching folders of a fresh
   WordPress + WooCommerce install.
3. Activate the child theme and the `northline-base` plugin.
4. No secrets are needed to run the site locally. Payment gateway sandbox
   credentials get entered directly in WooCommerce settings and are never
   stored in this repo.
