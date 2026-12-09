<?php
/**
 * SEO baseline: a bare-minimum meta description so pages are never left
 * without one, regardless of which SEO plugin (if any) a given site runs.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_head', function () {
	// Don't duplicate an SEO plugin's own tag (e.g. Yoast already outputs one).
	if ( defined( 'WPSEO_VERSION' ) ) {
		return;
	}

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
