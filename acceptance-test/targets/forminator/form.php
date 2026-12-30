<?php
require '/acceptance-test/setup/page.php';

// The two field types take different code paths: "multiple" uploads the files by
// ajax before the form is submitted.
foreach ( array( 'single', 'multiple' ) as $variant ) {
	$wrappers = array(
		array(
			'wrapper_id' => 'wrapper-1',
			'fields'     => array(
				array(
					'element_id'    => 'upload-1',
					'type'          => 'upload',
					'cols'          => '12',
					'required'      => 'true',
					'field_label'   => 'File',
					'file-type'     => $variant,
					'upload-method' => 'ajax',
					'upload-limit'  => '30',
					'filesize'      => 'MB',
				),
			),
		),
	);
	$settings = array(
		'formName'             => $variant,
		'submission-behaviour' => 'behaviour-thankyou',
		'thankyou-message'     => 'Form entry saved',
		'enable-ajax'          => 'true',
		'store_submissions'    => 'true',
		'validation'           => 'on_submit',
		'form-type'            => 'default',
	);
	$id = Forminator_API::add_form( $variant, $wrappers, $settings );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id );
	}
	acceptance_test_create_page( $variant, "[forminator_form id=\"$id\"]" );
}
