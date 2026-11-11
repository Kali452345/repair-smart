#!/usr/bin/env bash
# Shared helpers for the provider-agnostic release scripts.
# shellcheck shell=bash

set -euo pipefail

release_script_dir() {
    cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd
}

release_repo_root() {
    cd -- "$(release_script_dir)/.." && pwd
}

release_die() {
    printf 'error: %s\n' "$*" >&2
    exit 1
}

release_note() {
    printf '%s\n' "$*" >&2
}

release_require_command() {
    command -v "$1" >/dev/null 2>&1 || release_die "Required command not found: $1"
}

release_require_dir() {
    [[ -d "$1" ]] || release_die "Directory not found: $1"
}

release_require_file() {
    [[ -f "$1" ]] || release_die "File not found: $1"
}

release_absolute_path() {
    local path="$1"

    if [[ "$path" != /* ]]; then
        path="$PWD/$path"
    fi

    printf '%s\n' "$path"
}

release_manifest_value() {
    local manifest="$1"
    local expression="$2"

    php -r '
        $manifest = json_decode((string) file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
        $value = $manifest;
        foreach (explode(".", $argv[2]) as $key) {
            if (! is_array($value) || ! array_key_exists($key, $value)) {
                fwrite(STDERR, "missing manifest key: {$argv[2]}\n");
                exit(1);
            }
            $value = $value[$key];
        }
        echo is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    ' "$manifest" "$expression"
}

release_validate_manifest() {
    local manifest="$1"

    release_require_file "$manifest"

    php -r '
        $manifest = json_decode((string) file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($manifest)
            || ! is_string($manifest["release_id"] ?? null)
            || ! is_string($manifest["commit"] ?? null)
            || ! preg_match("/^[a-f0-9]{40}$/", $manifest["commit"])
            || ! is_array($manifest["counter"] ?? null)
            || ! is_string($manifest["counter"]["release"] ?? null)
            || ! is_array($manifest["migrations"] ?? null)) {
            fwrite(STDERR, "invalid release manifest shape\n");
            exit(1);
        }
    ' "$manifest"
}

release_smoke() {
    local base_url="$1"
    local expected_release="$2"

    [[ -n "$base_url" ]] || return 0

    release_require_command curl

    local base="${base_url%/}"
    local health
    local descriptor
    local shell
    local actual

    if ! health="$(curl -fsS -o /dev/null -w '%{http_code}' "$base/up")"; then
        release_note "Health check request failed: $base/up"
        return 1
    fi

    if [[ "$health" != "200" ]]; then
        release_note "Health check returned HTTP $health."
        return 1
    fi

    if ! descriptor="$(curl -fsS "$base/counter/release.json")"; then
        release_note "Release descriptor request failed."
        return 1
    fi

    if ! actual="$(php -r '$data = json_decode((string) stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR); echo $data["release"] ?? "";' <<<"$descriptor" 2>/dev/null)"; then
        release_note "Release descriptor was not valid JSON."
        return 1
    fi

    if [[ -n "$expected_release" && "$actual" != "$expected_release" ]]; then
        release_note "Live descriptor release [${actual}] does not match [${expected_release}]."
        return 1
    fi

    if ! shell="$(curl -fsS -o /dev/null -w '%{http_code}' "$base/counter")"; then
        release_note "Counter shell request failed."
        return 1
    fi

    if [[ "$shell" != "200" ]]; then
        release_note "Counter shell returned HTTP $shell."
        return 1
    fi

    release_note "Smoke test passed: $base (release ${actual})."
}
