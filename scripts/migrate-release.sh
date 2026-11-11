#!/usr/bin/env bash
set -euo pipefail

# Run migrations separately from the runtime application.
#
# Usage:
#   scripts/migrate-release.sh --release <artifact-dir> [--env-file <file>]
#                              [--check] [--allow-shared-role]
#
# Requires DB_MIGRATION_USERNAME and DB_MIGRATION_PASSWORD (or an env file that
# defines them). The runtime DB_USERNAME must differ unless --allow-shared-role
# is explicitly set for a disposable local/test database.
#
# The script refuses to run with pending migrations left after the apply step.

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=release-lib.sh
. "$SCRIPT_DIR/release-lib.sh"

RELEASE_DIR=""
ENV_FILE=""
MODE="apply"
ALLOW_SHARED_ROLE="0"

while [[ $# -gt 0 ]]; do
    case "$1" in
        --release)
            RELEASE_DIR="${2:?--release requires a value}"
            shift 2
            ;;
        --env-file)
            ENV_FILE="${2:?--env-file requires a value}"
            shift 2
            ;;
        --check)
            MODE="check"
            shift
            ;;
        --allow-shared-role)
            ALLOW_SHARED_ROLE="1"
            shift
            ;;
        -h|--help)
            sed -n '2,18p' "$0"
            exit 0
            ;;
        *)
            release_die "Unknown argument: $1"
            ;;
    esac
done

[[ -n "$RELEASE_DIR" ]] || release_die "--release is required."
RELEASE_DIR="$(release_absolute_path "$RELEASE_DIR")"
release_require_dir "$RELEASE_DIR"
release_require_file "$RELEASE_DIR/artisan"
release_require_file "$RELEASE_DIR/release-manifest.json"

if [[ -n "$ENV_FILE" ]]; then
    ENV_FILE="$(release_absolute_path "$ENV_FILE")"
    release_require_file "$ENV_FILE"
    set -a
    # shellcheck disable=SC1090
    . "$ENV_FILE"
    set +a
fi

: "${DB_MIGRATION_USERNAME:?Set DB_MIGRATION_USERNAME before migrating.}"
: "${DB_MIGRATION_PASSWORD:?Set DB_MIGRATION_PASSWORD before migrating.}"
: "${DB_DATABASE:?Set DB_DATABASE before migrating.}"

if [[ -n "${DB_USERNAME:-}" && "$DB_MIGRATION_USERNAME" == "$DB_USERNAME" && "$ALLOW_SHARED_ROLE" != "1" ]]; then
    release_die "DB_MIGRATION_USERNAME and DB_USERNAME are the same. Use separate roles or pass --allow-shared-role for a disposable test database."
fi

cd "$RELEASE_DIR"

release_note "Checking migration status with the migrator connection."
PENDING="$(php artisan migrate:status --database=pgsql_migration --pending --no-ansi 2>&1)"
printf '%s\n' "$PENDING"

if [[ "$MODE" == "check" ]]; then
    if [[ "$PENDING" == *"No pending migrations"* ]]; then
        release_note "No pending migrations."
        exit 0
    fi

    release_die "Pending migrations exist; run this script without --check to apply them."
fi

if [[ "$PENDING" != *"No pending migrations"* ]]; then
    release_note "Printing the migration SQL before applying it."
    php artisan migrate --database=pgsql_migration --pretend --no-interaction --no-ansi
fi

release_note "Applying migrations with the migrator connection."
php artisan migrate --database=pgsql_migration --force --no-interaction --no-ansi

POST_STATUS="$(php artisan migrate:status --database=pgsql_migration --pending --no-ansi 2>&1)"

if [[ "$POST_STATUS" != *"No pending migrations"* ]]; then
    printf '%s\n' "$POST_STATUS" >&2
    release_die "Migrations remain pending after the apply step."
fi

release_note "Migrations applied; no pending migrations remain."
