<?php
require '/acceptance-test/setup/page.php';

foreach ( array( 'classic', 'modern' ) as $style ) {
	$id = wp_insert_post( array(
		'post_type'   => 'wpforms',
		'post_status' => 'publish',
		'post_title'  => $style,
	), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id );
	}
	$form = array(
		'id'       => $id,
		'field_id' => 2,
		'fields'   => array(
			1 => array(
				'id'              => '1',
				'type'            => 'file-upload',
				'label'           => 'File',
				'style'           => $style,
				'extensions'      => 'txt,zip',
				'max_size'        => '30',
				'max_file_number' => '1',
				'required'        => '1',
			),
		),
		'settings' => array(
			'form_title'    => $style,
			'submit_text'   => 'Submit',
			'ajax_submit'   => '1',
			'confirmations' => array(
				1 => array( 'type' => 'message', 'message' => 'Form entry saved' ),
			),
		),
	);
	wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( wp_json_encode( $form ) ) ) );
	acceptance_test_create_page( $style, "[wpforms id=\"$id\"]" );
}
