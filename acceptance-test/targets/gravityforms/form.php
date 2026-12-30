<?php
require '/acceptance-test/setup/page.php';

foreach ( array( 'single' => false, 'multiple' => true ) as $variant => $multiple ) {
	$id = GFAPI::add_form( array(
		'title'  => $variant,
		'button' => array( 'type' => 'text', 'text' => 'Submit' ),
		'fields' => array(
			array(
				'id'                => 1,
				'type'              => 'fileupload',
				'label'             => 'File',
				'isRequired'        => true,
				'allowedExtensions' => 'txt,zip',
				'maxFileSize'       => 30,
				'multipleFiles'     => $multiple,
			),
		),
	) );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id );
	}
	acceptance_test_create_page( $variant, "[gravityform id=\"$id\"]" );
}
