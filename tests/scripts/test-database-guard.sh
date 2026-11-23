#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd)"
# Only sources the guard: no database tools are invoked by these tests.
env -u DB_URL -u DB_MIGRATION_URL -u DB_MIGRATION_DATABASE DB_HOST=127.0.0.1 DB_MIGRATION_HOST=127.0.0.1 DB_TEST_DATABASE=repair_smart_test \
    bash "$ROOT/scripts/guard-test-database.sh"
for unsafe in \
    'DB_TEST_DATABASE=repair_smart' \
    'DB_HOST=production.example.test' \
    'DB_MIGRATION_HOST=production.example.test' \
    'DB_URL=pgsql://synthetic' \
    'DB_MIGRATION_URL=pgsql://synthetic' \
    'DB_MIGRATION_DATABASE=repair_smart'; do
    if env -u DB_URL -u DB_MIGRATION_URL -u DB_MIGRATION_DATABASE DB_HOST=127.0.0.1 DB_MIGRATION_HOST=127.0.0.1 DB_TEST_DATABASE=repair_smart_test "$unsafe" \
        bash "$ROOT/scripts/guard-test-database.sh" >/dev/null 2>&1; then
        echo 'Unsafe test database configuration was accepted.' >&2
        exit 1
    fi
done
# Both entry points must reject BEFORE credentials, DB commands or EXIT cleanup.
for entry in setup-test-database.sh run-e2e.sh; do
    if output="$(env -u DB_USERNAME -u DB_PASSWORD -u DB_MIGRATION_USERNAME -u DB_MIGRATION_PASSWORD DB_TEST_DATABASE=repair_smart \
        bash "$ROOT/scripts/$entry" 2>&1)"; then
        echo 'Unsafe wrapper succeeded.' >&2
        exit 1
    fi
    [[ "$output" == 'Refusing test database mutation:'* ]] || { echo 'Wrapper did not guard before execution.' >&2; exit 1; }
done
printf '%s\n' 'Test database guard: valid target accepted; six unsafe configurations and both reset wrappers rejected before side effects.'
