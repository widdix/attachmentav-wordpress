: "${ACCEPTANCE_TEST_FORMIDABLE_LICENSE_KEY:?is not set}"
wp plugin install formidable --activate
wp eval-file "/acceptance-test/targets/$ACCEPTANCE_TEST_TARGET/download-pro.php" /tmp/formidable-pro.zip
wp plugin install /tmp/formidable-pro.zip --activate
wp eval-file "/acceptance-test/targets/$ACCEPTANCE_TEST_TARGET/form.php"
