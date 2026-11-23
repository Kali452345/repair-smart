#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd)"
CACHE_TEST_DIR="$(mktemp -d /tmp/repair-smart-cache-test.XXXXXX)"
trap 'rm -rf -- "$CACHE_TEST_DIR"' EXIT
mkdir "$CACHE_TEST_DIR/bin" "$CACHE_TEST_DIR/release"
touch "$CACHE_TEST_DIR/release/artisan"
cat > "$CACHE_TEST_DIR/bin/php" <<'PHP_STUB'
#!/usr/bin/env bash
set -euo pipefail
for name in DB_MIGRATION_USERNAME DB_MIGRATION_PASSWORD DB_MIGRATION_URL DB_MIGRATION_HOST DB_MIGRATION_PORT DB_MIGRATION_DATABASE; do
    if [[ -v "$name" ]]; then
        echo 'Deploy credentials reached runtime cache generation.' >&2
        exit 1
    fi
done
[[ "${CACHE_TEST_KEEP:-}" == preserved ]] || { echo 'Unrelated environment was removed.' >&2; exit 1; }
[[ "$1" == artisan && ( "$2" == config:cache || "$2" == view:cache ) ]]
printf '%s\n' "$2" >> "$CACHE_TEST_LOG"
PHP_STUB
chmod +x "$CACHE_TEST_DIR/bin/php"
PATH="$CACHE_TEST_DIR/bin:$PATH" CACHE_TEST_LOG="$CACHE_TEST_DIR/calls" CACHE_TEST_KEEP=preserved \
    DB_MIGRATION_USERNAME=synthetic DB_MIGRATION_PASSWORD=synthetic DB_MIGRATION_URL=synthetic \
    DB_MIGRATION_HOST=synthetic DB_MIGRATION_PORT=5432 DB_MIGRATION_DATABASE=synthetic \
    bash "$ROOT/scripts/cache-runtime-release.sh" "$CACHE_TEST_DIR/release"
[[ "$(cat "$CACHE_TEST_DIR/calls")" == $'config:cache\nview:cache' ]]
printf '%s\n' 'Runtime cache environment: deployment-only connection/credentials removed for both cache commands; unrelated configuration preserved.'
