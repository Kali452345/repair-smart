#!/usr/bin/env bash
# Source before any test-database mutation or cleanup trap.
# Tests/TestCase.php deliberately pins this exact isolated database.
if [[ "${DB_TEST_DATABASE:-}" != repair_smart_test \
    || "${DB_HOST:-127.0.0.1}" != 127.0.0.1 \
    || "${DB_MIGRATION_HOST:-127.0.0.1}" != 127.0.0.1 \
    || -n "${DB_URL:-}" || -n "${DB_MIGRATION_URL:-}" \
    || ( -n "${DB_MIGRATION_DATABASE:-}" && "${DB_MIGRATION_DATABASE}" != repair_smart_test ) ]]; then
    printf '%s\n' 'Refusing test database mutation: require local repair_smart_test and no database URL or alternate migration target.' >&2
    exit 1
fi
