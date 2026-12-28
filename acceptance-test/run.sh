#!/usr/bin/env bash
# Runs the acceptance tests of one target (or all) in a fresh WordPress.
#
#   ./run.sh <target>|all [playwright arguments]
#
# Different targets can run at the same time if each has its own ACCEPTANCE_TEST_PORT.
# KEEP=1 leaves the environment running afterwards, for debugging.
set -euo pipefail

cd "$(dirname "$0")"

targets=(targets/*/)
targets=("${targets[@]%/}")
targets=("${targets[@]#targets/}")

usage() {
  echo "Usage: $0 <target>|all [playwright arguments]" >&2
  echo "Targets: ${targets[*]}" >&2
  exit 2
}

[ $# -ge 1 ] || usage
target=$1
shift

if [ "$target" = all ]; then
  failed=()
  for t in "${targets[@]}"; do
    "./run.sh" "$t" "$@" || failed+=("$t")
  done
  if [ ${#failed[@]} -gt 0 ]; then
    echo "Failed targets: ${failed[*]}" >&2
    exit 1
  fi
  exit 0
fi
[ -f "targets/$target/setup.sh" ] || usage

if [ -f .env ]; then
  set -a
  # shellcheck disable=SC1091
  . ./.env
  set +a
fi

export ACCEPTANCE_TEST_PORT=${ACCEPTANCE_TEST_PORT:-8089}
if [[ "$target" == *-multisite ]]; then
  # WordPress networks do not support a custom port in the site URL. The test
  # browser maps port 80 to ACCEPTANCE_TEST_PORT, see playwright.config.ts.
  export ACCEPTANCE_TEST_URL=http://localhost
else
  export ACCEPTANCE_TEST_URL=http://localhost:$ACCEPTANCE_TEST_PORT
fi
export ACCEPTANCE_TEST_TARGET=$target
export COMPOSE_PROJECT_NAME=attachmentav-acceptance-test-$target

# The vendors derive these values from the license keys and use them like keys,
# e.g., in download URLs. GitHub only masks the secrets themselves.
mask() {
  if [ -n "${GITHUB_ACTIONS:-}" ] && [ -n "$1" ]; then echo "::add-mask::$1"; fi
}
if [ -n "${ACCEPTANCE_TEST_GRAVITYFORMS_LICENSE_KEY:-}" ]; then
  mask "$(printf %s "$ACCEPTANCE_TEST_GRAVITYFORMS_LICENSE_KEY" | openssl md5 -r | cut -d' ' -f1)"
fi
if [ -n "${ACCEPTANCE_TEST_FORMIDABLE_LICENSE_KEY:-}" ]; then
  mask "$(printf %s "$ACCEPTANCE_TEST_FORMIDABLE_LICENSE_KEY" | openssl base64 -A)"
fi

tmp=.tmp/$target
results=test-results/$target
rm -rf "$tmp" "$results"
mkdir -p "$tmp" "$results"
# Same layout as the zip on wordpress.org: all files are in a folder named
# attachmentav. Without the folder, wp-cli installs the plugin under a random name.
cp -R ../plugin "$tmp/attachmentav"
(cd "$tmp" && zip -qr attachmentav.zip attachmentav)
rm -r "$tmp/attachmentav"
if [ "$target" = wpforms ]; then
  : "${WPFORMS_ZIP:?Set WPFORMS_ZIP to the path of the WPForms Pro zip}"
  cp "$WPFORMS_ZIP" "$tmp/wpforms.zip"
fi

cleanup() {
  status=$?
  if [ $status -ne 0 ]; then
    docker compose logs --no-color wordpress > "$results/wordpress.log" 2>&1 || true
  fi
  if [ -n "${KEEP:-}" ]; then
    echo "Environment kept: $ACCEPTANCE_TEST_URL (admin / admin), project $COMPOSE_PROJECT_NAME"
  else
    docker compose down --volumes --timeout 5
  fi
  exit $status
}
trap cleanup EXIT

[ -d node_modules ] || npm ci
docker compose down --volumes --timeout 5
docker compose up --detach --quiet-pull
docker compose exec -T wpcli bash /acceptance-test/setup/install.sh
npx playwright test "$@"
