<?php
/**
 * Publishes a page that contains the form of one test variant. The tests open it
 * at /?pagename=<variant>.
 */
function acceptance_test_create_page( $variant, $content ) {
	$id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $variant,
		'post_title'   => $variant,
		'post_content' => $content,
	), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id );
	}
}
