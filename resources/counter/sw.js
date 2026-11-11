const SHELL_URL = '/counter';
const SHELL_PATH_PREFIX = '/counter/';
const ACTIVE_POINTER_URL = '/counter/active-release.json';
const STAGED_DESCRIPTOR_PREFIX = '/counter/staged-release/';
const ASSET_PREFIX = '/build/assets/';
const ASSETS_CACHE = 'repair-smart-counter-assets-v1';
const META_CACHE = 'repair-smart-counter-meta-v1';
const SHELL_CACHE_PREFIX = 'repair-smart-counter-shell-';

function isAllowedAssetPath(pathname) {
    return /^\/build\/assets\/[A-Za-z0-9._-]+\.(js|css|png|svg|webp|woff2)$/.test(pathname);
}

function validateDescriptor(data) {
    if (! data
        || typeof data !== 'object'
        || typeof data.release !== 'string'
        || ! /^sha256-[a-f0-9]{64}$/.test(data.release)
        || ! Array.isArray(data.assets)) {
        throw new Error('Invalid counter release descriptor.');
    }

    const assets = data.assets.map((asset) => {
        if (! asset || typeof asset.url !== 'string' || typeof asset.sha256 !== 'string' || typeof asset.bytes !== 'number') {
            throw new Error('Invalid counter release asset.');
        }

        const url = new URL(asset.url, self.location.origin);

        if (url.origin !== self.location.origin || ! isAllowedAssetPath(url.pathname) || url.search || url.hash) {
            throw new Error('Disallowed counter release asset URL.');
        }

        if (! /^[a-f0-9]{64}$/.test(asset.sha256) || ! Number.isInteger(asset.bytes) || asset.bytes < 0) {
            throw new Error('Invalid counter release asset metadata.');
        }

        return {
            url: url.pathname,
            sha256: asset.sha256,
            bytes: asset.bytes,
        };
    });

    return { release: data.release, assets };
}

function shellCacheName(release) {
    return `${SHELL_CACHE_PREFIX}${release.replace(/[^A-Za-z0-9_-]/g, '')}`;
}

function stagedDescriptorUrl(release) {
    return `${STAGED_DESCRIPTOR_PREFIX}${release}.json`;
}

function jsonResponse(value) {
    return new Response(JSON.stringify(value), {
        headers: { 'Content-Type': 'application/json' },
    });
}

async function fetchDescriptor(url) {
    const response = await fetch(url, { cache: 'no-store' });

    if (! response.ok) {
        throw new Error(`Counter release descriptor is unavailable: ${url}`);
    }

    return validateDescriptor(await response.json());
}

async function readPointer() {
    const meta = await caches.open(META_CACHE);
    const response = await meta.match(ACTIVE_POINTER_URL);

    if (! response) {
        return null;
    }

    try {
        const pointer = await response.clone().json();

        return pointer
            && typeof pointer.release === 'string'
            && typeof pointer.shell_cache === 'string'
            && Array.isArray(pointer.assets)
            ? pointer
            : null;
    } catch {
        return null;
    }
}

async function writePointer(pointer) {
    const meta = await caches.open(META_CACHE);
    await meta.put(ACTIVE_POINTER_URL, jsonResponse(pointer));
}

async function storeDescriptor(descriptor) {
    const meta = await caches.open(META_CACHE);
    await meta.put(stagedDescriptorUrl(descriptor.release), jsonResponse(descriptor));
}

async function loadStoredDescriptor(release) {
    const meta = await caches.open(META_CACHE);
    const response = await meta.match(stagedDescriptorUrl(release));

    if (! response) {
        return null;
    }

    try {
        return validateDescriptor(await response.clone().json());
    } catch {
        return null;
    }
}

async function digestHex(buffer) {
    const digest = await crypto.subtle.digest('SHA-256', buffer);

    return [...new Uint8Array(digest)]
        .map((byte) => byte.toString(16).padStart(2, '0'))
        .join('');
}

async function cachedAssetValid(cache, asset) {
    const cached = await cache.match(asset.url);

    if (! cached) {
        return false;
    }

    const buffer = await cached.clone().arrayBuffer();

    return buffer.byteLength === asset.bytes && await digestHex(buffer) === asset.sha256;
}

async function stageDescriptor(descriptor, activate) {
    const shellCache = await caches.open(shellCacheName(descriptor.release));
    const assetsCache = await caches.open(ASSETS_CACHE);

    const cachedShell = await shellCache.match(SHELL_URL);

    if (! cachedShell) {
        const shellResponse = await fetch(SHELL_URL, { cache: 'no-store' });

        if (! shellResponse.ok || ! (shellResponse.headers.get('content-type') ?? '').includes('text/html')) {
            throw new Error('Counter shell could not be cached.');
        }

        await shellCache.put(SHELL_URL, shellResponse);
    }

    for (const asset of descriptor.assets) {
        if (await cachedAssetValid(assetsCache, asset)) {
            continue;
        }

        const cached = await assetsCache.match(asset.url);

        if (cached) {
            await assetsCache.delete(asset.url);
        }

        const response = await fetch(asset.url, { cache: 'no-store' });

        if (! response.ok) {
            throw new Error(`Counter asset could not be cached: ${asset.url}`);
        }

        const buffer = await response.clone().arrayBuffer();

        if (buffer.byteLength !== asset.bytes || await digestHex(buffer) !== asset.sha256) {
            throw new Error(`Counter asset verification failed: ${asset.url}`);
        }

        await assetsCache.put(asset.url, response);
    }

    await storeDescriptor(descriptor);

    const current = await readPointer();
    const pointer = {
        release: descriptor.release,
        shell_cache: shellCacheName(descriptor.release),
        assets: descriptor.assets.map((asset) => asset.url),
        previous_release: current?.release ?? null,
        previous_shell_cache: current?.shell_cache ?? null,
    };

    if (activate) {
        await writePointer(pointer);
    }

    return pointer;
}

async function repairActive() {
    const pointer = await readPointer();

    if (! pointer) {
        const descriptor = await fetchDescriptor('/build/counter-release.json');

        return stageDescriptor(descriptor, true);
    }

    const descriptor = await loadStoredDescriptor(pointer.release);

    if (! descriptor) {
        throw new Error('The active counter release descriptor is unavailable.');
    }

    return stageDescriptor(descriptor, true);
}

async function activateUpdate(release) {
    const pointer = await readPointer();

    if (pointer?.release === release) {
        return pointer;
    }

    const descriptor = await loadStoredDescriptor(release);

    if (! descriptor) {
        throw new Error('The staged counter release is unavailable.');
    }

    const shellCache = await caches.open(shellCacheName(release));

    if (! await shellCache.match(SHELL_URL)) {
        throw new Error('The staged counter shell is unavailable.');
    }

    const assetsCache = await caches.open(ASSETS_CACHE);

    for (const asset of descriptor.assets) {
        if (! await cachedAssetValid(assetsCache, asset)) {
            throw new Error(`The staged counter asset is invalid: ${asset.url}`);
        }
    }

    const next = {
        release,
        shell_cache: shellCacheName(release),
        assets: descriptor.assets.map((asset) => asset.url),
        previous_release: pointer?.release ?? null,
        previous_shell_cache: pointer?.shell_cache ?? null,
    };

    await writePointer(next);

    return next;
}

async function handleShell(request, pointer) {
    const cache = await caches.open(pointer.shell_cache);
    const cached = await cache.match(SHELL_URL);

    if (cached) {
        return cached;
    }

    const response = await fetch(request);

    if (response.ok && (response.headers.get('content-type') ?? '').includes('text/html')) {
        await cache.put(SHELL_URL, response.clone());
    }

    return response;
}

async function handleAsset(request, pathname, pointer) {
    if (! pointer.assets.includes(pathname)) {
        return fetch(request);
    }

    const cache = await caches.open(ASSETS_CACHE);
    const cached = await cache.match(pathname);

    if (cached) {
        return cached;
    }

    const response = await fetch(request);

    if (response.ok) {
        await cache.put(pathname, response.clone());
    }

    return response;
}

self.addEventListener('install', (event) => {
    event.waitUntil(repairActive());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('message', (event) => {
    const reply = (payload) => {
        event.ports?.[0]?.postMessage(payload);
        event.source?.postMessage(payload);
    };

    if (event.data?.type === 'RETRY_CACHE') {
        event.waitUntil((async () => {
            try {
                await repairActive();
                reply({ type: 'CACHE_READY' });
            } catch {
                reply({ type: 'CACHE_FAILED' });
            }
        })());

        return;
    }

    if (event.data?.type === 'STAGE_UPDATE') {
        event.waitUntil((async () => {
            try {
                const descriptor = event.data.descriptor
                    ? validateDescriptor(event.data.descriptor)
                    : await fetchDescriptor('/counter/release.json');
                const pointer = await stageDescriptor(descriptor, false);
                reply({ type: 'UPDATE_STAGED', release: pointer.release });
            } catch {
                reply({ type: 'UPDATE_FAILED', code: 'UPDATE_STAGE_FAILED' });
            }
        })());

        return;
    }

    if (event.data?.type === 'ACTIVATE_UPDATE' && typeof event.data.release === 'string') {
        event.waitUntil((async () => {
            try {
                const pointer = await activateUpdate(event.data.release);
                reply({ type: 'UPDATE_ACTIVATED', release: pointer.release });
            } catch {
                reply({ type: 'UPDATE_FAILED', code: 'UPDATE_ACTIVATE_FAILED' });
            }
        })());
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    if (url.pathname === SHELL_URL || url.pathname === SHELL_PATH_PREFIX) {
        event.respondWith((async () => {
            const pointer = await readPointer();

            return pointer ? handleShell(request, pointer) : fetch(request);
        })());

        return;
    }

    if (url.pathname.startsWith(ASSET_PREFIX)) {
        event.respondWith((async () => {
            const pointer = await readPointer();

            return pointer ? handleAsset(request, url.pathname, pointer) : fetch(request);
        })());
    }
});
