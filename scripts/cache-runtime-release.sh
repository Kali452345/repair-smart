#!/usr/bin/env bash
set -euo pipefail

# Compile against runtime .env only, never inherited deployment credentials.
# Usage: scripts/cache-runtime-release.sh <prepared-release-directory>
RELEASE_CACHE_ROOT="${1:?Pass the prepared release directory.}"
[[ -f "$RELEASE_CACHE_ROOT/artisan" ]] || { echo 'Missing release artisan entry point.' >&2; exit 1; }
cd "$RELEASE_CACHE_ROOT"
unset DB_MIGRATION_USERNAME DB_MIGRATION_PASSWORD DB_MIGRATION_URL \
    DB_MIGRATION_HOST DB_MIGRATION_PORT DB_MIGRATION_DATABASE
php artisan config:cache --no-interaction --no-ansi >/dev/null
php artisan view:cache --no-interaction --no-ansi >/dev/null
