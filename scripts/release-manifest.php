#!/usr/bin/env php
<?php

/**
 * Write a deterministic release manifest for a built counter application.
 *
 * Usage:
 *   php scripts/release-manifest.php \
 *     --root=/path/to/artifact \
 *     --release-id=20261111T...-abcdef123456 \
 *     --commit=<full sha> \
 *     --ref=HEAD \
 *     --output=/path/to/artifact/release-manifest.json
 */

declare(strict_types=1);

function fail(string $message): never
{
    fwrite(STDERR, "release-manifest: {$message}\n");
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

function hashFile(string $path): string
{
    $hash = hash_file('sha256', $path);

    if ($hash === false) {
        fail("Could not hash {$path}.");
    }

    return $hash;
}

function inventory(string $root): array
{
    $count = 0;
    $bytes = 0;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $file) {
        if (! $file->isFile()) {
            continue;
        }

        $relative = str_replace($root.DIRECTORY_SEPARATOR, '', $file->getPathname());

        if ($relative === 'release-manifest.json') {
            continue;
        }

        $count++;
        $bytes += $file->getSize();
    }

    return ['count' => $count, 'bytes' => $bytes];
}

$root = option('root');
$releaseId = option('release-id');
$commit = option('commit');
$ref = option('ref') ?? 'HEAD';
$output = option('output');

if (! $root || ! $releaseId || ! $commit || ! $output) {
    fail('Missing --root, --release-id, --commit, or --output.');
}

$root = realpath($root);

if ($root === false || ! is_dir($root)) {
    fail('The release root does not exist.');
}

if (! preg_match('/^[A-Za-z0-9._-]{8,120}$/', $releaseId)) {
    fail('The release ID contains unsupported characters.');
}

if (! preg_match('/^[a-f0-9]{40}$/', $commit)) {
    fail('The commit must be a full 40-character SHA.');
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
    || ! is_array($descriptor['assets'] ?? null)
    || $descriptor['assets'] === []) {
    fail('The counter release descriptor is invalid.');
}

$assets = [];

foreach ($descriptor['assets'] as $asset) {
    if (! is_array($asset)
        || ! is_string($asset['url'] ?? null)
        || ! is_int($asset['bytes'] ?? null)
        || ! is_string($asset['sha256'] ?? null)
        || ! is_string($asset['type'] ?? null)) {
        fail('A counter release asset entry is invalid.');
    }

    if (! preg_match('#^/build/assets/[A-Za-z0-9._-]+$#', $asset['url'])) {
        fail("The counter release asset URL is not allowed: {$asset['url']}.");
    }

    $relative = substr($asset['url'], strlen('/build/'));
    $path = $root.'/public/build/'.$relative;

    if (! is_file($path)) {
        fail("The counter release asset is missing: {$asset['url']}.");
    }

    if (filesize($path) !== $asset['bytes']) {
        fail("The counter release asset size does not match: {$asset['url']}.");
    }

    if (! hash_equals($asset['sha256'], hashFile($path))) {
        fail("The counter release asset digest does not match: {$asset['url']}.");
    }

    $assets[] = [
        'url' => $asset['url'],
        'bytes' => $asset['bytes'],
        'sha256' => $asset['sha256'],
        'type' => $asset['type'],
    ];
}

$migrations = glob($root.'/database/migrations/*.php') ?: [];
sort($migrations, SORT_STRING);
$migrations = array_map('basename', $migrations);

$lockfiles = [];

foreach (['composer.lock', 'package-lock.json'] as $lockfile) {
    $path = $root.'/'.$lockfile;

    if (! is_file($path)) {
        fail("The lockfile is missing: {$lockfile}.");
    }

    $lockfiles[$lockfile] = [
        'bytes' => filesize($path),
        'sha256' => hashFile($path),
    ];
}

$files = inventory($root);

$manifest = [
    'release_id' => $releaseId,
    'commit' => $commit,
    'ref' => $ref,
    'built_at' => gmdate('c'),
    'builder' => [
        'php' => PHP_VERSION,
        'node' => trim((string) shell_exec('node --version 2>/dev/null')),
        'composer' => trim((string) shell_exec('composer --version --no-ansi 2>/dev/null')),
        'npm' => trim((string) shell_exec('npm --version 2>/dev/null')),
    ],
    'lockfiles' => $lockfiles,
    'counter' => [
        'release' => $descriptor['release'],
        'shell_url' => $descriptor['shell_url'] ?? null,
        'api_version' => $descriptor['api_version'] ?? null,
        'descriptor_sha256' => hash('sha256', $descriptorJson),
        'total_bytes' => $descriptor['total_bytes'] ?? array_sum(array_column($assets, 'bytes')),
        'assets' => $assets,
    ],
    'migrations' => $migrations,
    'files' => $files,
    'excluded' => [
        '.env',
        '.git',
        'node_modules',
        'vendor/bin/*.bat',
        'public/hot',
        'storage/logs/*.log',
        'test-results',
        'playwright-report',
    ],
];

$json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

if (file_put_contents($output, $json."\n") === false) {
    fail("Could not write {$output}.");
}

fwrite(STDOUT, $json."\n");
