wp plugin install /acceptance-test/tmp/wpforms.zip --activate
wp eval-file "/acceptance-test/targets/$ACCEPTANCE_TEST_TARGET/form.php"
