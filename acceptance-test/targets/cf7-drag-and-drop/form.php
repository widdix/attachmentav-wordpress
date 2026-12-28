<?php
require '/acceptance-test/setup/page.php';

$form = WPCF7_ContactForm::get_template();
$form->set_title( 'mfile' );
$properties         = $form->get_properties();
$properties['form'] = '[mfile* upload limit:31457280 filetypes:txt|zip max-file:1] [submit "Send"]';
$form->set_properties( $properties );
$form->save();

acceptance_test_create_page( 'mfile', $form->shortcode() );
