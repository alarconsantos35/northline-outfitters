# Implementation Log — Northline Outfitters

Internal technical reference: every change made, the exact file and location,
and which requirement of the assessment brief it satisfies. Use this during
the live defense to jump straight to the right file/line.

Repo: https://github.com/alarconsantos35/northline-outfitters

---

## 1. Settings / data changes (no files in repo — WordPress database)

These are configuration changes made through `wp-cli` or the wp-admin UI.
They live in the WordPress database (`wp_options` table), not in a file, so
they are not part of the Git repository — but they are real changes to the
live site and must be reproducible (and are, via `wp option update`).

| Change | Command / location | Why |
|---|---|---|
| Disabled WooCommerce "Coming Soon" mode | `wp option update woocommerce_coming_soon "no"` | The entire storefront was invisible to visitors and crawlers. Problem 2. |
| Set homepage to the Shop page | `wp option update show_on_front "page"` + `page_on_front` = Shop page ID | Homepage was showing the blog archive instead of the store. Problem 2. |
| Connected PayPal Business Sandbox account | WooCommerce → Settings → Payments → PayPal Payments → Connect | Problem 1: free sandbox gateway in test mode. |
| Enabled PayPal + Debit/Credit cards, disabled Pay Later + Venmo | WooCommerce → Settings → Payments → PayPal Payments → Payment Methods | Pay Later's client-token call fails for `localhost` and stalls the whole checkout render. Neither method is needed by this store. Problem 1. |
| Installed + configured Yoast SEO | `wp plugin install wordpress-seo --activate`; set site tagline and Shop page meta description | Problem 2: meta description, Open Graph, XML sitemap. |
| Created physical `robots.txt` | `wp-content/../robots.txt` (web root) pointing to `sitemap_index.xml` | WordPress's virtual robots.txt was returning a 404. Problem 2. |
| Removed Elementor (page-builder) plugin | `wp plugin delete elementor` | Confirmed via `_elementor_edit_mode` that no page actually used it — unjustified plugin. Problem 3 (reuse/minimal base) and the brief's "unjustified plugins lower your score" rule. |
| Removed unused default WP plugins/themes (Akismet, Hello, Twenty Twenty-Three/Four/Five, Ipsum, WordPress Importer) | `wp plugin delete` / `wp theme delete` | Same reasoning: keep the delivered site free of anything not actually in use. |

### A one-time fix that lives nowhere in the repo: the PayPal connection bug

Connecting the sandbox business account through the normal "Connect" button
in wp-admin failed with a generic error. Reading the plugin's own REST
endpoint (`AuthenticationRestEndpoint.php`) showed it hardcodes
`minLength`/`maxLength: 80` on the Client ID field, but the real sandbox
Client ID is 82 characters. That's a bug in the plugin itself, not in
anything we built, so it was never going to get fixed by editing our code.

The workaround: a disposable script, run once via `wp-cli eval-file`, that
registers a temporary `rest_endpoints` filter raising that length limit,
then calls `rest_do_request()` directly to send the same connection request
the "Connect" button sends. Once PayPal responds and WooCommerce stores the
merchant ID and tokens in its own settings, the connection is made and the
script is never needed again.

This intentionally isn't in the child theme or `northline-base`, because
it isn't a permanent part of the site. It's closer to a one-off migration
script than a feature: it exists to get past a bug in a third-party
plugin's connection handshake, once, without patching that plugin's files.
The underlying bug is still present in the plugin itself; it just never
needs to be worked around again unless the account gets disconnected and
reconnected from scratch.

---

## 2. Child theme — `wp-content/themes/hello-elementor-child/`

The **only** place visual/CSS/markup customizations live. Never touches the
parent theme (`hello-elementor`), satisfying the brief's rule: *"Do not
modify WordPress core or the parent theme. All customization goes into a
child theme or a site-specific plugin."*

### `functions.php`

```php
<?php
// The theme's skip link points to #content, but the main landmark it renders
// uses id="main" — the link went nowhere for keyboard/screen-reader users.
add_filter( 'hello_elementor_skip_link_url', function () {
	return '#main';
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'hello-elementor-child-style',
		get_stylesheet_directory_uri() . '/style.css',
		array( 'hello-elementor-theme-style' ),
		wp_get_theme()->get( 'Version' )
	);
} );
```

- **What it does**: retargets the "skip to content" link from a broken
  `#content` anchor to the real `#main` landmark, via the parent theme's own
  filter hook (`hello_elementor_skip_link_url`) — found by reading the
  parent theme's `header.php`. No parent-theme file was edited.
- **Second block**: standard WordPress pattern to actually load this child
  theme's `style.css` on the front end (child themes don't auto-enqueue
  their stylesheet beyond the `<style>` header).
- **Satisfies**: Problem 2 (accessibility — the skip-link previously went
  nowhere for keyboard/screen-reader users; confirmed fixed, Lighthouse
  accessibility 94→100).

### `style.css`

```css
/*
Theme Name: Hello Elementor Child
Template: hello-elementor
Version: 1.0.0
Description: Child theme for Northline Outfitters customizations.
*/

/* WooCommerce's default highlight color (#958e09) fails WCAG AA contrast
   on a white background (3.41:1, needs 4.5:1) for prices and sale badges.
   Selectors mirror WooCommerce's own specificity so these rules actually win. */
.woocommerce ul.products li.product .price,
.woocommerce div.product span.price,
.woocommerce div.product p.price {
	color: #6b6600;
}
.woocommerce span.onsale,
.woocommerce ul.products li.product .onsale {
	background-color: #6b6600;
	color: #fff;
}
.woocommerce div.product p.price del,
.woocommerce div.product span.price del,
.woocommerce ul.products li.product .price del {
	opacity: 1;
	color: #595959;
}
```

- **What it does**: overrides WooCommerce's own price/sale-badge color
  (`#958e09`, 3.41:1 contrast) with `#6b6600` (~6:1 contrast), and makes the
  struck-through original price fully opaque and legible instead of
  low-contrast/faded. The selectors deliberately match WooCommerce's own
  compound selectors (`ul.products li.product .price`, etc.) — an earlier,
  simpler override (`.price { color: #6b6600 }`) was silently overridden by
  WooCommerce's higher-specificity CSS, so the fix had to match or exceed it.
- **Satisfies**: Problem 2 (the specific accessibility complaint: "unusable
  with a screen reader" plus a failing WCAG contrast check).

---

## 3. Site-specific plugin — `wp-content/plugins/northline-base/`

Holds everything reusable that is **not** visual (so it is theme-agnostic
and portable to the 3 future client sites — Problem 3). Split from the
theme specifically so a future client choosing a different theme doesn't
lose this logic.

### `northline-base.php` (loader)

```php
<?php
/**
 * Plugin Name: Northline Base
 * Description: Site-specific business logic and baseline defaults...
 * Version: 1.0.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'NORTHLINE_BASE_DIR', plugin_dir_path( __FILE__ ) );
require_once NORTHLINE_BASE_DIR . 'includes/setup.php';
require_once NORTHLINE_BASE_DIR . 'includes/accessibility.php';
require_once NORTHLINE_BASE_DIR . 'includes/seo.php';
require_once NORTHLINE_BASE_DIR . 'includes/analytics.php';
```
Just the plugin header and file loader — keeps each concern in its own file
instead of one monolithic plugin file.

### `includes/setup.php`

```php
add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'woocommerce' );
} );
```
- **What it does**: declares the baseline WordPress/WooCommerce theme
  support every client store built from this base needs, regardless of
  which theme is active.
- **Satisfies**: Problem 3 (reusable base — this is boilerplate every new
  site would otherwise have to re-declare from scratch).

### `includes/accessibility.php`

```php
add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $attachment ) {
	if ( empty( $attr['alt'] ) ) {
		$attr['alt'] = get_the_title( $attachment );
	}
	return $attr;
}, 10, 2 );
```
- **What it does**: if any image is uploaded without alt text, it falls
  back to the attachment's title instead of shipping with no alt text at
  all.
- **Satisfies**: Problem 2 (accessibility baseline) and Problem 3 (it is a
  safety net that protects every future site built on this base, not just
  this one).

### `includes/seo.php`

```php
add_action( 'wp_head', function () {
	if ( defined( 'WPSEO_VERSION' ) ) { return; } // don't duplicate Yoast's own tag
	if ( is_singular() ) {
		$excerpt = get_the_excerpt();
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$excerpt = get_bloginfo( 'description' );
	} else {
		$excerpt = '';
	}
	if ( $excerpt ) {
		printf( '<meta name="description" content="%s" />' . "\n", esc_attr( wp_strip_all_tags( $excerpt ) ) );
	}
} );
```
- **What it does**: a bare-minimum fallback meta description for any page
  that doesn't have one, guarded so it never fires if Yoast SEO (or any
  plugin defining `WPSEO_VERSION`) is active and already outputting its own
  tag — avoids duplicate `<meta name="description">` tags.
- **Satisfies**: Problem 2 (SEO) and Problem 3 (portable — a future site
  without Yoast installed still gets a usable description).

### `includes/analytics.php`

```php
define( 'NORTHLINE_GA4_MEASUREMENT_ID', 'G-051NCL20N3' );
add_action( 'wp_head', function () {
	if ( is_admin() || current_user_can( 'manage_options' ) ) { return; }
	?>
	<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( NORTHLINE_GA4_MEASUREMENT_ID ); ?>"></script>
	<script>
		window.dataLayer = window.dataLayer || [];
		function gtag(){dataLayer.push(arguments);}
		gtag('js', new Date());
		gtag('config', '<?php echo esc_js( NORTHLINE_GA4_MEASUREMENT_ID ); ?>');
	</script>
	<?php
}, 1 );
```
- **What it does**: injects the GA4 `gtag.js` snippet directly in
  `wp_head`, on every front-end page, excluding the logged-in
  administrator's own visits (so the site owner's clicks don't pollute the
  analytics data). The Measurement ID is public by design (meant to sit in
  page source) — not a secret, so no conflict with the "no credentials" rule.
- **Satisfies**: Problem 2 ("set up analytics with your own free account").

---

## 4. Repository hygiene

### `.gitignore`

```gitignore
# WordPress core and anything not authored by us
/*
!wp-content/
wp-content/*
!wp-content/themes/
wp-content/themes/*
!wp-content/themes/hello-elementor-child/
!wp-content/plugins/
wp-content/plugins/*
!wp-content/plugins/northline-base/
!docs/
!README.md
!.gitignore

# Never commit secrets or local artifacts
wp-config.php
*.log
.htaccess
```
- **What it does**: tracks *only* the two things we authored
  (`hello-elementor-child`, `northline-base`) plus docs — WordPress core,
  the parent theme, and every third-party plugin are excluded, since they
  are installed from official sources, not our code.
- **Satisfies**: the brief's "public Git repository with your child theme
  and any site-specific code" deliverable, and "no credentials... in the
  repository" (wp-config.php is explicitly excluded).

### `docs/environment-workflow.md`

Documents: what is portable vs. environment-specific, the
local → staging → production branching strategy, the go-live checklist, and
how to reuse the base on the 3 future client sites.
- **Satisfies**: Problem 3's second task — *"define the local to staging to
  production workflow the team will follow."*

### `docs/cross-browser-testing.md`

Documents the 24-screenshot test matrix (2 browsers × 3 viewports × 4 pages)
and the Pay-Later-blocks-checkout bug found and fixed during that testing.
- **Satisfies**: the brief's rule — *"Visual work must work in 2 browsers
  and 3 viewports: laptop, tablet and mobile."*

### `docs/evidence/cross-browser/*.png`

24 screenshots: `{chrome,edge}_{mobile,tablet,desktop}_{shop,product,cart,checkout}.png`.
- **Satisfies**: "Evidence: Screenshots, as you would attach them to a
  ticket."

---

## 5. Quick file-to-requirement map

| Requirement in the brief | Satisfied by |
|---|---|
| Child theme, no parent-theme edits | `wp-content/themes/hello-elementor-child/` (functions.php, style.css) |
| Site-specific code / plugin baseline | `wp-content/plugins/northline-base/` |
| Payment gateway, sandbox, test mode | PayPal Payments plugin + WooCommerce settings (DB, not a file) |
| Full purchase flow incl. failure paths | Orders #69 (Processing) and #70 (Pending payment) — live-tested, not code |
| Go-live checklist | `docs/environment-workflow.md` |
| Accessibility fixes | `style.css` (contrast), `functions.php` (skip-link), `accessibility.php` (alt text) |
| SEO | Yoast SEO (plugin) + `seo.php` (fallback) + physical `robots.txt` |
| Analytics | `analytics.php` |
| Reusable base for 3 future sites | `northline-base/` plugin + child theme, both portable as-is |
| Local → staging → production workflow | `docs/environment-workflow.md` |
| 2 browsers × 3 viewports | `docs/cross-browser-testing.md` + 24 screenshots |
| No credentials/keys in repo or doc | `.gitignore` excludes `wp-config.php`; solution document contains no keys |
| No unjustified plugins | Elementor, Akismet, Hello, default themes, WordPress Importer all removed after confirming they were unused |
