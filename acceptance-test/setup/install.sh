#!/usr/bin/env bash
# Runs inside the wpcli container: installs WordPress, then the form plugin and
# test forms of the target. attachmentAV is installed later by the tests.
set -euo pipefail

cd /var/www/html

echo 'Waiting for WordPress files and the database...'
until [ -f wp-config.php ]; do sleep 1; done
# See multisite-setup.sh for why this does not use "wp db check".
until mariadb --host="$WORDPRESS_DB_HOST" --user="$WORDPRESS_DB_USER" \
  --password="$WORDPRESS_DB_PASSWORD" --skip-ssl \
  -e 'SELECT 1' >/dev/null 2>&1; do sleep 1; done

install_args=(
  --url="$ACCEPTANCE_TEST_URL"
  --title='attachmentAV acceptance test'
  --admin_user=admin
  --admin_password=admin
  --admin_email=admin@example.com
  --skip-email
)
if [[ "$ACCEPTANCE_TEST_TARGET" == *-multisite ]]; then
  wp core multisite-install "${install_args[@]}"
else
  wp core install "${install_args[@]}"
fi

mkdir -p wp-content/mu-plugins
cp /acceptance-test/mu-plugins/*.php wp-content/mu-plugins/

# shellcheck disable=SC1090
. "/acceptance-test/targets/$ACCEPTANCE_TEST_TARGET/setup.sh"

echo 'Installed versions:'
wp core version
wp plugin list --fields=name,version,status
