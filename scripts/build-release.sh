#!/usr/bin/env bash
set -euo pipefail

# Build an immutable, deployable artifact from a git commit.
#
# Usage:
#   scripts/build-release.sh [--ref <git-ref>] [--out <dir>] [--force]
#
# The artifact is built in a temporary directory from `git archive`, so the
# working tree is never used. It contains production Composer dependencies,
# compiled Vite assets, the counter release descriptor, and a release manifest.
#
# Defaults:
#   release output: ~/.cache/repair-smart/releases
#   build temp:     ~/.cache/repair-smart/builds
#
# No .env, node_modules, local logs, test output, or repository metadata is
# included. The runtime .env is supplied by the deployment target.

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=release-lib.sh
. "$SCRIPT_DIR/release-lib.sh"

REF="HEAD"
OUT_ROOT="${RELEASE_OUTPUT_ROOT:-$HOME/.cache/repair-smart/releases}"
FORCE="0"

while [[ $# -gt 0 ]]; do
    case "$1" in
        --ref)
            REF="${2:?--ref requires a value}"
            shift 2
            ;;
        --out)
            OUT_ROOT="${2:?--out requires a value}"
            shift 2
            ;;
        --force)
            FORCE="1"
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

release_require_command git
release_require_command php
release_require_command composer
release_require_command node
release_require_command npm
release_require_command tar

REPO_ROOT="$(release_repo_root)"
cd "$REPO_ROOT"

COMMIT="$(git rev-parse --verify "$REF^{commit}")"
SHORT="$(git rev-parse --short=12 "$COMMIT")"
RELEASE_ID="$(date -u +%Y%m%dT%H%M%SZ)-$SHORT"
OUT_ROOT="$(release_absolute_path "$OUT_ROOT")"
BUILD_ROOT="${RELEASE_BUILD_ROOT:-$HOME/.cache/repair-smart/builds}"
BUILD_ROOT="$(release_absolute_path "$BUILD_ROOT")"
TEMP_DIR="$BUILD_ROOT/$RELEASE_ID"
RELEASE_DIR="$OUT_ROOT/$RELEASE_ID"

if [[ -e "$RELEASE_DIR" && "$FORCE" != "1" ]]; then
    release_die "Release already exists: $RELEASE_DIR (use --force to replace)."
fi

mkdir -p "$BUILD_ROOT" "$OUT_ROOT"
rm -rf "$TEMP_DIR"
mkdir -p "$TEMP_DIR"

cleanup() {
    rm -rf "$TEMP_DIR"
}
trap cleanup EXIT

release_note "Building release $RELEASE_ID from $REF ($COMMIT)."

git archive --format=tar "$COMMIT" | tar -xf - -C "$TEMP_DIR"

release_require_file "$TEMP_DIR/composer.lock"
release_require_file "$TEMP_DIR/package-lock.json"

cd "$TEMP_DIR"

# A throwaway build key lets Composer's post-autoload scripts boot Laravel.
# It is never written to disk and never used at runtime.
export APP_ENV=production
export APP_DEBUG=false
export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
export COMPOSER_CACHE_DIR="${COMPOSER_CACHE_DIR:-$HOME/.cache/composer}"
export npm_config_cache="${npm_config_cache:-$HOME/.cache/npm}"
export npm_config_audit=false
export npm_config_fund=false

release_note "Installing production Composer dependencies from composer.lock."
COMPOSER_ALLOW_SUPERUSER=1 composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --classmap-authoritative \
    --no-progress >&2

release_note "Installing Node dependencies from package-lock.json."
npm ci --ignore-scripts >&2

release_note "Building immutable Vite assets and the counter release descriptor."
npm run build >&2

# The production artifact does not need source-only or transient paths.
rm -rf \
    node_modules \
    .git \
    .github \
    tests \
    reports \
    docs \
    logs \
    playwright-report \
    test-results \
    .env \
    AGENTS.md \
    CLAUDE.md \
    PROJECT_BRIEF.md \
    README.md \
    .editorconfig \
    .gitattributes \
    .gitignore \
    .npmrc \
    .nvmrc

rm -f \
    phpunit.xml \
    playwright.config.ts \
    playwright.webkit.config.ts \
    public/hot

rm -f storage/logs/*.log
rm -rf storage/framework/cache/data/*
rm -f storage/framework/sessions/*
rm -f storage/framework/views/*.php
rm -f bootstrap/cache/*.php

mkdir -p \
    bootstrap/cache \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

php "$REPO_ROOT/scripts/release-manifest.php" \
    --root="$TEMP_DIR" \
    --release-id="$RELEASE_ID" \
    --commit="$COMMIT" \
    --ref="$REF" \
    --output="$TEMP_DIR/release-manifest.json" >/dev/null

php "$REPO_ROOT/scripts/verify-release-assets.php" \
    --root="$TEMP_DIR" \
    --manifest="$TEMP_DIR/release-manifest.json" >/dev/null

if [[ -e "$RELEASE_DIR" ]]; then
    rm -rf "$RELEASE_DIR"
fi

mv "$TEMP_DIR" "$RELEASE_DIR"
ln -sfn "$RELEASE_DIR" "$OUT_ROOT/latest"

release_note "Release built: $RELEASE_DIR"
printf '%s\n' "$RELEASE_DIR"
