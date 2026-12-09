<?php
/**
 * Plugin Name: Northline Base
 * Description: Site-specific business logic and baseline defaults (accessibility, SEO fallbacks, theme setup) for Northline Outfitters. Intended as the reusable starting point for similar client stores.
 * Version: 1.0.0
 * Author: Northline Outfitters
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NORTHLINE_BASE_DIR', plugin_dir_path( __FILE__ ) );

require_once NORTHLINE_BASE_DIR . 'includes/setup.php';
require_once NORTHLINE_BASE_DIR . 'includes/accessibility.php';
require_once NORTHLINE_BASE_DIR . 'includes/seo.php';
require_once NORTHLINE_BASE_DIR . 'includes/analytics.php';
