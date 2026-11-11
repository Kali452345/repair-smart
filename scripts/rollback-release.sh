#!/usr/bin/env bash
set -euo pipefail

# Roll back to a previously deployed release without touching the database.
#
# Usage:
#   scripts/rollback-release.sh --target <deploy-root> [--to <release-id|dir>]
#                               [--base-url <url>] [--force] [--no-smoke]
#
# The previous release directory and its assets are retained, so a rollback is a
# symlink switch. Database migrations are NOT reversed. If the current and
# target releases contain different migration sets, --force is required after a
# manual compatibility review.
#
# IndexedDB is forward-only: an older client bundle may fail closed with
# SCHEMA_OUTDATED after a schema upgrade. Use a v2-compatible bundle for a real
# rollback, or accept explicit local-data discard.

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=release-lib.sh
. "$SCRIPT_DIR/release-lib.sh"

TARGET=""
TO=""
BASE_URL=""
FORCE="0"
SMOKE="1"

while [[ $# -gt 0 ]]; do
    case "$1" in
        --target)
            TARGET="${2:?--target requires a value}"
            shift 2
            ;;
        --to)
            TO="${2:?--to requires a value}"
            shift 2
            ;;
        --base-url)
            BASE_URL="${2:?--base-url requires a value}"
            shift 2
            ;;
        --force)
            FORCE="1"
            shift
            ;;
        --no-smoke)
            SMOKE="0"
            shift
            ;;
        -h|--help)
            sed -n '2,20p' "$0"
            exit 0
            ;;
        *)
            release_die "Unknown argument: $1"
            ;;
    esac
done

[[ -n "$TARGET" ]] || release_die "--target is required."
TARGET="$(release_absolute_path "$TARGET")"
CURRENT="$TARGET/current"
RELEASES="$TARGET/releases"

[[ -L "$CURRENT" || -d "$CURRENT" ]] || release_die "No current release at $CURRENT."
release_require_dir "$RELEASES"

CURRENT_DIR="$(readlink -f "$CURRENT")"
CURRENT_ID="$(basename "$CURRENT_DIR")"

if [[ -z "$TO" ]]; then
    if [[ -f "$CURRENT_DIR/deploy.json" ]]; then
        TO="$(php -r '$data = json_decode((string) file_get_contents($argv[1]), true); echo $data["previous_release"] ?? "";' "$CURRENT_DIR/deploy.json")"
    fi

    if [[ -z "$TO" ]]; then
        TO="$(find "$RELEASES" -mindepth 1 -maxdepth 1 -type d -printf '%f\n' | sort -r | sed -n '2p')"
    fi
fi

[[ -n "$TO" ]] || release_die "Could not determine a previous release; pass --to."

if [[ -d "$TO" ]]; then
    TARGET_DIR="$(release_absolute_path "$TO")"
else
    TARGET_DIR="$RELEASES/$TO"
fi

release_require_dir "$TARGET_DIR"
release_require_file "$TARGET_DIR/release-manifest.json"
release_validate_manifest "$TARGET_DIR/release-manifest.json"
php "$SCRIPT_DIR/verify-release-assets.php" --root="$TARGET_DIR" >/dev/null

TARGET_ID="$(release_manifest_value "$TARGET_DIR/release-manifest.json" release_id)"
TARGET_COUNTER_RELEASE="$(release_manifest_value "$TARGET_DIR/release-manifest.json" counter.release)"

if [[ "$TARGET_ID" == "$CURRENT_ID" ]]; then
    release_die "The target release is already current."
fi

MIGRATIONS_MATCH="$(php -r '
    $current = json_decode((string) file_get_contents($argv[1]), true);
    $target = json_decode((string) file_get_contents($argv[2]), true);
    echo (($current["migrations"] ?? []) === ($target["migrations"] ?? [])) ? "1" : "0";
' "$CURRENT_DIR/release-manifest.json" "$TARGET_DIR/release-manifest.json")"

if [[ "$MIGRATIONS_MATCH" != "1" && "$FORCE" != "1" ]]; then
    release_die "The current and target releases contain different migrations. Review forward compatibility, then pass --force. Migrations will not be reversed."
fi

release_note "Rolling back $CURRENT_ID -> $TARGET_ID (database untouched)."

if [[ "$SMOKE" == "1" && -z "$BASE_URL" ]]; then
    release_note "No --base-url supplied; skipping the live smoke test."
fi

ln -sfn "$TARGET_DIR" "$TARGET/.current.next"
mv -Tf "$TARGET/.current.next" "$CURRENT"

(
    cd "$CURRENT"
    php artisan queue:restart --no-interaction --no-ansi >/dev/null
)

if [[ "$SMOKE" == "1" && -n "$BASE_URL" ]]; then
    if ! release_smoke "$BASE_URL" "$TARGET_COUNTER_RELEASE"; then
        release_note "Rollback smoke test failed; restoring $CURRENT_ID."
        ln -sfn "$CURRENT_DIR" "$TARGET/.current.next"
        mv -Tf "$TARGET/.current.next" "$CURRENT"
        (cd "$CURRENT" && php artisan queue:restart --no-interaction --no-ansi >/dev/null) || true
        release_die "Rollback failed and the previous current release was restored."
    fi
fi

release_note "Rolled back to $TARGET_ID. The database was not reversed."
release_note "Old release directories and assets remain available; clean them up only after the rollback window closes."
printf '%s\n' "$TARGET_DIR"
