#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=guard-test-database.sh
source "$SCRIPT_DIR/guard-test-database.sh"

: "${DB_TEST_DATABASE:?Set DB_TEST_DATABASE before running the E2E suite.}"
: "${DB_MIGRATION_USERNAME:?Set DB_MIGRATION_USERNAME before running the E2E suite.}"
: "${DB_MIGRATION_PASSWORD:?Set DB_MIGRATION_PASSWORD before running the E2E suite.}"
: "${DB_USERNAME:?Set DB_USERNAME before running the E2E suite.}"
: "${DB_PASSWORD:?Set DB_PASSWORD before running the E2E suite.}"

ROOT="$(cd -- "$SCRIPT_DIR/.." && pwd)"

cleanup() {
    local status=$?
    DB_DATABASE="$DB_TEST_DATABASE" php "$ROOT/artisan" migrate:fresh --database=pgsql_migration --force --no-interaction >/dev/null 2>&1 || true
    DB_DATABASE="$DB_TEST_DATABASE" "$SCRIPT_DIR/grant-runtime-access.sh" >/dev/null 2>&1 || true
    rm -f "$ROOT/storage/framework/testing/e2e-fixtures.json"
    exit "$status"
}

trap cleanup EXIT

cd "$ROOT"

"$SCRIPT_DIR/setup-test-database.sh"
DB_DATABASE="$DB_TEST_DATABASE" php tests/e2e/seed.php
npm_config_cache="${npm_config_cache:-$HOME/.cache/npm}" npm run build
npx playwright test "$@"
