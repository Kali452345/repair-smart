#!/usr/bin/env bash
set -euo pipefail

: "${DB_DATABASE:?Set DB_DATABASE before running this script.}"
: "${DB_MIGRATION_USERNAME:?Set DB_MIGRATION_USERNAME before running this script.}"
: "${DB_MIGRATION_PASSWORD:?Set DB_MIGRATION_PASSWORD before running this script.}"
: "${DB_USERNAME:?Set DB_USERNAME before running this script.}"
: "${DB_PASSWORD:?Set DB_PASSWORD before running this script.}"

for name in "$DB_DATABASE" "$DB_MIGRATION_USERNAME" "$DB_USERNAME"; do
    if [[ ! "$name" =~ ^[a-z_][a-z0-9_]*$ ]]; then
        printf 'Invalid database or role identifier: %s\n' "$name" >&2
        exit 1
    fi
done

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
SQL_FILE="$SCRIPT_DIR/../database/setup/roles.sql"

if [[ "${PSQL_MODE:-sudo}" == "direct" ]]; then
    psql -d "$DB_DATABASE" -v ON_ERROR_STOP=1 < "$SQL_FILE"
else
    sudo -u postgres \
        --preserve-env=DB_DATABASE,DB_MIGRATION_USERNAME,DB_MIGRATION_PASSWORD,DB_USERNAME,DB_PASSWORD \
        psql -d "$DB_DATABASE" -v ON_ERROR_STOP=1 < "$SQL_FILE"
fi
