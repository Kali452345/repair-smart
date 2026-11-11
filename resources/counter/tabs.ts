export type TabMessageType =
    | 'tab-hello'
    | 'tab-bye'
    | 'tab-state-request'
    | 'tab-state'
    | 'update-staged'
    | 'update-activated';

export interface TabMessage {
    type: TabMessageType;
    tabId: string;
    requestId?: string;
    release?: string;
    busy?: boolean;
    busyReason?: string | null;
}

export interface TabTransport {
    post(message: TabMessage): void;
    subscribe(handler: (message: TabMessage) => void): () => void;
    close(): void;
}

export interface TabState {
    tabId: string;
    busy: boolean;
    busyReason: string | null;
}

export interface QuiescenceResult {
    safe: boolean;
    busy: string[];
    unresponsive: string[];
}

export interface UpdateCoordinatorPort {
    requestQuiescence(timeoutMs?: number): Promise<QuiescenceResult>;
    announceStaged(release: string): void;
    announceActivated(release: string): void;
}

export interface UpdateCoordinatorOptions {
    tabId?: string;
    transport: TabTransport;
    isBusy: () => { busy: boolean; busyReason?: string | null };
    onActivated?: (release: string) => void;
    onStaged?: (release: string) => void;
}

const CHANNEL_NAME = 'repair-smart-counter-tabs';
const STORAGE_KEY = 'repair-smart.counter.tab-bus';

function makeTabId(): string {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }

    return `tab-${Date.now()}-${Math.random().toString(36).slice(2)}`;
}

/**
 * BroadcastChannel in current browsers, with a storage-event fallback for
 * browsers that do not expose it. Returns null when neither exists; updates
 * then proceed without cross-tab coordination.
 */
export function createTabTransport(): TabTransport | null {
    if (typeof BroadcastChannel !== 'undefined') {
        const channel = new BroadcastChannel(CHANNEL_NAME);

        return {
            post: (message) => channel.postMessage(message),
            subscribe: (handler) => {
                const listener = (event: MessageEvent<TabMessage>): void => handler(event.data);
                channel.addEventListener('message', listener);

                return () => channel.removeEventListener('message', listener);
            },
            close: () => channel.close(),
        };
    }

    if (typeof window === 'undefined' || typeof window.localStorage === 'undefined') {
        return null;
    }

    return {
        post: (message) => {
            try {
                window.localStorage.setItem(STORAGE_KEY, JSON.stringify({
                    message,
                    nonce: makeTabId(),
                }));
            } catch {
                // Coordination is best-effort.
            }
        },
        subscribe: (handler) => {
            const listener = (event: StorageEvent): void => {
                if (event.key !== STORAGE_KEY || ! event.newValue) {
                    return;
                }

                try {
                    const payload = JSON.parse(event.newValue) as { message?: TabMessage };

                    if (payload.message && typeof payload.message.type === 'string') {
                        handler(payload.message);
                    }
                } catch {
                    // Ignore malformed cross-tab messages.
                }
            };

            window.addEventListener('storage', listener);

            return () => window.removeEventListener('storage', listener);
        },
        close: () => {},
    };
}

/**
 * Coordinate update activation across counter tabs. Before staging and before
 * the pointer switch, every known tab must positively acknowledge that it is
 * idle. A busy or unresponsive tab defers the update; a closed tab does not.
 */
export class UpdateCoordinator implements UpdateCoordinatorPort {
    public readonly tabId: string;

    private readonly known = new Set<string>();

    private readonly pending = new Map<string, {
        targets: Set<string>;
        states: Map<string, TabState>;
        resolve: (result: QuiescenceResult) => void;
        timer: ReturnType<typeof setTimeout>;
    }>();

    private unsubscribe: (() => void) | null = null;

    private started = false;

    public constructor(
        private readonly options: UpdateCoordinatorOptions,
    ) {
        this.tabId = options.tabId ?? makeTabId();
    }

    public start(): void {
        if (this.started) {
            return;
        }

        this.started = true;
        this.unsubscribe = this.options.transport.subscribe((message) => this.receive(message));
        this.post({ type: 'tab-hello' });

        if (typeof window !== 'undefined') {
            window.addEventListener('pagehide', this.bye);
        }
    }

    public stop(): void {
        if (! this.started) {
            return;
        }

        this.started = false;
        this.post({ type: 'tab-bye' });
        this.unsubscribe?.();
        this.unsubscribe = null;

        if (typeof window !== 'undefined') {
            window.removeEventListener('pagehide', this.bye);
        }

        for (const request of this.pending.values()) {
            clearTimeout(request.timer);
            request.resolve({ safe: true, busy: [], unresponsive: [] });
        }

        this.pending.clear();
        this.known.clear();
        this.options.transport.close();
    }

    public async requestQuiescence(timeoutMs = 1500): Promise<QuiescenceResult> {
        const targets = [...this.known];

        if (targets.length === 0) {
            return { safe: true, busy: [], unresponsive: [] };
        }

        const requestId = makeTabId();

        return new Promise<QuiescenceResult>((resolve) => {
            const timer = setTimeout(() => {
                const request = this.pending.get(requestId);

                if (! request) {
                    return;
                }

                this.pending.delete(requestId);
                resolve(this.resultFor(request, [...request.targets]));
            }, timeoutMs);

            this.pending.set(requestId, {
                targets: new Set(targets),
                states: new Map(),
                resolve,
                timer,
            });

            this.post({ type: 'tab-state-request', requestId });
        });
    }

    public announceStaged(release: string): void {
        this.post({ type: 'update-staged', release });
    }

    public announceActivated(release: string): void {
        this.post({ type: 'update-activated', release });
    }

    private readonly bye = (): void => {
        this.post({ type: 'tab-bye' });
    };

    private post(message: Omit<TabMessage, 'tabId'>): void {
        this.options.transport.post({ ...message, tabId: this.tabId });
    }

    private receive(message: TabMessage): void {
        if (! message || typeof message.tabId !== 'string' || message.tabId === this.tabId) {
            return;
        }

        switch (message.type) {
            case 'tab-hello':
                this.known.add(message.tabId);
                this.post({ type: 'tab-state' });

                return;

            case 'tab-bye':
                this.known.delete(message.tabId);
                this.markGone(message.tabId);

                return;

            case 'tab-state-request':
                this.known.add(message.tabId);
                this.replyWithState(message.requestId);

                return;

            case 'tab-state':
                this.known.add(message.tabId);
                this.recordState(message);

                return;

            case 'update-staged':
                if (message.release) {
                    this.options.onStaged?.(message.release);
                }

                return;

            case 'update-activated':
                if (message.release) {
                    this.options.onActivated?.(message.release);
                }

                return;
        }
    }

    private replyWithState(requestId?: string): void {
        const state = this.options.isBusy();

        this.options.transport.post({
            type: 'tab-state',
            tabId: this.tabId,
            requestId,
            busy: state.busy,
            busyReason: state.busyReason ?? null,
        });
    }

    private recordState(message: TabMessage): void {
        if (typeof message.requestId !== 'string' || ! this.pending.has(message.requestId)) {
            return;
        }

        const request = this.pending.get(message.requestId)!;

        if (! request.targets.has(message.tabId)) {
            return;
        }

        request.states.set(message.tabId, {
            tabId: message.tabId,
            busy: message.busy === true,
            busyReason: typeof message.busyReason === 'string' ? message.busyReason : null,
        });

        if (request.states.size >= request.targets.size) {
            this.pending.delete(message.requestId);
            clearTimeout(request.timer);
            request.resolve(this.resultFor(request, [...request.targets]));
        }
    }

    private markGone(tabId: string): void {
        for (const [requestId, request] of this.pending) {
            if (! request.targets.has(tabId)) {
                continue;
            }

            request.targets.delete(tabId);
            request.states.delete(tabId);

            if (request.targets.size === 0 || request.states.size >= request.targets.size) {
                this.pending.delete(requestId);
                clearTimeout(request.timer);
                request.resolve(this.resultFor(request, [...request.targets]));
            }
        }
    }

    private resultFor(
        request: { states: Map<string, TabState> },
        targets: string[],
    ): QuiescenceResult {
        const busy = [...request.states.values()]
            .filter((state) => state.busy)
            .map((state) => state.busyReason ? `${state.tabId}: ${state.busyReason}` : state.tabId);
        const unresponsive = targets.filter((tabId) => ! request.states.has(tabId));

        return {
            safe: busy.length === 0 && unresponsive.length === 0,
            busy,
            unresponsive,
        };
    }
}
