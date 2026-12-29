<?php

/**
 * Public API for other plugins and themes.
 *
 * The name, parameters, and return format of the functions in this file are
 * used by third parties. Keep them backward compatible.
 *
 * @link       https://attachmentav.com
 * @since      1.13.0
 *
 * @package    Attachmentav
 * @subpackage Attachmentav/includes
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Scan a local file for malware.
 *
 * The file is sent to the attachmentAV API. The call blocks until the result is
 * available (up to 60 seconds). The function only reports the result: it never
 * deletes or blocks the file and ignores the plugin's "block unscannable" setting.
 *
 * Call this function on or after the plugins_loaded action.
 *
 * @since    1.13.0
 * @param    string $file_path    Absolute path to a local file.
 * @return   array|WP_Error       On success, an array with the keys:
 *                                - status  (string)      'clean', 'infected', or 'no' (not scannable, e.g., encrypted).
 *                                - finding (string|null) Name of the finding, if any.
 *                                If the file was not scanned, a WP_Error with one of the codes:
 *                                - attachmentav_file_not_readable
 *                                - attachmentav_file_too_big     File exceeds 25 MB.
 *                                - attachmentav_request_failed   The API could not be reached.
 *                                - attachmentav_unauthorized     License key is missing or invalid.
 *                                - attachmentav_quota_exceeded   Maximum number of scans reached.
 *                                - attachmentav_api_error        Unexpected response from the API.
 */
function attachmentav_scan_file( $file_path ) {
	if ( ! is_string( $file_path ) || ! is_file( $file_path ) || ! is_readable( $file_path ) ) {
		return new WP_Error( 'attachmentav_file_not_readable', 'File does not exist or is not readable.' );
	}
	if ( filesize( $file_path ) > 25000000 ) { // Maximum file size for realtime scanning is 25 MB
		return new WP_Error( 'attachmentav_file_too_big', 'File exceeds the maximum of 25 MB.' );
	}
	$content = file_get_contents( $file_path );
	if ( $content === false ) {
		return new WP_Error( 'attachmentav_file_not_readable', 'File does not exist or is not readable.' );
	}

	$response = wp_remote_post( 'https://eu.developer.attachmentav.com/v1/scan/sync/binary', array(
		'timeout' => 60,
		'body'    => $content,
		'headers' => array(
			'x-api-key'            => get_option( 'attachmentav_api_key' ),
			'x-wordpress-site-url' => get_site_url(),
			'x-app'                => 'attachmentav-wordpress',
			'Content-Type'         => 'application/octet-stream',
		),
	) );
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'attachmentav_request_failed', implode( ',', $response->get_error_messages() ) );
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code === 401 ) {
		return new WP_Error( 'attachmentav_unauthorized', 'License key is missing or invalid.' );
	}
	if ( $code === 429 ) {
		return new WP_Error( 'attachmentav_quota_exceeded', 'Maximum number of malware scans reached.' );
	}
	if ( $code !== 200 ) {
		return new WP_Error( 'attachmentav_api_error', sprintf( 'Unexpected HTTP status code %d.', $code ) );
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $body ) || ! isset( $body['status'] ) || ! in_array( $body['status'], array( 'clean', 'infected', 'no' ), true ) ) {
		return new WP_Error( 'attachmentav_api_error', 'Unexpected response body.' );
	}
	return array(
		'status'  => $body['status'],
		'finding' => isset( $body['finding'] ) ? $body['finding'] : null,
	);
}
