// @vitest-environment jsdom
import { afterEach, describe, expect, it, vi } from 'vitest';
import { CounterApiError } from '../../resources/counter/api';
import { attachFinancePanel, type FinanceResponse } from '../../resources/counter/finance';
import { bindRepairUnlock, repairUnlockHtml } from '../../resources/counter/repair-unlock';
import { createInitialState, type CounterState, type RepairDetail } from '../../resources/counter/types';
import { renderDetail } from '../../resources/counter/views/detail';

function sampleDetail(overrides: Partial<RepairDetail> = {}): RepairDetail {
    return {
        id: 'repair-1',
        reference: 'RS-000042',
        branch_id: 'branch-1',
        version: 3,
        status_key: 'in_progress',
        status_label: 'In Progress',
        device_summary: 'Samsung Galaxy A15',
        device: { type: 'phone', make: 'Samsung', model: 'Galaxy A15', model_code: 'SM-A155F', lock_state: 'locked' },
        customer: { name: 'Ama Mensah', phone: '+233240000001' },
        complaint: 'Screen flickers',
        condition_note: 'Light scratches on back',
        sms_opt_in: true,
        allowed_transitions: ['ready', 'collected', 'unrepairable'],
        latest_event: { label: 'In Progress', version: 3, at: '2026-11-21T10:00:00Z' },
        history: [{ label: 'In Progress', version: 3, at: '2026-11-21T10:00:00Z' }],
        unlock: { kind: 'pin', expires_at: '2026-12-21T10:00:00Z' },
        updated_at: '2026-11-21T10:00:00Z',
        ...overrides,
    };
}

function sampleState(detailOverrides: Partial<RepairDetail> = {}): CounterState {
    return {
        ...createInitialState(),
        status: 'ready',
        scope: {
            shop: { id: 'shop-1', slug: 'profix', name: 'ProFix Tech', role: 'owner', branches: [{ id: 'branch-1', name: 'Accra Central' }] },
            branch: { id: 'branch-1', name: 'Accra Central' },
        },
        bootstrap: {
            shop: { id: 'shop-1', slug: 'profix', name: 'ProFix Tech' },
            branch: { id: 'branch-1', name: 'Accra Central' },
            settings_revision: 1,
            cursor: '1',
            recent: [],
            statuses: [
                { key: 'in_progress', staff_label: 'In Progress', public_label: 'In repair', sort_order: 3 },
                { key: 'ready', staff_label: 'Ready for collection', public_label: 'Ready', sort_order: 4 },
                { key: 'collected', staff_label: 'Collected', public_label: 'Collected', sort_order: 5 },
                { key: 'unrepairable', staff_label: 'Unrepairable', public_label: 'Unrepairable', sort_order: 6 },
            ],
            server_time: '2026-11-21T10:00:00Z',
            lease_expires_at: '2026-11-22T10:00:00Z',
        },
        detail: sampleDetail(detailOverrides),
        shareUrl: 'https://repair.example/s/profix/t/token123',
    };
}

afterEach(() => {
    vi.useRealTimers();
    vi.restoreAllMocks();
});

describe('detail, handoff, finance and unlock improvements', () => {
    it('renders accessible tabs, distinct transition styles, long complaint toggle, tracking label, and branch handoff fallback', () => {
        const longComplaint = 'Device shuts down randomly whenever battery drops below 40 percent and also heats up near charging IC.';
        document.body.innerHTML = renderDetail(sampleState({ complaint: longComplaint }));

        const workTab = document.querySelector<HTMLButtonElement>('[data-job-section="work"]')!;
        expect(workTab.hasAttribute('aria-label')).toBe(false);
        expect(workTab.querySelector('.job-section-short')?.hasAttribute('aria-hidden')).toBe(false);
        expect(workTab.textContent).toContain('Device & notes');
        expect(workTab.textContent).toContain('Notes');

        expect(document.querySelector('[data-counter-transition="ready"]')?.className).toContain('#d9f18c');
        expect(document.querySelector('[data-counter-transition="collected"]')?.className).toContain('bg-stone-900');
        expect(document.querySelector('[data-counter-transition="unrepairable"]')?.className).toContain('text-red-900');
        expect(document.body.textContent).toContain('Marking as Collected closes quote changes');
        expect(document.body.textContent).toContain('Read full complaint');

        const shareLink = document.querySelector<HTMLAnchorElement>('[data-detail-share] a');
        expect(shareLink?.textContent).toBe('Open tracking page');

        const handoff = document.querySelector('[data-repair-handoff]')!;
        expect(handoff.textContent).toContain('Accra Central');
        expect(handoff.textContent).toContain('No printer?');
    });

    it('reports quote amount and balance, warns on revising accepted quotes, and hides MoMo ref on reset', async () => {
        const panel = document.createElement('section');
        document.body.appendChild(panel);

        const fixture: FinanceResponse = {
            quote: {
                id: 'q-1',
                revision: 1,
                amount: 50000,
                scope: 'Replace screen',
                state: 'accepted',
                decided_at: '2026-11-21T09:00:00Z',
                response_note: null,
                source: 'customer',
            },
            closed: false,
            approved: 50000,
            received: 20000,
            outstanding: 30000,
            credit: 0,
            payments: [{ id: 'pay-1', amount: 20000, method: 'momo', created_at: '2026-11-21T09:30:00Z', reverses_id: null }],
            link: 'https://repair.example/s/profix/q/quote123',
            sms: { body: 'Quote GHS 500.00', enabled: false, eligible: true, state: null, reason: null },
            can_reverse: true,
        };

        const requests: Array<Record<string, unknown> | undefined> = [];
        const quoteStates: string[] = [];

        attachFinancePanel(panel, {
            repairId: 'repair-1',
            offline: false,
            request: async (body) => {
                requests.push(body);
                return fixture;
            },
            onPublished: () => {},
            onQuoteState: (label) => quoteStates.push(label),
            onOpenRepair: () => {},
        });

        await vi.waitFor(() => expect(panel.querySelector('[data-finance-outstanding]')?.textContent).toContain('300.00'));
        expect(quoteStates.at(-1)).toContain('GHS');
        expect(quoteStates.at(-1)).toContain('500.00');
        expect(quoteStates.at(-1)).toContain('300.00 due');
        expect(panel.querySelector('.finance-message a')?.textContent).toBe('Open quote page');
        expect(panel.textContent).toContain('This quote is already accepted');

        // Selecting MoMo unhides reference; Reset hides and disables it without network churn.
        const paymentForm = panel.querySelector<HTMLFormElement>('[data-finance-form="payment"]')!;
        const method = paymentForm.querySelector<HTMLSelectElement>('select[name="method"]')!;
        const momoField = paymentForm.querySelector<HTMLElement>('[data-momo-reference]')!;
        const momoInput = momoField.querySelector('input')!;
        method.value = 'momo';
        method.dispatchEvent(new Event('change', { bubbles: true }));
        expect(momoField.hidden).toBe(false);
        expect(momoInput.disabled).toBe(false);

        vi.useFakeTimers();
        paymentForm.reset();
        vi.advanceTimersByTime(10);
        expect(momoField.hidden).toBe(true);
        expect(momoInput.disabled).toBe(true);
        expect(momoInput.required).toBe(false);
        expect(requests).toHaveLength(1);

        // Reversing a payment shows receipt amount and method in confirmation.
        const confirmSpy = vi.spyOn(window, 'confirm').mockReturnValue(false);
        panel.querySelector<HTMLButtonElement>('[data-finance-action="reverse"]')!.click();
        expect(confirmSpy).toHaveBeenCalledWith(expect.stringContaining('200.00'));
        expect(confirmSpy).toHaveBeenCalledWith(expect.stringContaining('Mobile Money'));

        // Revising an accepted quote requires confirmation.
        confirmSpy.mockClear();
        const quoteForm = panel.querySelector<HTMLFormElement>('[data-finance-form="quote"]')!;
        quoteForm.querySelector<HTMLInputElement>('[name="amount"]')!.value = '600';
        quoteForm.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        expect(confirmSpy).toHaveBeenCalledWith(expect.stringContaining('Revision 2'));
        expect(requests).toHaveLength(1);
    });

    it('renders offline finance retry messaging cleanly', () => {
        const panel = document.createElement('section');
        document.body.appendChild(panel);
        const states: string[] = [];

        attachFinancePanel(panel, {
            repairId: 'repair-1',
            offline: true,
            request: async () => { throw new Error('Should not run'); },
            onPublished: () => {},
            onQuoteState: (label) => states.push(label),
            onOpenRepair: () => {},
        });

        expect(panel.querySelector('[data-finance-status]')?.textContent).toContain('Reconnect to load or save quotes and payments.');
        expect(panel.querySelector('[data-finance-action="reload"]')).not.toBeNull();
        expect(states).toEqual(['Connect to check quote']);
    });

    it('reveals unlock plaintext in dedicated container, auto-hides after 45s or tab hide, and gates delete behind confirmation', async () => {
        vi.useFakeTimers();
        const root = document.createElement('div');
        root.innerHTML = repairUnlockHtml('pin', false, false, false);
        document.body.appendChild(root);

        const ops: string[] = [];
        bindRepairUnlock(root, {
            request: async (op) => {
                ops.push(op);
                if (op === 'reveal') return { kind: 'pin', unlock_value: '083752' };
                return {};
            },
            isCurrent: () => true,
            changed: async () => {},
        });

        root.querySelector<HTMLButtonElement>('[data-unlock-reveal]')!.click();
        await vi.waitFor(() => expect(root.querySelector<HTMLElement>('[data-unlock-revealed]')?.hidden).toBe(false));

        expect(root.querySelector('[data-unlock-plaintext]')?.textContent).toBe('083752');
        expect(root.querySelector<HTMLInputElement>('[data-unlock-value]')?.value).toBe('083752');
        expect(root.querySelector<HTMLInputElement>('[data-unlock-value]')?.type).toBe('password');

        // Auto-hides after 45 seconds.
        vi.advanceTimersByTime(45_000);
        expect(root.querySelector<HTMLElement>('[data-unlock-revealed]')?.hidden).toBe(true);
        expect(root.querySelector<HTMLInputElement>('[data-unlock-value]')?.value).toBe('');
        expect(root.querySelector('[data-unlock-feedback]')?.textContent).toContain('45 seconds');

        // Auto-hides when tab moves to background.
        root.querySelector<HTMLButtonElement>('[data-unlock-reveal]')!.click();
        await vi.waitFor(() => expect(root.querySelector<HTMLElement>('[data-unlock-revealed]')?.hidden).toBe(false));
        Object.defineProperty(document, 'hidden', { configurable: true, value: true });
        document.dispatchEvent(new Event('visibilitychange'));
        expect(root.querySelector<HTMLElement>('[data-unlock-revealed]')?.hidden).toBe(true);
        Object.defineProperty(document, 'hidden', { configurable: true, value: false });

        // Delete requires confirmation.
        const confirmSpy = vi.spyOn(window, 'confirm').mockReturnValueOnce(false).mockReturnValueOnce(true);
        root.querySelector<HTMLButtonElement>('[data-unlock-delete]')!.click();
        expect(ops).toEqual(['reveal', 'reveal']);
        root.querySelector<HTMLButtonElement>('[data-unlock-delete]')!.click();
        await vi.waitFor(() => expect(root.querySelector('[data-unlock-feedback]')?.textContent).toBe('Unlock details removed.'));
        expect(ops).toEqual(['reveal', 'reveal', 'clear']);
        expect(confirmSpy).toHaveBeenCalledTimes(2);
    });

    it('disables unlock buttons offline and surfaces 422 field errors', async () => {
        const offlineHtml = repairUnlockHtml('pin', false, false, true);
        const offlineRoot = document.createElement('div');
        offlineRoot.innerHTML = offlineHtml;
        expect(offlineRoot.querySelector<HTMLButtonElement>('[data-unlock-reveal]')?.disabled).toBe(true);
        expect(offlineRoot.querySelector('[data-unlock-feedback]')?.textContent).toContain('Reconnect and sign in');

        const root = document.createElement('div');
        root.innerHTML = repairUnlockHtml('pin', false, false, false);
        document.body.appendChild(root);
        bindRepairUnlock(root, {
            request: async () => {
                throw new CounterApiError(422, 'VALIDATION_FAILED', 'Invalid data.', { unlock: ['Unlock details expired.'] });
            },
            isCurrent: () => true,
            changed: async () => {},
        });

        root.querySelector<HTMLButtonElement>('[data-unlock-reveal]')!.click();
        await vi.waitFor(() => expect(root.querySelector('[data-unlock-feedback]')?.textContent).toBe('Unlock details expired.'));
    });
});
