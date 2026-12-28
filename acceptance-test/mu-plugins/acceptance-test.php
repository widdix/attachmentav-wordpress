<?php
/**
 * Plugin Name: attachmentAV acceptance test helpers
 *
 * Test-only. Does not touch how files are uploaded or scanned.
 */

// There is no mail server. Report every mail as sent, so forms can succeed.
add_filter( 'pre_wp_mail', '__return_true' );

// Contact Form 7 deletes uploaded files after the submission. This hook runs only
// for submissions that passed validation: record what would be sent by mail.
add_action( 'wpcf7_before_send_mail', function ( $contact_form, &$abort, $submission ) {
	foreach ( $submission->uploaded_files() as $paths ) {
		foreach ( (array) $paths as $path ) {
			file_put_contents( WP_CONTENT_DIR . '/acceptance-test-received.txt', hash_file( 'sha256', $path ) . "\n", FILE_APPEND );
		}
	}
}, 10, 3 );
