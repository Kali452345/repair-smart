#!/usr/bin/env php
<?php

/**
 * Verify a built or deployed counter artifact.
 *
 * Usage:
 *   php scripts/verify-release-assets.php --root=/path/to/artifact [--manifest=/path/to/manifest]
 *
 * Checks the descriptor shape, every asset byte/digest, optional manifest match,
 * and that the artifact contains no local secrets or transient build output.
 */

declare(strict_types=1);

function fail(string $message): never
{
    fwrite(STDERR, "verify-release: {$message}\n");
    exit(1);
}

function option(string $name): ?string
{
    foreach ($GLOBALS['argv'] as $argument) {
        if (str_starts_with($argument, "--{$name}=")) {
            return substr($argument, strlen($name) + 3);
        }
    }

    return null;
}

$root = option('root');

if (! $root) {
    fail('Missing --root.');
}

$root = realpath($root);

if ($root === false || ! is_dir($root)) {
    fail('The artifact root does not exist.');
}

$assetsRoot = option('assets-root') ?? $root.'/public/build/assets';
$assetsRoot = realpath($assetsRoot);

if ($assetsRoot === false || ! is_dir($assetsRoot)) {
    fail('The assets root does not exist.');
}

$descriptorPath = $root.'/public/build/counter-release.json';

if (! is_file($descriptorPath)) {
    fail('The counter release descriptor is missing.');
}

$descriptorJson = file_get_contents($descriptorPath);

if ($descriptorJson === false) {
    fail('The counter release descriptor could not be read.');
}

$descriptor = json_decode($descriptorJson, true, flags: JSON_THROW_ON_ERROR);

if (! is_array($descriptor)
    || ! is_string($descriptor['release'] ?? null)
    || ! preg_match('/^sha256-[a-f0-9]{64}$/', $descriptor['release'])
    || ($descriptor['shell_url'] ?? null) !== '/counter'
    || ($descriptor['api_version'] ?? null) !== 'v1'
    || ! is_array($descriptor['assets'] ?? null)
    || $descriptor['assets'] === []) {
    fail('The counter release descriptor has an invalid release, shell, API, or asset shape.');
}

$total = 0;
$checked = [];

foreach ($descriptor['assets'] as $asset) {
    if (! is_array($asset)
        || ! is_string($asset['url'] ?? null)
        || ! is_int($asset['bytes'] ?? null)
        || ! is_string($asset['sha256'] ?? null)
        || ! preg_match('/^[a-f0-9]{64}$/', $asset['sha256'])
        || ! is_string($asset['type'] ?? null)) {
        fail('A counter release asset entry is invalid.');
    }

    if (! preg_match('#^/build/assets/[A-Za-z0-9._-]+$#', $asset['url'])) {
        fail("The asset URL is not allowed: {$asset['url']}.");
    }

    $path = $assetsRoot.'/'.basename($asset['url']);

    if (! is_file($path)) {
        fail("The asset is missing: {$asset['url']}.");
    }

    if (filesize($path) !== $asset['bytes']) {
        fail("The asset size does not match: {$asset['url']}.");
    }

    $hash = hash_file('sha256', $path);

    if ($hash === false || ! hash_equals($asset['sha256'], $hash)) {
        fail("The asset digest does not match: {$asset['url']}.");
    }

    $total += $asset['bytes'];
    $checked[] = [
        'url' => $asset['url'],
        'bytes' => $asset['bytes'],
        'sha256' => $asset['sha256'],
        'type' => $asset['type'],
    ];
}

if ($total !== ($descriptor['total_bytes'] ?? $total)) {
    fail('The descriptor total_bytes does not match its assets.');
}

$forbidden = [
    'node_modules',
    'public/hot',
    'test-results',
    'playwright-report',
];

foreach ($forbidden as $path) {
    if (file_exists($root.'/'.$path)) {
        fail("The artifact contains forbidden path: {$path}.");
    }
}

// A deployed release links .env to the shared environment. A build artifact
// must not contain a real .env file.
if (file_exists($root.'/.env') && ! is_link($root.'/.env')) {
    fail('The artifact contains a real .env file.');
}

foreach (glob($root.'/storage/logs/*.log') ?: [] as $log) {
    fail('The artifact contains a runtime log: '.basename($log).'.');
}

$manifestPath = option('manifest') ?? $root.'/release-manifest.json';

if (is_file($manifestPath)) {
    $manifest = json_decode((string) file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);

    if (($manifest['counter']['release'] ?? null) !== $descriptor['release']) {
        fail('The manifest counter release does not match the descriptor.');
    }

    if (($manifest['counter']['descriptor_sha256'] ?? null) !== hash('sha256', $descriptorJson)) {
        fail('The manifest descriptor digest does not match.');
    }

    if (($manifest['counter']['assets'] ?? null) !== $checked) {
        fail('The manifest asset list does not match the descriptor.');
    }
}

fwrite(STDOUT, json_encode([
    'release' => $descriptor['release'],
    'assets' => count($checked),
    'total_bytes' => $total,
    'manifest' => is_file($manifestPath),
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
