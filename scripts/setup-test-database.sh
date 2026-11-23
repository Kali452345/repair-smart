#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=guard-test-database.sh
source "$SCRIPT_DIR/guard-test-database.sh"

: "${DB_TEST_DATABASE:?Set DB_TEST_DATABASE before running this script.}"
: "${DB_MIGRATION_USERNAME:?Set DB_MIGRATION_USERNAME before running this script.}"
: "${DB_MIGRATION_PASSWORD:?Set DB_MIGRATION_PASSWORD before running this script.}"
: "${DB_USERNAME:?Set DB_USERNAME before running this script.}"
: "${DB_PASSWORD:?Set DB_PASSWORD before running this script.}"

for name in "$DB_TEST_DATABASE" "$DB_MIGRATION_USERNAME" "$DB_USERNAME"; do
    if [[ ! "$name" =~ ^[a-z_][a-z0-9_]*$ ]]; then
        printf 'Invalid database or role identifier: %s\n' "$name" >&2
        exit 1
    fi
done


if [[ "${PSQL_MODE:-sudo}" == "direct" ]]; then
    if ! psql -d postgres -tAc "select 1 from pg_database where datname='${DB_TEST_DATABASE}'" | grep -q 1; then
        createdb "$DB_TEST_DATABASE"
    fi
else
    if ! sudo -u postgres psql -d postgres -tAc "select 1 from pg_database where datname='${DB_TEST_DATABASE}'" | grep -q 1; then
        sudo -u postgres createdb "$DB_TEST_DATABASE"
    fi
fi

DB_DATABASE="$DB_TEST_DATABASE" "$SCRIPT_DIR/setup-database-roles.sh"
DB_DATABASE="$DB_TEST_DATABASE" php artisan migrate:fresh --database=pgsql_migration --force --no-interaction
DB_DATABASE="$DB_TEST_DATABASE" "$SCRIPT_DIR/grant-runtime-access.sh"
