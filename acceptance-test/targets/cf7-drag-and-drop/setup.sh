wp plugin install contact-form-7 drag-and-drop-multiple-file-upload-contact-form-7 --activate
# By default, a client can upload only 10 files within 15 minutes.
wp option update dndmfu_settings '{"drag_n_drop_disable_cap":"yes"}' --format=json
wp eval-file "/acceptance-test/targets/$ACCEPTANCE_TEST_TARGET/form.php"
