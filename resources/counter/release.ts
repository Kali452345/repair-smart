const RELEASE_URL = '/counter/release.json';
const ACTIVE_DESCRIPTOR_URL = '/build/counter-release.json';
const STORAGE_KEY = 'repair-smart.counter.release-check';
const CHECK_INTERVAL_MS = 30 * 60 * 1000;

interface StoredReleaseCheck {
    checkedAt?: number;
    etag?: string;
    lastModified?: string;
    promptedRelease?: string;
    dismissedRelease?: string;
}

interface ReleaseResponse {
    release?: unknown;
}

export interface ReleaseDiscoveryOptions {
    enabled?: boolean;
    now?: () => number;
    fetchImpl?: typeof fetch;
}

function readState(): StoredReleaseCheck {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);

        return raw ? JSON.parse(raw) as StoredReleaseCheck : {};
    } catch {
        return {};
    }
}

function writeState(state: StoredReleaseCheck): void {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch {
        // Release checks remain best-effort when storage is unavailable.
    }
}

async function activeRelease(): Promise<string | null> {
    if (typeof caches === 'undefined') {
        return null;
    }

    try {
        const descriptor = await caches.match(ACTIVE_DESCRIPTOR_URL);

        if (! descriptor) {
            return null;
        }

        const data = await descriptor.clone().json() as ReleaseResponse;

        return typeof data.release === 'string' ? data.release : null;
    } catch {
        return null;
    }
}

/**
 * Check the public release descriptor at startup/foreground with a cooldown.
 * A newer release shows one dismissible banner; it never switches the active
 * caches or worker. F10-06 owns staging and activation.
 */
export async function initReleaseDiscovery(
    root: ParentNode = document,
    options: ReleaseDiscoveryOptions = {},
): Promise<() => void> {
    const container = root.querySelector<HTMLElement>('[data-counter-update]');
    const status = root.querySelector<HTMLElement>('[data-update-status]');
    const dismiss = root.querySelector<HTMLButtonElement>('[data-update-dismiss]');

    if (! container || ! status || ! dismiss) {
        return () => {};
    }

    const enabled = options.enabled ?? import.meta.env.PROD;

    if (! enabled) {
        container.hidden = true;

        return () => {};
    }

    const now = options.now ?? Date.now;
    const fetchImpl = options.fetchImpl ?? fetch;
    let running = false;
    let currentRelease: string | null = null;

    const check = async (): Promise<void> => {
        if (running || ! navigator.onLine) {
            return;
        }

        running = true;

        try {
            const state = readState();
            const checkedAt = now();

            if (state.checkedAt !== undefined && checkedAt - state.checkedAt < CHECK_INTERVAL_MS) {
                return;
            }

            const headers: Record<string, string> = {};

            if (state.etag) {
                headers['If-None-Match'] = state.etag;
            }

            if (state.lastModified) {
                headers['If-Modified-Since'] = state.lastModified;
            }

            const response = await fetchImpl(RELEASE_URL, {
                headers,
                cache: 'no-store',
                credentials: 'same-origin',
            });

            if (response.status === 304) {
                writeState({ ...state, checkedAt });

                return;
            }

            if (! response.ok) {
                return;
            }

            const data = await response.json() as ReleaseResponse;

            if (typeof data.release !== 'string') {
                return;
            }

            const nextState: StoredReleaseCheck = {
                ...state,
                checkedAt,
                etag: response.headers.get('etag') ?? state.etag,
                lastModified: response.headers.get('last-modified') ?? state.lastModified,
            };

            writeState(nextState);

            const active = await activeRelease();

            if (! active || active === data.release) {
                container.hidden = true;

                return;
            }

            if (nextState.promptedRelease === data.release || nextState.dismissedRelease === data.release) {
                container.hidden = true;

                return;
            }

            currentRelease = data.release;
            container.hidden = false;
            status.textContent = 'A new counter version is available. It will install after you finish current work.';
            writeState({ ...nextState, promptedRelease: data.release });
        } catch {
            // Stay quiet; the active app remains usable.
        } finally {
            running = false;
        }
    };

    const onVisible = (): void => {
        if (document.visibilityState === 'visible') {
            void check();
        }
    };
    const onFocus = (): void => {
        void check();
    };
    const onOnline = (): void => {
        void check();
    };
    const onDismiss = (): void => {
        if (currentRelease !== null) {
            writeState({ ...readState(), dismissedRelease: currentRelease });
        }

        container.hidden = true;
    };

    document.addEventListener('visibilitychange', onVisible);
    window.addEventListener('focus', onFocus);
    window.addEventListener('online', onOnline);
    dismiss.addEventListener('click', onDismiss);

    await check();

    return () => {
        document.removeEventListener('visibilitychange', onVisible);
        window.removeEventListener('focus', onFocus);
        window.removeEventListener('online', onOnline);
        dismiss.removeEventListener('click', onDismiss);
    };
}
