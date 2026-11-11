import type { UpdateCoordinatorPort } from './tabs';

const RELEASE_URL = '/counter/release.json';
const ACTIVE_POINTER_URL = '/counter/active-release.json';
const META_CACHE = 'repair-smart-counter-meta-v1';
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
    assets?: unknown;
}

interface WorkerReply {
    type?: string;
    release?: string;
    code?: string;
}

export interface ReleaseDiscoveryOptions {
    enabled?: boolean;
    now?: () => number;
    fetchImpl?: typeof fetch;
    prepareForUpdate?: () => Promise<void>;
    resumeAfterUpdateFailure?: () => void;
    reload?: () => void;
    coordinator?: UpdateCoordinatorPort;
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
        const meta = await caches.open(META_CACHE);
        const pointer = await meta.match(ACTIVE_POINTER_URL);

        if (! pointer) {
            return null;
        }

        const data = await pointer.clone().json() as ReleaseResponse;

        return typeof data.release === 'string' ? data.release : null;
    } catch {
        return null;
    }
}

function deferralMessage(result: { busy: string[]; unresponsive: string[] }): string {
    if (result.busy.length > 0) {
        return 'Another counter tab is busy with unsaved work. Finish or close it and retry the update.';
    }

    return 'Another counter tab did not respond. Close or reload it and retry the update.';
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
    const accept = root.querySelector<HTMLButtonElement>('[data-update-accept]');
    const dismiss = root.querySelector<HTMLButtonElement>('[data-update-dismiss]');

    if (! container || ! status || ! accept || ! dismiss) {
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
    let updating = false;
    let currentRelease: string | null = null;
    let pendingDescriptor: ReleaseResponse | null = null;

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
            pendingDescriptor = data;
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

    const waitForController = (): Promise<ServiceWorker | null> => {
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
    };

    const requestWorker = (worker: ServiceWorker, payload: object): Promise<WorkerReply | null> => {
        return new Promise((resolve) => {
            const channel = new MessageChannel();
            const timeout = window.setTimeout(() => resolve(null), 60_000);

            channel.port1.onmessage = (event: MessageEvent<WorkerReply>) => {
                window.clearTimeout(timeout);
                resolve(event.data);
            };

            worker.postMessage(payload, [channel.port2]);
        });
    };

    const onAccept = (): void => {
        if (! pendingDescriptor || currentRelease === null || updating) {
            return;
        }

        updating = true;
        accept.disabled = true;
        dismiss.disabled = true;
        status.textContent = 'Preparing update…';

        void (async () => {
            try {
                if (! options.prepareForUpdate) {
                    throw new Error('Update preparation is unavailable.');
                }

                await options.prepareForUpdate();

                status.textContent = 'Checking other counter tabs…';

                const beforeStaging = options.coordinator
                    ? await options.coordinator.requestQuiescence()
                    : { safe: true, busy: [], unresponsive: [] };

                if (! beforeStaging.safe) {
                    throw new Error(deferralMessage(beforeStaging));
                }

                const worker = await waitForController();

                if (! worker) {
                    throw new Error('The counter worker is unavailable.');
                }

                const staged = await requestWorker(worker, {
                    type: 'STAGE_UPDATE',
                    descriptor: pendingDescriptor,
                });

                if (staged?.type !== 'UPDATE_STAGED') {
                    throw new Error('The update could not be staged.');
                }

                options.coordinator?.announceStaged(currentRelease);
                status.textContent = 'Waiting for counter tabs to acknowledge…';

                const beforeActivation = options.coordinator
                    ? await options.coordinator.requestQuiescence()
                    : { safe: true, busy: [], unresponsive: [] };

                if (! beforeActivation.safe) {
                    throw new Error(deferralMessage(beforeActivation));
                }

                status.textContent = 'Activating update…';

                const activated = await requestWorker(worker, {
                    type: 'ACTIVATE_UPDATE',
                    release: currentRelease,
                });

                if (activated?.type !== 'UPDATE_ACTIVATED') {
                    throw new Error('The update could not be activated.');
                }

                options.coordinator?.announceActivated(currentRelease);

                if (options.reload) {
                    options.reload();
                } else {
                    window.location.reload();
                }
            } catch (error) {
                updating = false;
                accept.disabled = false;
                dismiss.disabled = false;
                options.resumeAfterUpdateFailure?.();
                container.hidden = false;
                status.textContent = error instanceof Error && error.message.startsWith('Another counter tab')
                    ? `${error.message} Your current version is unchanged.`
                    : 'The update could not be prepared. Your current version is unchanged.';
            }
        })();
    };

    document.addEventListener('visibilitychange', onVisible);
    window.addEventListener('focus', onFocus);
    window.addEventListener('online', onOnline);
    accept.addEventListener('click', onAccept);
    dismiss.addEventListener('click', onDismiss);

    await check();

    return () => {
        document.removeEventListener('visibilitychange', onVisible);
        window.removeEventListener('focus', onFocus);
        window.removeEventListener('online', onOnline);
        accept.removeEventListener('click', onAccept);
        dismiss.removeEventListener('click', onDismiss);
    };
}
