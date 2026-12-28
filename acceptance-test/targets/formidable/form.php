<?php
require '/acceptance-test/setup/page.php';

// Creates the database tables, normally done on the first visit of wp-admin.
FrmAppController::install();

$form_id = FrmForm::create( FrmFormsHelper::setup_new_vars( array(
	'name'     => 'file',
	'form_key' => 'file',
	'status'   => 'published',
) ) );

$field                  = FrmFieldsHelper::setup_new_vars( 'file', $form_id );
$field['name']          = 'File';
$field['required']      = 1;
$field['field_options'] = array_merge( $field['field_options'], array(
	'restrict' => 1,
	'ftypes'   => array( 'txt' => 'text/plain', 'zip' => 'application/zip' ),
	'size'     => 30,
) );
if ( ! $form_id || ! FrmField::create( $field ) ) {
	WP_CLI::error( 'Could not create the form.' );
}

acceptance_test_create_page( 'file', "[formidable id=\"$form_id\"]" );
