// @vitest-environment jsdom
import { describe, expect, it } from 'vitest';
import { createInitialState } from '../../resources/counter/types';
import { renderQueue } from '../../resources/counter/views/queue';

describe('queue connection feedback', () => {
    it('does not claim to be connected or repeat the warning for an empty offline branch', () => {
        const state = createInitialState();
        state.offline = true;
        state.bootstrap = { recent: [], statuses: [], cursor: '0' } as unknown as NonNullable<typeof state.bootstrap>;
        document.body.innerHTML = renderQueue(state);
        expect(document.body.textContent).toContain('Working offline');
        expect(document.body.textContent).not.toContain('Connected');
        expect(document.querySelectorAll('[data-offline-banner]')).toHaveLength(1);
    });
    it('shows expired authentication before connection status', () => {
        const state = createInitialState();
        state.authPaused = true;
        state.bootstrap = { recent: [], statuses: [], cursor: '0' } as unknown as NonNullable<typeof state.bootstrap>;
        document.body.innerHTML = renderQueue(state);
        expect(document.body.textContent).toContain('Sign-in needed');
        expect(document.body.textContent).not.toContain('Connected');
    });
    it('derives overview counts only from the actual cached working set', () => {
        const state = createInitialState();
        state.bootstrap = { recent: [
            { repair_id: 'a', reference: 'RS-1', device_summary: 'Phone', status: 'ready', version: 1, updated_at: '2026-11-14T12:00:00Z' },
            { repair_id: 'b', reference: 'LOCAL-2', device_summary: 'Laptop', status: 'received', version: 1, pending: true, updated_at: '2026-11-14T12:00:00Z' },
            { repair_id: 'c', reference: 'RS-3', device_summary: 'Phone', status: 'testing', version: 3, updated_at: '2026-11-14T12:00:00Z' },
            { repair_id: 'd', reference: 'RS-4', device_summary: 'Phone', status: 'ready', version: 3, pending: true, updated_at: '2026-11-14T12:00:00Z' },
        ], statuses: [], cursor: '3' } as unknown as NonNullable<typeof state.bootstrap>;
        document.body.innerHTML = renderQueue(state);
        expect([...document.querySelectorAll('.overview-card > strong')].map((node) => node.textContent)).toEqual(['04', '01', '02']);
        expect(document.querySelectorAll('[data-queue-row]')).toHaveLength(4);
        expect(document.body.textContent).toContain('working set');
        expect(document.querySelector('[data-pending="1"] .repair-open.is-pending')).not.toBeNull();
    });

    it('shows technician-appropriate empty-branch copy instead of an intake prompt', () => {
        const state = createInitialState();
        state.scope = {
            shop: { id: 's1', slug: 'alpha', name: 'Alpha', role: 'technician', branches: [{ id: 'b1', name: 'Main' }] },
            branch: { id: 'b1', name: 'Main' },
        };
        state.shops = [state.scope.shop];
        state.bootstrap = { recent: [], statuses: [], cursor: '0' } as unknown as NonNullable<typeof state.bootstrap>;
        document.body.innerHTML = renderQueue(state);
        expect(document.body.textContent).toContain('Use Technician desk');
        expect(document.body.textContent).not.toContain('Start a new intake');
    });

});
