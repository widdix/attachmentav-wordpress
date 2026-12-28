<?php
/**
 * Downloads Formidable Forms Pro with the license key, the same way Formidable
 * Forms Lite does it. Never prints the URL: it gives access to the download.
 */
$api  = new FrmFormApi( getenv( 'ACCEPTANCE_TEST_FORMIDABLE_LICENSE_KEY' ) );
$info = $api->get_api_info();
$url  = $info['93790']['url'] ?? ''; // the ID of Pro, see FrmAddonsController::get_pro_from_addons()
if ( ! $url ) {
	WP_CLI::error( 'Got no download URL for Formidable Forms Pro, check the license key.' );
}
$file = download_url( $url );
if ( is_wp_error( $file ) || ! rename( $file, $args[0] ) ) {
	WP_CLI::error( 'Could not download Formidable Forms Pro.' );
}
