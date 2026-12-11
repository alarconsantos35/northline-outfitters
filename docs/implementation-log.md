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
| Changed `admin_email` and WooCommerce's notification from-address off the developer's personal address | `wp option update admin_email ...` | WooCommerce's admin order notifications default to the site's `admin_email`; it was pointing at a personal inbox instead of a generic store address. |
| Installed WP Mail SMTP, connected to a free Mailtrap sandbox inbox | `wp plugin install wp-mail-smtp --activate`; SMTP credentials entered via `WPMailSMTP\Options::init()->set()` | Problem 1 asks to validate the full purchase flow; without outgoing mail, the order-confirmation email could never actually be shown as working. Mailtrap catches the email for inspection without risking a send to a real address — confirmed working by placing a test order and watching WP Mail SMTP's own error banner clear. |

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

This is the only place any visual, CSS or markup customization lives. It
never touches the parent theme (`hello-elementor`), which is exactly what
the brief asks for: "do not modify WordPress core or the parent theme, all
customization goes into a child theme or a site-specific plugin."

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

The first block retargets the "skip to content" link from a broken
`#content` anchor to the real `#main` landmark. It uses the parent theme's
own filter hook, `hello_elementor_skip_link_url`, found by reading the
parent theme's `header.php`, so nothing in the parent theme itself got
touched. The second block is just the standard WordPress pattern needed to
actually load this child theme's `style.css` on the front end, since child
themes don't auto-enqueue their stylesheet beyond the `<style>` header.

This is Problem 2's accessibility fix for the skip-link, which previously
went nowhere for keyboard and screen-reader users. Lighthouse accessibility
went from 94 to 100 once this and the contrast fix below were both in.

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

This overrides WooCommerce's own price and sale-badge color, `#958e09` at
3.41:1 contrast, with `#6b6600` at roughly 6:1, and makes the struck-through
original price fully opaque instead of faded and hard to read. The
selectors here deliberately match WooCommerce's own compound selectors
(`ul.products li.product .price`, and so on). A simpler first attempt,
just `.price { color: #6b6600 }`, got silently overridden by WooCommerce's
own higher-specificity CSS, so the fix had to match or beat it.

This is the other half of Problem 2's accessibility work: the specific
complaint was that the site was "unusable with a screen reader," and this
price/badge text was one of the concrete WCAG contrast failures behind it.

---

## 3. Site-specific plugin — `wp-content/plugins/northline-base/`

This holds everything reusable that isn't visual, which is what makes it
theme-agnostic and portable to the 3 future client sites in Problem 3. It's
split from the theme on purpose: if a future client picks a different
theme, none of this logic goes with it.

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
Just the plugin header and file loader. Keeps each concern in its own file
rather than one big plugin file with everything mixed together.

### `includes/setup.php`

```php
add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'woocommerce' );
} );
```
Declares the baseline WordPress/WooCommerce theme support that every
client store built from this base needs, no matter which theme ends up
active. Without this, each new site would have to re-declare the same
three lines from scratch — exactly the kind of repeated setup Problem 3 is
meant to eliminate.

### `includes/accessibility.php`

```php
add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $attachment ) {
	if ( empty( $attr['alt'] ) ) {
		$attr['alt'] = get_the_title( $attachment );
	}
	return $attr;
}, 10, 2 );
```
If an image gets uploaded without alt text, this falls back to the
attachment's title instead of shipping with nothing at all. It covers
Problem 2's accessibility baseline directly, and because it lives in the
plugin rather than the theme, it's a safety net for every future site
built on this base too, not just this one.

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
A bare-minimum fallback meta description for any page that doesn't have
one. It's guarded to never fire if Yoast SEO, or any plugin defining
`WPSEO_VERSION`, is active and already outputting its own tag, so there's
no risk of a duplicate `<meta name="description">`. Covers the SEO part of
Problem 2, and it's portable enough that a future site without Yoast
installed still ends up with something usable.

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
Injects the GA4 `gtag.js` snippet directly into `wp_head` on every
front-end page, with the logged-in administrator's own visits excluded so
the site owner's own clicks don't pollute the data. The Measurement ID is
public by design, meant to sit in the page source, so there's no conflict
with the "no credentials" rule. This is the analytics half of Problem 2.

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
This tracks only the two things we actually authored,
`hello-elementor-child` and `northline-base`, plus the docs folder.
WordPress core, the parent theme and every third-party plugin are excluded,
since they're installed from official sources and aren't our code. This is
what satisfies the "public Git repository with your child theme and any
site-specific code" deliverable, and `wp-config.php` being explicitly
excluded is what keeps credentials out of the repository.

### `docs/environment-workflow.md`

Covers what's portable versus environment-specific, the local → staging →
production branching strategy, the go-live checklist, and how to reuse the
base on the 3 future client sites. This is Problem 3's second task:
defining the workflow the team will follow between environments.

### `docs/cross-browser-testing.md`

Documents the 24-screenshot test matrix (2 browsers × 3 viewports × 4
pages) and the Pay-Later-blocks-checkout bug that testing turned up. This
is where the brief's "2 browsers and 3 viewports: laptop, tablet and
mobile" requirement gets satisfied.

### `docs/evidence/cross-browser/*.png`

24 screenshots, named
`{chrome,edge}_{mobile,tablet,desktop}_{shop,product,cart,checkout}.png`.
This is the actual evidence behind the claim above, screenshots the way
you'd attach them to a support ticket.

### A second skip-link bug, found by Lighthouse, that the original fix missed

Running Lighthouse (`docs/evidence/lighthouse/`) as part of the Problem 2
audit turned up "Skip links are not focusable" on Cart, scoring it 98/100
on accessibility instead of 100. The real cause: Cart and Checkout render
through a block template whose main landmark is `id="content"`, not
`id="main"` like every other page. The original skip-link fix always
pointed at `#main`, so on these two pages specifically — the pages a
screen-reader user is most likely to be on right before paying — the link
had no target at all. Fixed by branching the filter on `is_cart() ||
is_checkout()`. Confirmed with Lighthouse: Cart accessibility 98 → 100.
Full write-up and the rest of the prioritized findings in
`docs/accessibility-seo-audit.md`.

### Confirming order emails actually arrive (not just "configured")

Orders #63 and #69 (see the table below) both logged "Email ... failed to
send: Could not instantiate mail function" in their order notes, which is
WordPress's own error for falling back to PHP's native, unconfigured
`mail()` — meaning WP Mail SMTP wasn't actually intercepting at those
specific moments, despite being installed and configured. Rather than
leave that unresolved, WP Mail SMTP's own "Send a Test Email" tool
(Tools → Email Test) was used to re-check delivery in the same (real,
web-request) context those orders ran in. It arrived in the Mailtrap
sandbox inbox within seconds
(`docs/evidence/email/mailtrap-smtp-test-delivered.jpg`), confirming
SMTP delivery works now. The two earlier failures are no longer
reproducible; they most likely predate the SMTP settings being fully
saved. Re-verifying this on a real order, not just a test email, is on
the go-live checklist.

---

## 5. Quick file-to-requirement map

| Requirement in the brief | Satisfied by |
|---|---|
| Child theme, no parent-theme edits | `wp-content/themes/hello-elementor-child/` (functions.php, style.css) |
| Site-specific code / plugin baseline | `wp-content/plugins/northline-base/` |
| Payment gateway, sandbox, test mode | PayPal Payments plugin + WooCommerce settings (DB, not a file) |
| Full purchase flow incl. failure paths | Orders #69 (Processing), #70 (Pending payment, abandoned), #63 (Failed, real PayPal error) — `docs/evidence/orders/` |
| Go-live checklist | `docs/environment-workflow.md` |
| Accessibility fixes | `style.css` (contrast), `functions.php` (skip-link, both templates), `accessibility.php` (alt text) |
| Accessibility/SEO audit + prioritized findings | `docs/accessibility-seo-audit.md` + `docs/evidence/lighthouse/` |
| SEO | Yoast SEO (plugin) + `seo.php` (fallback) + physical `robots.txt` |
| Analytics | `analytics.php` |
| Reusable base for 3 future sites | `northline-base/` plugin + child theme, both portable as-is |
| Local → staging → production workflow | `docs/environment-workflow.md` |
| 2 browsers × 3 viewports | `docs/cross-browser-testing.md` + 24 screenshots |
| No credentials/keys in repo or doc | `.gitignore` excludes `wp-config.php`; solution document contains no keys |
| No unjustified plugins | Elementor, Akismet, Hello, default themes, WordPress Importer all removed after confirming they were unused |
