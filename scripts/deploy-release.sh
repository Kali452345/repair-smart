#!/usr/bin/env bash
set -euo pipefail

# Provider-agnostic deployment orchestrator.
#
# Usage:
#   scripts/deploy-release.sh --release <artifact-dir> --target <deploy-root>
#                             [--env-file <file>] [--base-url <url>]
#                             [--check] [--skip-migrate] [--allow-shared-role]
#
# Steps:
#   1. verify the immutable artifact
#   2. run migrations separately with the migrator connection
#   3. publish immutable assets, the descriptor, and switch the release
#   4. restart workers and smoke test
#
# This script does not provision infrastructure. The target must already have
# <target>/shared/.env with runtime secrets and <target>/shared/storage writable.

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=release-lib.sh
. "$SCRIPT_DIR/release-lib.sh"

RELEASE_DIR=""
TARGET=""
ENV_FILE=""
BASE_URL=""
MODE="apply"
SKIP_MIGRATE="0"
ALLOW_SHARED_ROLE="0"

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
        --env-file)
            ENV_FILE="${2:?--env-file requires a value}"
            shift 2
            ;;
        --base-url)
            BASE_URL="${2:?--base-url requires a value}"
            shift 2
            ;;
        --check)
            MODE="check"
            shift
            ;;
        --skip-migrate)
            SKIP_MIGRATE="1"
            shift
            ;;
        --allow-shared-role)
            ALLOW_SHARED_ROLE="1"
            shift
            ;;
        -h|--help)
            sed -n '2,24p' "$0"
            exit 0
            ;;
        *)
            release_die "Unknown argument: $1"
            ;;
    esac
done

[[ -n "$RELEASE_DIR" ]] || release_die "--release is required."
[[ -n "$TARGET" ]] || release_die "--target is required."

RELEASE_DIR="$(release_absolute_path "$RELEASE_DIR")"
TARGET="$(release_absolute_path "$TARGET")"

release_note "Step 1/4: verify artifact."
php "$SCRIPT_DIR/verify-release-assets.php" --root="$RELEASE_DIR" >/dev/null

MIGRATE_ARGS=(--release "$RELEASE_DIR")

if [[ -n "$ENV_FILE" ]]; then
    MIGRATE_ARGS+=(--env-file "$ENV_FILE")
fi

if [[ "$ALLOW_SHARED_ROLE" == "1" ]]; then
    MIGRATE_ARGS+=(--allow-shared-role)
fi

PUBLISH_ARGS=(--release "$RELEASE_DIR" --target "$TARGET")

if [[ -n "$BASE_URL" ]]; then
    PUBLISH_ARGS+=(--base-url "$BASE_URL")
fi

if [[ "$MODE" == "check" ]]; then
    release_note "Step 2/4: check migrations."
    if [[ "$SKIP_MIGRATE" == "1" ]]; then
        release_note "Migration check skipped by --skip-migrate."
    else
        [[ -n "$ENV_FILE" ]] && release_note "Using migration environment: $ENV_FILE"
        "$SCRIPT_DIR/migrate-release.sh" "${MIGRATE_ARGS[@]}" --check
    fi

    release_note "Step 3/4: publish plan."
    "$SCRIPT_DIR/publish-release.sh" "${PUBLISH_ARGS[@]}" --dry-run

    release_note "Step 4/4: check complete; no changes were made."
    exit 0
fi

release_note "Step 2/4: apply migrations separately."
if [[ "$SKIP_MIGRATE" == "1" ]]; then
    release_note "Migrations skipped by --skip-migrate."
else
    "$SCRIPT_DIR/migrate-release.sh" "${MIGRATE_ARGS[@]}"
fi

release_note "Step 3/4: publish release and switch the current symlink."
"$SCRIPT_DIR/publish-release.sh" "${PUBLISH_ARGS[@]}"

release_note "Step 4/4: deployment complete."
release_note "Scheduler and queue worker supervision are host-managed; confirm them in the runbook."
