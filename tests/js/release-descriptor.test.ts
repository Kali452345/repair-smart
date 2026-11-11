// @vitest-environment node

import { createHash } from 'node:crypto';
import { mkdirSync, mkdtempSync, readFileSync, rmSync, unlinkSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { afterEach, describe, expect, it } from 'vitest';
// @ts-ignore - the build generator is plain ESM so the frontend CI job needs no PHP.
import {
    buildReleaseDescriptor,
    writeReleaseDescriptor,
} from '../../scripts/generate-counter-release.mjs';

let roots: string[] = [];

afterEach(() => {
    for (const root of roots) {
        rmSync(root, { recursive: true, force: true });
    }

    roots = [];
});

describe('counter release descriptor', () => {
    it('collects the counter entries, CSS, and recursive imports with sizes and digests', () => {
        const fixture = makeFixture(baseManifest(), baseFiles());
        const descriptor = buildReleaseDescriptor(fixture);

        expect(descriptor.shell_url).toBe('/counter');
        expect(descriptor.api_version).toBe('v1');
        expect(descriptor.release).toMatch(/^sha256-[a-f0-9]{64}$/);
        expect(descriptor).not.toHaveProperty('generated_at');

        const assets = descriptor.assets as Array<{ url: string; bytes: number; sha256: string; type: string }>;
        const urls = assets.map((asset) => asset.url);

        expect(urls).toEqual([
            '/build/assets/counter-aaa.css',
            '/build/assets/main-aaa.css',
            '/build/assets/main-aaa.js',
            '/build/assets/shared-aaa.js',
        ]);
        expect(urls).not.toContain('/build/assets/public-aaa.css');
        expect(urls).not.toContain('/build/assets/admin-aaa.js');

        const main = assets.find((asset) => asset.url === '/build/assets/main-aaa.js');
        const expectedDigest = createHash('sha256').update('console.log("main");').digest('hex');

        expect(main).toMatchObject({
            bytes: Buffer.byteLength('console.log("main");'),
            sha256: expectedDigest,
            type: 'script',
        });
        expect(descriptor.total_bytes).toBe(
            assets.reduce((total: number, asset: { bytes: number }) => total + asset.bytes, 0),
        );
    });

    it('writes the descriptor to the requested path', () => {
        const fixture = makeFixture(baseManifest(), baseFiles());
        const descriptor = writeReleaseDescriptor(fixture);
        const written = JSON.parse(readFileSync(fixture.outputPath, 'utf8'));

        expect(written).toEqual(descriptor);
    });

    it('includes emitted images/fonts referenced by the counter manifest', () => {
        const manifest = baseManifest();
        const files = baseFiles();

        manifest['resources/counter/main.ts'].assets = ['assets/phone-aaa.webp', 'assets/font-aaa.woff2'];
        files['phone-aaa.webp'] = 'image';
        files['font-aaa.woff2'] = 'font';

        const assets = buildReleaseDescriptor(makeFixture(manifest, files)).assets as Array<{ url: string; type: string }>;

        expect(assets.find((asset) => asset.url === '/build/assets/phone-aaa.webp')?.type).toBe('image');
        expect(assets.find((asset) => asset.url === '/build/assets/font-aaa.woff2')?.type).toBe('font');
    });

    it('includes dynamic imports so offline navigation has every core chunk', () => {
        const manifest = baseManifest();
        const files = baseFiles();

        manifest['resources/counter/main.ts'].dynamicImports = ['_dynamic-aaa.js'];
        manifest['_dynamic-aaa.js'] = { file: 'assets/dynamic-aaa.js' };
        files['dynamic-aaa.js'] = 'export const lazy = true;';

        const descriptor = buildReleaseDescriptor(makeFixture(manifest, files));

        expect(descriptor.assets.map((asset: { url: string }) => asset.url)).toContain('/build/assets/dynamic-aaa.js');
    });

    it('is deterministic for identical builds and changes when hashes/content change', () => {
        const first = buildReleaseDescriptor(makeFixture(baseManifest(), baseFiles()));
        const second = buildReleaseDescriptor(makeFixture(baseManifest(), baseFiles()));

        expect(second.release).toBe(first.release);

        const changedManifest = baseManifest();
        const changedFiles = baseFiles();

        changedManifest['resources/counter/main.ts'] = {
            file: 'assets/main-bbb.js',
            isEntry: true,
            css: ['assets/main-bbb.css'],
            imports: [],
        };
        changedManifest['resources/counter/counter.css'] = {
            file: 'assets/counter-bbb.css',
            isEntry: true,
        };
        changedFiles['main-bbb.js'] = 'console.log("changed");';
        changedFiles['main-bbb.css'] = '.changed{}';
        changedFiles['counter-bbb.css'] = '.counter-changed{}';

        const changed = buildReleaseDescriptor(makeFixture(changedManifest, changedFiles));

        expect(changed.release).not.toBe(first.release);
        expect(changed.assets.map((asset: { url: string }) => asset.url)).toContain('/build/assets/main-bbb.js');
        expect(changed.assets.map((asset: { url: string }) => asset.url)).not.toContain('/build/assets/main-aaa.js');
    });

    it('fails on a missing root manifest entry', () => {
        const manifest = baseManifest();
        delete manifest['resources/counter/main.ts'];

        expect(() => buildReleaseDescriptor(makeFixture(manifest, baseFiles()))).toThrow(
            /Missing or invalid Vite manifest entry/,
        );
    });

    it('fails on a missing built file', () => {
        const fixture = makeFixture(baseManifest(), baseFiles());

        unlinkSync(join(fixture.buildDirectory, 'assets/main-aaa.js'));

        expect(() => buildReleaseDescriptor(fixture)).toThrow(/Missing counter build asset/);
    });

    it('rejects a disallowed non-counter import', () => {
        const manifest = baseManifest();
        const files = baseFiles();

        manifest['resources/counter/main.ts'].imports = ['resources/js/public.js'];
        manifest['resources/js/public.js'] = { file: 'assets/public-js-aaa.js' };
        files['public-js-aaa.js'] = 'console.log("public");';

        expect(() => buildReleaseDescriptor(makeFixture(manifest, files))).toThrow(
            /Disallowed manifest entry for the counter release/,
        );
    });

    it('rejects accidental Filament or admin assets', () => {
        const manifest = baseManifest();
        const files = baseFiles();

        manifest['resources/counter/main.ts'].imports = ['_filament-aaa.js'];
        manifest['_filament-aaa.js'] = { file: 'assets/filament-aaa.js' };
        files['filament-aaa.js'] = 'filament();';

        expect(() => buildReleaseDescriptor(makeFixture(manifest, files))).toThrow(
            /Accidental admin asset in the counter release/,
        );
    });

    it('rejects unsupported API compatibility and shell URLs', () => {
        const fixture = makeFixture(baseManifest(), baseFiles());

        expect(() => buildReleaseDescriptor({ ...fixture, apiVersion: 'v2' })).toThrow(
            /Unsupported counter API compatibility/,
        );
        expect(() => buildReleaseDescriptor({ ...fixture, shellUrl: '/admin' })).toThrow(
            /Unsupported counter shell URL/,
        );
    });
});

function makeFixture(manifest: Record<string, any>, files: Record<string, string>) {
    const root = mkdtempSync(join(tmpdir(), 'repair-smart-release-'));
    roots.push(root);

    const build = join(root, 'build');
    mkdirSync(join(build, 'assets'), { recursive: true });

    for (const [name, content] of Object.entries(files)) {
        writeFileSync(join(build, 'assets', name), content);
    }

    const manifestPath = join(build, 'manifest.json');
    writeFileSync(manifestPath, JSON.stringify(manifest));

    return {
        root,
        buildDirectory: build,
        manifestPath,
        outputPath: join(build, 'counter-release.json'),
    };
}

function baseManifest(): Record<string, any> {
    return {
        'resources/counter/main.ts': {
            file: 'assets/main-aaa.js',
            isEntry: true,
            css: ['assets/main-aaa.css'],
            imports: ['_shared-aaa.js'],
        },
        'resources/counter/counter.css': {
            file: 'assets/counter-aaa.css',
            isEntry: true,
        },
        '_shared-aaa.js': {
            file: 'assets/shared-aaa.js',
        },
        'resources/css/public.css': {
            file: 'assets/public-aaa.css',
            isEntry: true,
        },
        'resources/filament/admin.js': {
            file: 'assets/admin-aaa.js',
        },
    };
}

function baseFiles(): Record<string, string> {
    return {
        'main-aaa.js': 'console.log("main");',
        'main-aaa.css': '.main{}',
        'counter-aaa.css': '.counter{}',
        'shared-aaa.js': 'export {};',
        'public-aaa.css': '.public{}',
        'admin-aaa.js': 'admin();',
    };
}
