import { createHash } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

export const COUNTER_SHELL_URL = '/counter';
export const COUNTER_API_VERSION = 'v1';

const COUNTER_ROOTS = [
    'resources/counter/main.ts',
    'resources/counter/counter.css',
];

const ASSET_PATTERN = /^assets\/[A-Za-z0-9._-]+\.(js|css|png|svg|webp|woff2)$/;

function assertAllowedManifestKey(key) {
    if (key.startsWith('resources/counter/') || key.startsWith('_')) {
        return;
    }

    throw new Error(`Disallowed manifest entry for the counter release: ${key}`);
}

function assertAllowedFile(file) {
    if (! ASSET_PATTERN.test(file)) {
        throw new Error(`Disallowed counter asset path: ${file}`);
    }

    const lower = file.toLowerCase();

    if (lower.includes('filament') || lower.includes('admin')) {
        throw new Error(`Accidental admin asset in the counter release: ${file}`);
    }
}

function typeFor(file) {
    if (file.endsWith('.css')) {
        return 'style';
    }

    if (file.endsWith('.png') || file.endsWith('.svg') || file.endsWith('.webp')) {
        return 'image';
    }

    if (file.endsWith('.woff2')) {
        return 'font';
    }

    return 'script';
}

function readManifest(manifestPath) {
    if (! existsSync(manifestPath)) {
        throw new Error(`Missing Vite manifest: ${manifestPath}. Run the production build first.`);
    }

    let manifest;

    try {
        manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
    } catch (error) {
        throw new Error(`Invalid Vite manifest JSON: ${error.message}`);
    }

    if (! manifest || typeof manifest !== 'object' || Array.isArray(manifest)) {
        throw new Error('The Vite manifest must be a JSON object.');
    }

    return manifest;
}

function collectAssets(manifest, buildDirectory) {
    const assets = new Map();
    const seen = new Set();

    const includeFile = (file) => {
        assertAllowedFile(file);

        if (assets.has(file)) {
            return;
        }

        const absolute = join(buildDirectory, file);

        if (! existsSync(absolute) || ! statSync(absolute).isFile()) {
            throw new Error(`Missing counter build asset: ${absolute}`);
        }

        const bytes = statSync(absolute).size;
        const sha256 = createHash('sha256').update(readFileSync(absolute)).digest('hex');

        assets.set(file, {
            url: `/build/${file}`,
            bytes,
            sha256,
            type: typeFor(file),
        });
    };

    const visit = (key) => {
        if (seen.has(key)) {
            return;
        }

        seen.add(key);
        assertAllowedManifestKey(key);

        const entry = manifest[key];

        if (! entry || typeof entry !== 'object' || typeof entry.file !== 'string') {
            throw new Error(`Missing or invalid Vite manifest entry: ${key}`);
        }

        includeFile(entry.file);

        for (const css of entry.css ?? []) {
            includeFile(css);
        }

        for (const asset of entry.assets ?? []) {
            includeFile(asset);
        }

        for (const imported of entry.imports ?? []) {
            visit(imported);
        }

        for (const dynamic of entry.dynamicImports ?? []) {
            visit(dynamic);
        }
    };

    for (const root of COUNTER_ROOTS) {
        visit(root);
    }

    return [...assets.values()].sort((left, right) => left.url.localeCompare(right.url));
}

function releaseId(assets) {
    const canonical = JSON.stringify({
        shell_url: COUNTER_SHELL_URL,
        api_version: COUNTER_API_VERSION,
        assets: assets.map(({ url, bytes, sha256, type }) => ({ url, bytes, sha256, type })),
    });

    return `sha256-${createHash('sha256').update(canonical).digest('hex')}`;
}

export function buildReleaseDescriptor({
    manifestPath,
    buildDirectory,
    apiVersion = COUNTER_API_VERSION,
    shellUrl = COUNTER_SHELL_URL,
}) {
    if (apiVersion !== COUNTER_API_VERSION) {
        throw new Error(`Unsupported counter API compatibility: ${apiVersion}`);
    }

    if (shellUrl !== COUNTER_SHELL_URL) {
        throw new Error(`Unsupported counter shell URL: ${shellUrl}`);
    }

    const manifest = readManifest(manifestPath);
    const assets = collectAssets(manifest, buildDirectory);

    if (assets.length === 0) {
        throw new Error('The counter release has no core assets.');
    }

    const totalBytes = assets.reduce((total, asset) => total + asset.bytes, 0);

    return {
        release: releaseId(assets),
        shell_url: shellUrl,
        api_version: apiVersion,
        assets,
        total_bytes: totalBytes,
    };
}

export function writeReleaseDescriptor({
    manifestPath,
    buildDirectory,
    outputPath,
    apiVersion = COUNTER_API_VERSION,
    shellUrl = COUNTER_SHELL_URL,
}) {
    const descriptor = buildReleaseDescriptor({
        manifestPath,
        buildDirectory,
        apiVersion,
        shellUrl,
    });

    mkdirSync(dirname(outputPath), { recursive: true });
    writeFileSync(outputPath, `${JSON.stringify(descriptor, null, 2)}\n`);

    return descriptor;
}

const isMain = process.argv[1] !== undefined
    && resolve(process.argv[1]) === fileURLToPath(import.meta.url);

if (isMain) {
    try {
        const buildDirectory = resolve(process.cwd(), 'public/build');
        const descriptor = writeReleaseDescriptor({
            manifestPath: join(buildDirectory, 'manifest.json'),
            buildDirectory,
            outputPath: join(buildDirectory, 'counter-release.json'),
        });

        console.log(
            `Counter release ${descriptor.release}: ${descriptor.assets.length} assets, ${descriptor.total_bytes} bytes.`,
        );
    } catch (error) {
        console.error(`Counter release generation failed: ${error.message}`);
        process.exit(1);
    }
}
