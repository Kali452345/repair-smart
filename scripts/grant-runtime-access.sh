#!/usr/bin/env bash
set -euo pipefail

: "${DB_DATABASE:?Set DB_DATABASE before running this script.}"
: "${DB_USERNAME:?Set DB_USERNAME before running this script.}"

if [[ ! "$DB_DATABASE" =~ ^[a-z_][a-z0-9_]*$ ]]; then
    printf 'Invalid database identifier: %s\n' "$DB_DATABASE" >&2
    exit 1
fi
if [[ ! "$DB_USERNAME" =~ ^[a-z_][a-z0-9_]*$ ]]; then
    printf 'Invalid runtime role identifier: %s\n' "$DB_USERNAME" >&2
    exit 1
fi

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
SQL_FILE="$SCRIPT_DIR/../database/setup/runtime-grants.sql"

if [[ "${PSQL_MODE:-sudo}" == "direct" ]]; then
    psql -d "$DB_DATABASE" -v ON_ERROR_STOP=1 < "$SQL_FILE"
else
    sudo -u postgres \
        --preserve-env=DB_DATABASE,DB_USERNAME \
        psql -d "$DB_DATABASE" -v ON_ERROR_STOP=1 < "$SQL_FILE"
fi
