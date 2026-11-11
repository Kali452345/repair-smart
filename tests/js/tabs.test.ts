import { describe, expect, it } from 'vitest';
import {
    UpdateCoordinator,
    type TabMessage,
    type TabTransport,
} from '../../resources/counter/tabs';

class FakeHub {
    private readonly handlers = new Map<string, Set<(message: TabMessage) => void>>();

    public transportFor(tabId: string): TabTransport {
        return {
            post: (message) => {
                for (const [receiver, handlers] of this.handlers) {
                    if (receiver === tabId) {
                        continue;
                    }

                    for (const handler of handlers) {
                        handler(message);
                    }
                }
            },
            subscribe: (handler) => {
                const set = this.handlers.get(tabId) ?? new Set();

                set.add(handler);
                this.handlers.set(tabId, set);

                return () => set.delete(handler);
            },
            close: () => {},
        };
    }

    public inject(message: TabMessage): void {
        for (const handlers of this.handlers.values()) {
            for (const handler of handlers) {
                handler(message);
            }
        }
    }
}

function coordinator(
    hub: FakeHub,
    tabId: string,
    busy = false,
    busyReason: string | null = null,
    activated: string[] = [],
): UpdateCoordinator {
    return new UpdateCoordinator({
        tabId,
        transport: hub.transportFor(tabId),
        isBusy: () => ({ busy, busyReason }),
        onActivated: (release) => activated.push(release),
    });
}

describe('counter tab update coordination', () => {
    it('waits for every known tab to acknowledge as idle', async () => {
        const hub = new FakeHub();
        const a = coordinator(hub, 'tab-a');
        const b = coordinator(hub, 'tab-b');

        a.start();
        b.start();

        const result = await a.requestQuiescence(100);

        expect(result).toEqual({ safe: true, busy: [], unresponsive: [] });

        a.stop();
        b.stop();
    });

    it('defers when another tab reports busy work', async () => {
        const hub = new FakeHub();
        const a = coordinator(hub, 'tab-a');
        const b = coordinator(hub, 'tab-b', true, 'a draft is still saving');

        a.start();
        b.start();

        const result = await a.requestQuiescence(100);

        expect(result.safe).toBe(false);
        expect(result.busy).toEqual(['tab-b: a draft is still saving']);

        a.stop();
        b.stop();
    });

    it('defers when a known tab never answers', async () => {
        const hub = new FakeHub();
        const a = coordinator(hub, 'tab-a');

        a.start();
        hub.inject({ type: 'tab-hello', tabId: 'ghost-tab' });

        const result = await a.requestQuiescence(20);

        expect(result.safe).toBe(false);
        expect(result.unresponsive).toEqual(['ghost-tab']);

        a.stop();
    });

    it('does not defer for a tab that closed cleanly', async () => {
        const hub = new FakeHub();
        const a = coordinator(hub, 'tab-a');

        a.start();
        hub.inject({ type: 'tab-hello', tabId: 'closed-tab' });
        hub.inject({ type: 'tab-bye', tabId: 'closed-tab' });

        const result = await a.requestQuiescence(20);

        expect(result).toEqual({ safe: true, busy: [], unresponsive: [] });

        a.stop();
    });

    it('broadcasts the activated release to other tabs only', async () => {
        const hub = new FakeHub();
        const activated: string[] = [];
        const a = coordinator(hub, 'tab-a', false, null, activated);
        const b = coordinator(hub, 'tab-b', false, null, activated);

        a.start();
        b.start();

        const release = `sha256-${'a'.repeat(64)}`;

        a.announceActivated(release);

        expect(activated).toEqual([release]);

        b.announceStaged(release);

        expect(activated).toEqual([release]);

        a.stop();
        b.stop();
    });

    it('does not include the announcing tab in its own acknowledgement set', async () => {
        const hub = new FakeHub();
        const a = coordinator(hub, 'tab-a', true, 'an update is already in progress');

        a.start();

        const result = await a.requestQuiescence(20);

        expect(result).toEqual({ safe: true, busy: [], unresponsive: [] });

        a.stop();
    });
});
