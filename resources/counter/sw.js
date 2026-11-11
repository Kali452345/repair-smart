const SHELL_URL = '/counter';
const SHELL_PATH_PREFIX = '/counter/';
const RELEASE_URL = '/build/counter-release.json';
const ASSET_PREFIX = '/build/assets/';
const SHELL_CACHE = 'repair-smart-counter-shell-v1';
const ASSET_CACHE = 'repair-smart-counter-assets-v1';
const META_CACHE = 'repair-smart-counter-meta-v1';

let descriptorPromise = null;

function isAllowedAssetPath(pathname) {
    return /^\/build\/assets\/[A-Za-z0-9._-]+\.(js|css|png|svg|webp|woff2)$/.test(pathname);
}

function validateDescriptor(data) {
    if (! data || typeof data !== 'object' || typeof data.release !== 'string' || ! Array.isArray(data.assets)) {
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

async function loadDescriptor() {
    if (descriptorPromise) {
        return descriptorPromise;
    }

    descriptorPromise = (async () => {
        try {
            const response = await fetch(RELEASE_URL, { cache: 'no-store' });

            if (response.ok) {
                const meta = await caches.open(META_CACHE);
                await meta.put(RELEASE_URL, response.clone());

                return validateDescriptor(await response.json());
            }
        } catch {
            // Fall back to a previously cached descriptor for offline retries.
        }

        const cached = await caches.match(RELEASE_URL);

        if (! cached) {
            throw new Error('Counter release descriptor is unavailable.');
        }

        return validateDescriptor(await cached.json());
    })().catch((error) => {
        descriptorPromise = null;

        throw error;
    });

    return descriptorPromise;
}

async function digestHex(buffer) {
    const digest = await crypto.subtle.digest('SHA-256', buffer);

    return [...new Uint8Array(digest)]
        .map((byte) => byte.toString(16).padStart(2, '0'))
        .join('');
}

async function stageRelease() {
    const descriptor = await loadDescriptor();
    const shellCache = await caches.open(SHELL_CACHE);
    const assetCache = await caches.open(ASSET_CACHE);

    const cachedShell = await shellCache.match(SHELL_URL);

    if (! cachedShell) {
        const shellResponse = await fetch(SHELL_URL, { cache: 'no-store' });

        if (! shellResponse.ok || ! (shellResponse.headers.get('content-type') ?? '').includes('text/html')) {
            throw new Error('Counter shell could not be cached.');
        }

        await shellCache.put(SHELL_URL, shellResponse);
    }

    for (const asset of descriptor.assets) {
        const cached = await assetCache.match(asset.url);

        if (cached) {
            const cachedBuffer = await cached.clone().arrayBuffer();

            if (cachedBuffer.byteLength === asset.bytes && await digestHex(cachedBuffer) === asset.sha256) {
                continue;
            }

            await assetCache.delete(asset.url);
        }

        const response = await fetch(asset.url, { cache: 'no-store' });

        if (! response.ok) {
            throw new Error(`Counter asset could not be cached: ${asset.url}`);
        }

        const buffer = await response.clone().arrayBuffer();

        if (buffer.byteLength !== asset.bytes || await digestHex(buffer) !== asset.sha256) {
            throw new Error(`Counter asset verification failed: ${asset.url}`);
        }

        await assetCache.put(asset.url, response);
    }

    return descriptor;
}

async function handleShell(request) {
    const cache = await caches.open(SHELL_CACHE);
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

async function handleAsset(request, pathname) {
    const descriptor = await loadDescriptor().catch(() => null);
    const allowed = descriptor?.assets.some((asset) => asset.url === pathname) ?? false;

    if (! allowed) {
        return fetch(request);
    }

    const cache = await caches.open(ASSET_CACHE);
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
    event.waitUntil(stageRelease());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('message', (event) => {
    if (event.data?.type !== 'RETRY_CACHE') {
        return;
    }

    const reply = (payload) => {
        event.ports?.[0]?.postMessage(payload);
        event.source?.postMessage(payload);
    };

    event.waitUntil((async () => {
        try {
            await stageRelease();
            reply({ type: 'CACHE_READY' });
        } catch {
            reply({ type: 'CACHE_FAILED' });
        }
    })());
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
        event.respondWith(handleShell(request));

        return;
    }

    if (url.pathname.startsWith(ASSET_PREFIX)) {
        event.respondWith(handleAsset(request, url.pathname));
    }
});
