#!/usr/bin/env bash
set -euo pipefail

# Publish a built artifact to a symlink-based deployment root.
#
# Usage:
#   scripts/publish-release.sh --release <artifact-dir> --target <deploy-root>
#                              [--base-url <url>] [--keep <n>] [--dry-run]
#                              [--no-smoke] [--no-auto-rollback]
#
# Target layout:
#   <target>/shared/.env        runtime environment (required, never committed)
#   <target>/shared/storage/    persistent storage
#   <target>/releases/<id>/     immutable release (assets included)
#   <target>/current -> releases/<id>
#
# Ordering is deliberate:
#   1. verify the artifact and every asset
#   2. copy code + immutable assets into the new release directory
#   3. copy public/build/counter-release.json last
#   4. prepare config/view caches
#   5. switch the current symlink atomically
#   6. restart queue workers and smoke test
#
# The previous release directory is retained. Database migrations are never
# rolled back by this script.

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=release-lib.sh
. "$SCRIPT_DIR/release-lib.sh"

RELEASE_DIR=""
TARGET=""
BASE_URL=""
KEEP="5"
DRY_RUN="0"
SMOKE="1"
AUTO_ROLLBACK="1"

while [[ $# -gt 0 ]]; do
    case "$1" in
        --release)
            RELEASE_DIR="${2:?--release requires a value}"
            shift 2
            ;;
        --target)
            TARGET="${2:?--target requires a value}"
            shift 2
            ;;
        --base-url)
            BASE_URL="${2:?--base-url requires a value}"
            shift 2
            ;;
        --keep)
            KEEP="${2:?--keep requires a value}"
            shift 2
            ;;
        --dry-run)
            DRY_RUN="1"
            shift
            ;;
        --no-smoke)
            SMOKE="0"
            shift
            ;;
        --no-auto-rollback)
            AUTO_ROLLBACK="0"
            shift
            ;;
        -h|--help)
            sed -n '2,32p' "$0"
            exit 0
            ;;
        *)
            release_die "Unknown argument: $1"
            ;;
    esac
done

[[ -n "$RELEASE_DIR" ]] || release_die "--release is required."
[[ -n "$TARGET" ]] || release_die "--target is required."
[[ "$KEEP" =~ ^[0-9]+$ ]] || release_die "--keep must be a non-negative integer."
(( KEEP >= 2 )) || release_die "--keep must retain at least the current and previous release."

RELEASE_DIR="$(release_absolute_path "$RELEASE_DIR")"
TARGET="$(release_absolute_path "$TARGET")"
release_require_dir "$RELEASE_DIR"
release_require_file "$RELEASE_DIR/release-manifest.json"
release_require_file "$RELEASE_DIR/public/build/counter-release.json"
release_require_command rsync
release_require_command php
release_require_command install

release_validate_manifest "$RELEASE_DIR/release-manifest.json"

RELEASE_ID="$(release_manifest_value "$RELEASE_DIR/release-manifest.json" release_id)"
COMMIT="$(release_manifest_value "$RELEASE_DIR/release-manifest.json" commit)"
COUNTER_RELEASE="$(release_manifest_value "$RELEASE_DIR/release-manifest.json" counter.release)"
SHARED="$TARGET/shared"
RELEASES="$TARGET/releases"
NEW_DIR="$RELEASES/$RELEASE_ID"
CURRENT="$TARGET/current"
PREVIOUS=""

if [[ -L "$CURRENT" || -d "$CURRENT" ]]; then
    PREVIOUS="$(basename "$(readlink -f "$CURRENT")")"
fi

if [[ -n "$PREVIOUS" && "$PREVIOUS" == "$RELEASE_ID" ]]; then
    release_die "Release $RELEASE_ID is already current. Build a new artifact to redeploy the same commit."
fi

release_note "Publishing $RELEASE_ID from $RELEASE_DIR to $TARGET."
release_note "Previous release: ${PREVIOUS:-none}."

if [[ "$DRY_RUN" == "1" ]]; then
    cat <<EOF
Dry run only. Planned order:
  1. verify $RELEASE_DIR (release $COUNTER_RELEASE)
  2. require $SHARED/.env
  3. rsync code + immutable assets -> $NEW_DIR
  4. copy public/build/counter-release.json last
  5. link .env and storage; run config:cache and view:cache
  6. atomically switch $CURRENT -> $NEW_DIR
  7. restart queue workers
  8. smoke test ${BASE_URL:-<no base URL>}
  9. retain $KEEP releases; previous release stays available
EOF
    exit 0
fi

php "$SCRIPT_DIR/verify-release-assets.php" --root="$RELEASE_DIR" >/dev/null

[[ -f "$SHARED/.env" ]] || release_die "Missing runtime environment file: $SHARED/.env"
[[ -r "$SHARED/.env" ]] || release_die "Runtime environment file is not readable: $SHARED/.env"
grep -Eq '^APP_KEY=.+' "$SHARED/.env" || release_die "APP_KEY is missing from $SHARED/.env"

mkdir -p "$RELEASES" "$SHARED/storage/app/private" "$SHARED/storage/app/public" \
    "$SHARED/storage/framework/cache/data" "$SHARED/storage/framework/sessions" \
    "$SHARED/storage/framework/views" "$SHARED/storage/logs"

if [[ "$RELEASE_DIR" != "$NEW_DIR" ]]; then
    rm -rf "$NEW_DIR"
    mkdir -p "$NEW_DIR"
    release_note "Copying code and immutable assets into the new release directory."
    rsync -a \
        --exclude='.env' \
        --exclude='storage/' \
        --exclude='public/build/counter-release.json' \
        "$RELEASE_DIR/" "$NEW_DIR/"
else
    release_note "Artifact is already in the target release directory."
fi

# The descriptor is copied only after the code and assets are present. It is
# not publicly visible until the current symlink switches below.
if [[ "$RELEASE_DIR" != "$NEW_DIR" && -f "$NEW_DIR/public/build/counter-release.json" ]]; then
    release_die "The new release already contains a descriptor before asset publication."
fi

release_note "Verifying immutable assets in the new release."
php "$SCRIPT_DIR/verify-release-assets.php" \
    --root="$RELEASE_DIR" \
    --assets-root="$NEW_DIR/public/build/assets" >/dev/null

release_note "Publishing the counter release descriptor last."
install -m 0644 "$RELEASE_DIR/public/build/counter-release.json" "$NEW_DIR/public/build/counter-release.json"

release_note "Verifying the complete new release."
php "$SCRIPT_DIR/verify-release-assets.php" --root="$NEW_DIR" >/dev/null

rm -f "$NEW_DIR/.env"
ln -sfn "$SHARED/.env" "$NEW_DIR/.env"

rm -rf "$NEW_DIR/storage"
ln -sfn "$SHARED/storage" "$NEW_DIR/storage"

mkdir -p "$NEW_DIR/bootstrap/cache"
chmod 0775 "$NEW_DIR/bootstrap/cache" 2>/dev/null || true

# Compile caches against the shared environment before switching traffic.
release_note "Preparing configuration and view caches."
(
    cd "$NEW_DIR"
    php artisan config:cache --no-interaction --no-ansi >/dev/null
    php artisan view:cache --no-interaction --no-ansi >/dev/null
)

release_note "Switching the current symlink."
ln -sfn "$NEW_DIR" "$TARGET/.current.next"
mv -Tf "$TARGET/.current.next" "$CURRENT"

release_note "Restarting queue workers."
(
    cd "$CURRENT"
    php artisan queue:restart --no-interaction --no-ansi >/dev/null
)

printf '{"release_id":"%s","commit":"%s","previous_release":%s,"deployed_at":"%s"}\n' \
    "$RELEASE_ID" \
    "$COMMIT" \
    "$([[ -n "$PREVIOUS" ]] && printf '"%s"' "$PREVIOUS" || printf 'null')" \
    "$(date -u +%Y-%m-%dT%H:%M:%SZ)" > "$NEW_DIR/deploy.json"

if [[ "$SMOKE" == "1" && -n "$BASE_URL" ]]; then
    if ! release_smoke "$BASE_URL" "$COUNTER_RELEASE"; then
        if [[ "$AUTO_ROLLBACK" == "1" && -n "$PREVIOUS" && -d "$RELEASES/$PREVIOUS" ]]; then
            release_note "Smoke test failed; switching back to $PREVIOUS."
            ln -sfn "$RELEASES/$PREVIOUS" "$TARGET/.current.next"
            mv -Tf "$TARGET/.current.next" "$CURRENT"
            (cd "$CURRENT" && php artisan queue:restart --no-interaction --no-ansi >/dev/null) || true
            release_die "Deployment failed and was rolled back to $PREVIOUS."
        fi

        release_die "Deployment smoke test failed; current release is $RELEASE_ID."
    fi
fi

# Retain the newest releases only after a successful switch. Shared storage is
# never removed. The current and immediately previous releases are protected.
mapfile -t ALL_RELEASES < <(find "$RELEASES" -mindepth 1 -maxdepth 1 -type d -printf '%f\n' | sort -r)
CURRENT_ID="$(basename "$(readlink -f "$CURRENT")")"
REMOVED=0

for index in "${!ALL_RELEASES[@]}"; do
    candidate="${ALL_RELEASES[$index]}"

    if (( index < KEEP )); then
        continue
    fi

    if [[ "$candidate" == "$CURRENT_ID" || "$candidate" == "$PREVIOUS" ]]; then
        continue
    fi

    release_note "Removing old release directory: $candidate"
    rm -rf "$RELEASES/$candidate"
    REMOVED=$((REMOVED + 1))
done

release_note "Published $RELEASE_ID (commit $COMMIT); retained $KEEP releases, removed $REMOVED."
printf '%s\n' "$NEW_DIR"
