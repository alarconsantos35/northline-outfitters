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
