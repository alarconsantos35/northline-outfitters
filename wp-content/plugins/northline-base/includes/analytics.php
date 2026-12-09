<?php
/**
 * Google Analytics (GA4) tag. The Measurement ID identifies a public GA4
 * property, not a secret — it is meant to be embedded in the page source.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NORTHLINE_GA4_MEASUREMENT_ID', 'G-051NCL20N3' );

add_action( 'wp_head', function () {
	if ( is_admin() || current_user_can( 'manage_options' ) ) {
		return;
	}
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
