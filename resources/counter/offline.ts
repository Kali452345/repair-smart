import { registerCounterServiceWorker } from './pwa';

const SHELL_CACHE = 'repair-smart-counter-shell-v1';
const ASSET_CACHE = 'repair-smart-counter-assets-v1';
const META_CACHE = 'repair-smart-counter-meta-v1';
const RELEASE_URL = '/build/counter-release.json';
const SHELL_URL = '/counter';
const STORAGE_WARNING_BYTES = 5 * 1024 * 1024;

type StatusTone = 'muted' | 'ready' | 'warning' | 'error';

export interface OfflineReadinessOptions {
    enabled?: boolean;
    forceRegistration?: boolean;
}

interface ReleaseDescriptor {
    assets?: Array<{ url?: unknown }>;
}

interface CacheLike {
    match(request: string): Promise<unknown>;
}

interface CacheStorageLike {
    open(name: string): Promise<CacheLike>;
}

export function shouldWarnAboutStorage(estimate: StorageEstimate | null): boolean {
    if (! estimate?.quota || estimate.usage === undefined) {
        return false;
    }

    return estimate.quota - estimate.usage < STORAGE_WARNING_BYTES
        || estimate.usage / estimate.quota > 0.9;
}

async function cacheReady(cacheStorage: CacheStorageLike): Promise<boolean> {
    const shell = await cacheStorage.open(SHELL_CACHE);

    if (! await shell.match(SHELL_URL)) {
        return false;
    }

    const meta = await cacheStorage.open(META_CACHE);
    const descriptorResponse = await meta.match(RELEASE_URL) as Response | undefined;

    if (! descriptorResponse) {
        return false;
    }

    let descriptor: ReleaseDescriptor;

    try {
        descriptor = await descriptorResponse.clone().json() as ReleaseDescriptor;
    } catch {
        return false;
    }

    if (! Array.isArray(descriptor.assets) || descriptor.assets.length === 0) {
        return false;
    }

    const assets = await cacheStorage.open(ASSET_CACHE);

    for (const asset of descriptor.assets) {
        if (typeof asset.url !== 'string' || ! await assets.match(asset.url)) {
            return false;
        }
    }

    return true;
}

function waitForController(): Promise<ServiceWorker | null> {
    if (navigator.serviceWorker.controller) {
        return Promise.resolve(navigator.serviceWorker.controller);
    }

    return new Promise((resolve) => {
        const timeout = window.setTimeout(() => {
            navigator.serviceWorker.removeEventListener('controllerchange', onChange);
            resolve(null);
        }, 15_000);
        const onChange = (): void => {
            const controller = navigator.serviceWorker.controller;

            if (controller) {
                window.clearTimeout(timeout);
                navigator.serviceWorker.removeEventListener('controllerchange', onChange);
                resolve(controller);
            }
        };

        navigator.serviceWorker.addEventListener('controllerchange', onChange);
    });
}

function retryWorkerCache(worker: ServiceWorker): Promise<boolean> {
    return new Promise((resolve) => {
        const channel = new MessageChannel();
        const timeout = window.setTimeout(() => resolve(false), 20_000);

        channel.port1.onmessage = (event: MessageEvent<{ type?: string }>) => {
            window.clearTimeout(timeout);
            resolve(event.data?.type === 'CACHE_READY');
        };

        worker.postMessage({ type: 'RETRY_CACHE' }, [channel.port2]);
    });
}

/**
 * Show shell-level offline progress/retry/storage feedback. This runs
 * independently of staff authentication and branch bootstrap.
 */
export async function initOfflineReadiness(
    root: ParentNode = document,
    options: OfflineReadinessOptions = {},
): Promise<() => void> {
    const container = root.querySelector<HTMLElement>('[data-counter-offline]');
    const status = root.querySelector<HTMLElement>('[data-offline-status]');
    const retry = root.querySelector<HTMLButtonElement>('[data-offline-retry]');

    if (! container || ! status || ! retry) {
        return () => {};
    }

    const enabled = options.enabled ?? import.meta.env.PROD;

    if (! enabled) {
        container.hidden = true;

        return () => {};
    }

    container.hidden = false;

    let disposed = false;
    let running = false;

    const setStatus = (text: string, tone: StatusTone): void => {
        status.textContent = text;
        status.className = tone === 'ready'
            ? 'text-xs font-medium text-teal-700'
            : tone === 'warning'
                ? 'text-xs font-medium text-amber-800'
                : tone === 'error'
                    ? 'text-xs font-medium text-red-800'
                    : 'text-xs text-stone-600';
    };

    const finishReady = async (): Promise<void> => {
        const estimate = typeof navigator.storage?.estimate === 'function'
            ? await navigator.storage.estimate().catch(() => null)
            : null;

        if (shouldWarnAboutStorage(estimate)) {
            setStatus('Offline ready · storage nearly full', 'warning');
        } else {
            setStatus('Offline ready', 'ready');
        }

        retry.hidden = true;
    };

    const check = async (): Promise<void> => {
        if (disposed || running) {
            return;
        }

        running = true;
        retry.hidden = true;
        setStatus('Preparing offline…', 'muted');

        try {
            const registration = await registerCounterServiceWorker(options.forceRegistration ?? false);

            if (! registration) {
                setStatus('Offline setup is unavailable in this browser.', 'error');

                return;
            }

            await navigator.serviceWorker.ready;

            if (typeof caches === 'undefined') {
                setStatus('Offline storage is unavailable in this browser.', 'error');

                return;
            }

            const cacheStorage = caches as unknown as CacheStorageLike;

            if (await cacheReady(cacheStorage)) {
                await finishReady();

                return;
            }

            setStatus('Caching counter files…', 'muted');

            const worker = await waitForController();

            if (! worker || ! await retryWorkerCache(worker) || ! await cacheReady(cacheStorage)) {
                setStatus('Offline setup is incomplete. Retry when online.', 'error');
                retry.hidden = false;

                return;
            }

            await finishReady();
        } catch {
            if (! disposed) {
                setStatus('Offline setup is incomplete. Retry when online.', 'error');
                retry.hidden = false;
            }
        } finally {
            running = false;
        }
    };

    const onOnline = (): void => {
        void check();
    };
    const onControllerChange = (): void => {
        void check();
    };
    const onRetry = (): void => {
        void check();
    };

    window.addEventListener('online', onOnline);
    navigator.serviceWorker?.addEventListener('controllerchange', onControllerChange);
    retry.addEventListener('click', onRetry);

    await check();

    return () => {
        disposed = true;
        window.removeEventListener('online', onOnline);
        navigator.serviceWorker?.removeEventListener('controllerchange', onControllerChange);
        retry.removeEventListener('click', onRetry);
    };
}
