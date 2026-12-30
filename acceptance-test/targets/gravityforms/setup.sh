: "${ACCEPTANCE_TEST_GRAVITYFORMS_LICENSE_KEY:?is not set}"
wp plugin install gravityformscli --activate
# Uses the GF_LICENSE_KEY constant, see compose.yaml. The output is hidden because it
# contains the download URL with a hash of the license key, which works like the key.
if ! wp gf install --activate >/dev/null 2>&1; then
  echo 'Could not install Gravity Forms, check the license key' >&2
  exit 1
fi
wp eval-file "/acceptance-test/targets/$ACCEPTANCE_TEST_TARGET/form.php"
