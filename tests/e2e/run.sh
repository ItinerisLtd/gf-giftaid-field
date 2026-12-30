#!/usr/bin/env bash
#
# Runs the Playwright tests on a wp-env site with WordPress, Gravity Forms and this plugin.
# Any arguments are passed to "playwright test".
#
# Environment:
#   E2E_PORT           the port of the site on localhost (default: 8917)
#   E2E_KEEP_ENV       leave the site running afterwards when set, which makes the next run faster
#   GRAVITYFORMS_PATH  the directory of an existing copy of Gravity Forms (default: the one in tests/gravityforms)

set -euo pipefail

fail() {
  echo "e2e: $*" >&2
  exit 1
}

# Resolved before changing directory, so that a relative path works.
GRAVITYFORMS_SOURCE="$(realpath -m "${GRAVITYFORMS_PATH:-"$(dirname "${BASH_SOURCE[0]}")/../gravityforms/vendor/gravity/gravityforms"}")"

cd "$(dirname "${BASH_SOURCE[0]}")"

for COMMAND in docker rsync composer npx; do
  command -v "${COMMAND}" >/dev/null || fail "${COMMAND} is required"
done
[[ -f "${GRAVITYFORMS_SOURCE}/gravityforms.php" ]] ||
  fail 'Gravity Forms not found. Run "composer install --working-dir=tests/gravityforms" or set GRAVITYFORMS_PATH.'
[[ -x node_modules/.bin/wp-env ]] || fail 'The npm packages are missing. Run "npm ci --prefix tests/e2e".'

export WP_ENV_PORT="${E2E_PORT:-8917}"

cleanup() {
  local STATUS=$?

  if [[ "${STATUS}" -ne 0 ]]; then
    echo 'e2e: the end of the PHP error log, if there is one:' >&2
    npx wp-env run cli tail -n 50 wp-content/debug.log >&2 || true
  fi

  if [[ -z "${E2E_KEEP_ENV:-}" ]]; then
    npx wp-env cleanup --force || true
  fi
}
trap cleanup EXIT

# Synced in place rather than recreated, so that a site kept from an earlier run keeps valid mounts.
mkdir -p build/gf-giftaid-field build/gravityforms
rsync -a --delete --include='/src/***' --include='/public/***' --include='/gf-giftaid-field.php' \
  --include='/composer.json' --include='/composer.lock' --exclude='*' ../../ build/gf-giftaid-field/
composer install --working-dir=build/gf-giftaid-field --no-dev --no-progress --prefer-dist --optimize-autoloader --quiet
rsync -a --delete "${GRAVITYFORMS_SOURCE}/" build/gravityforms/

npx wp-env start

E2E_FIXTURE="$(npx wp-env run cli wp gf-giftaid-e2e create-fixture)"
export E2E_FIXTURE

E2E_BASE_URL="http://localhost:${WP_ENV_PORT}" npx playwright test "$@"
