<?php
require '/acceptance-test/setup/page.php';

acceptance_test_create_page( 'shortcode', '[wordpress_file_upload uploadrole="all,guests" uploadpath="uploads/iptanus" createpath="true" uploadpatterns="*.txt,*.zip" maxsize="30"]' );
