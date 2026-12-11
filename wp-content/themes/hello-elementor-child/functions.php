<?php
// The theme's skip link points to #content, but the classic-template main
// landmark uses id="main" — the link went nowhere for keyboard/screen-reader
// users. Cart and Checkout render through a block template whose own main
// landmark keeps id="content" instead, so the target has to follow suit
// there or the same bug comes back on exactly those two pages.
add_filter( 'hello_elementor_skip_link_url', function () {
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) {
		return '#content';
	}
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
