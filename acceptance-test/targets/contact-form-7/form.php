<?php
require '/acceptance-test/setup/page.php';

$form = WPCF7_ContactForm::get_template();
$form->set_title( 'file' );
$properties         = $form->get_properties();
$properties['form'] = '[file* upload limit:30mb filetypes:txt|zip] [submit "Send"]';
// Attached so that accepted files end up in the mail, as in a real form.
$properties['mail']['attachments'] = '[upload]';
$form->set_properties( $properties );
$form->save();

acceptance_test_create_page( 'file', $form->shortcode() );
