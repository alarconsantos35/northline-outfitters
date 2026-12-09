<?php
/**
 * Accessibility baseline: guarantees every product image has an accessible
 * name even if an editor forgets to set one when uploading media.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $attachment ) {
	if ( empty( $attr['alt'] ) ) {
		$attr['alt'] = get_the_title( $attachment );
	}
	return $attr;
}, 10, 2 );
