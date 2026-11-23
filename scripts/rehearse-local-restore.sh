#!/usr/bin/env bash
set -euo pipefail
umask 077

# Synthetic test database only; never a production backup utility.
[[ "${DB_TEST_DATABASE:-}" == repair_smart_test ]] || { echo 'Requires DB_TEST_DATABASE=repair_smart_test.' >&2; exit 1; }
[[ "${DB_HOST:-127.0.0.1}" == 127.0.0.1 ]] || { echo 'Local PostgreSQL only.' >&2; exit 1; }
ROOT="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"
# Reuse the reset guard to reject URL/alternate connection overrides too.
source "$ROOT/scripts/guard-test-database.sh"
DRILL_DIR="$(mktemp -d /tmp/repair-smart-restore.XXXXXX)"
DRILL_DATABASE="repair_smart_restore_$(php -r 'echo bin2hex(random_bytes(6));')"
DRILL_CREATED=false
START_SECONDS=$SECONDS
cleanup() {
    local result=$?
    if [[ "$DRILL_CREATED" == true ]]; then
        sudo -n -u postgres dropdb --if-exists "$DRILL_DATABASE" >/dev/null
    fi
    rm -rf -- "$DRILL_DIR"
    exit "$result"
}
trap cleanup EXIT

# Validate source before creating any database. Includes decryption and file checks.
DB_DATABASE=repair_smart_test SMS_DELIVERY_ENABLED=false php tests/recovery/verify-restore.php > "$DRILL_DIR/source.json"
sudo -n -u postgres pg_dump --format=custom --dbname=repair_smart_test > "$DRILL_DIR/database.dump"
mkdir "$DRILL_DIR/objects"
cp -a storage/app/private storage/app/public "$DRILL_DIR/objects/"
sudo -n -u postgres createdb "$DRILL_DATABASE"
DRILL_CREATED=true
# Feed the protected archive on stdin; the postgres OS user need not read the private temp directory.
sudo -n -u postgres pg_restore --exit-on-error --single-transaction --dbname="$DRILL_DATABASE" < "$DRILL_DIR/database.dump"
DB_DATABASE="$DRILL_DATABASE" SMS_DELIVERY_ENABLED=false RESTORE_OBJECT_ROOT="$DRILL_DIR/objects" \
    php tests/recovery/verify-restore.php > "$DRILL_DIR/restored.json"
cmp "$DRILL_DIR/source.json" "$DRILL_DIR/restored.json"
# Prove that absent key/object recovery cannot silently pass verification.
if DB_DATABASE="$DRILL_DATABASE" SMS_DELIVERY_ENABLED=false APP_KEY="base64:$(php -r 'echo base64_encode(str_repeat("x", 32));')" \
    RESTORE_OBJECT_ROOT="$DRILL_DIR/objects" php tests/recovery/verify-restore.php > /dev/null 2> "$DRILL_DIR/wrong-key.err"; then
    echo 'Wrong encryption key unexpectedly passed restore verification.' >&2
    exit 1
fi
mkdir -p "$DRILL_DIR/missing-objects/private" "$DRILL_DIR/missing-objects/public"
if DB_DATABASE="$DRILL_DATABASE" SMS_DELIVERY_ENABLED=false RESTORE_OBJECT_ROOT="$DRILL_DIR/missing-objects" \
    php tests/recovery/verify-restore.php > /dev/null 2> "$DRILL_DIR/missing-objects.err"; then
    echo 'Missing objects unexpectedly passed restore verification.' >&2
    exit 1
fi
printf 'Local synthetic restore verified in %s seconds. Counts: ' "$((SECONDS - START_SECONDS))"
cat "$DRILL_DIR/restored.json"
