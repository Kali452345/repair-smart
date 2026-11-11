#!/usr/bin/env bash
set -euo pipefail

# Verify a built artifact and, optionally, a live deployment.
#
# Usage:
#   scripts/verify-release.sh --release <artifact-dir>
#   scripts/verify-release.sh --target <deploy-root> --base-url https://...
#                              [--expected-release sha256-...]
#
# Artifact checks: descriptor shape, asset bytes/digests, manifest consistency,
# and absence of local secrets/build output. Live checks: /up, the counter
# descriptor, and /counter.

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=release-lib.sh
. "$SCRIPT_DIR/release-lib.sh"

RELEASE_DIR=""
TARGET=""
BASE_URL=""
EXPECTED=""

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
        --expected-release)
            EXPECTED="${2:?--expected-release requires a value}"
            shift 2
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

if [[ -z "$RELEASE_DIR" && -n "$TARGET" ]]; then
    RELEASE_DIR="$(release_absolute_path "$TARGET")/current"
fi

[[ -n "$RELEASE_DIR" ]] || release_die "--release or --target is required."
RELEASE_DIR="$(release_absolute_path "$RELEASE_DIR")"
release_require_dir "$RELEASE_DIR"

release_note "Verifying artifact: $RELEASE_DIR"
VERIFY_JSON="$(php "$SCRIPT_DIR/verify-release-assets.php" --root="$RELEASE_DIR")"
printf '%s\n' "$VERIFY_JSON" >&2

if [[ -z "$EXPECTED" ]]; then
    EXPECTED="$(php -r '$data = json_decode((string) file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR); echo $data["release"] ?? "";' "$RELEASE_DIR/public/build/counter-release.json")"
fi

if [[ -n "$BASE_URL" ]]; then
    release_note "Verifying live deployment: $BASE_URL"
    release_smoke "$BASE_URL" "$EXPECTED"
else
    release_note "No --base-url supplied; artifact-only verification complete."
fi
