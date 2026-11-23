// @vitest-environment jsdom

import { beforeEach, describe, expect, it, vi } from 'vitest';
import { CounterController } from '../../resources/counter/app';
import { CounterApiError, type CatalogQuery, type CounterApiPort } from '../../resources/counter/api';
import { CounterStorageError, type CounterStorageScope, type CounterStorePort, type IntakeDraftPayload, type PendingIntakeSummary, type StoredCatalogCache, type StoredCommand, type StoredCounterScope, type StoredCursor, type StoredReceipt, type StoredRepairSummary, type SyncClaim } from '../../resources/counter/storage';
import type { SyncResult, SyncRunnerOptions, SyncRunnerPort } from '../../resources/counter/sync';
import type { CommandReceipt, CounterBootstrap, CounterCatalogResponse, CounterChangesPage, CounterCommandPayload, CounterRepairDetail, CounterSession, IntakeCommandPayload, RepairDetail, RepairStatusChoice, RepairSummary, TrackingLinkResponse } from '../../resources/counter/types';

const statuses: RepairStatusChoice[] = [
    { key: 'received', staff_label: 'Received', public_label: 'Received', sort_order: 10 },
    { key: 'diagnosing', staff_label: 'Under Diagnosis', public_label: 'Under Diagnosis', sort_order: 20 },
    { key: 'in_progress', staff_label: 'In Progress', public_label: 'In Progress', sort_order: 30 },
    { key: 'unrepairable', staff_label: 'Unrepairable', public_label: 'Unrepairable', sort_order: 40 },
];

const recent: RepairSummary[] = [
    {
        repair_id: 'repair-1',
        reference: 'RS-000001',
        device_summary: 'Example Demo 1',
        status: 'received',
        version: 1,
        updated_at: '2026-11-10T12:00:00+00:00',
    },
    {
        repair_id: 'repair-2',
        reference: 'RS-000002',
        device_summary: 'Example Demo 2',
        status: 'diagnosing',
        version: 2,
        updated_at: '2026-11-10T12:05:00+00:00',
    },
];

const session: CounterSession = {
    user: { id: 7, name: 'Multi Shop Desk', is_platform_admin: false },
    csrf_token: 'csrf-token',
    shops: [
        {
            id: 'shop-alpha',
            slug: 'alpha-repairs',
            name: 'Alpha Repairs',
            role: 'front_desk',
            branches: [
                { id: 'branch-alpha-main', name: 'Alpha Main' },
                { id: 'branch-alpha-annex', name: 'Alpha Annex' },
            ],
        },
        {
            id: 'shop-beta',
            slug: 'beta-repairs',
            name: 'Beta Repairs',
            role: 'front_desk',
            branches: [{ id: 'branch-beta-main', name: 'Beta Main' }],
        },
    ],
};

class FakeApi implements CounterApiPort {
    public async lookup() { return { customers: [], repairs: [] }; }
    public logoutCalls = 0;
    public bootstrapCalls: Array<{ shopSlug: string; branchId: string }> = [];
    public repairCalls: Array<{ shopSlug: string; branchId: string; repairId: string }> = [];
    public trackingLinkCalls: Array<{ shopSlug: string; branchId: string; repairId: string }> = [];
    public sessionImpl: () => Promise<CounterSession> = async () => session;
    public catalogCalls = 0;
    public catalogQueries: CatalogQuery[] = [];
    public catalogImpl: () => Promise<CounterCatalogResponse> = async () => ({ data: [], meta: { count: 0, limit: 20 } });
    public bootstrapImpl: (shopSlug: string, branchId: string) => Promise<CounterBootstrap> = async (shopSlug, branchId) => bootstrapFor(shopSlug, branchId);
    public repairImpl: (repairId: string) => Promise<CounterRepairDetail> = async (repairId) => ({
        settings_revision: 1,
        repair: detailFor(repairId),
    });
    public trackingLinkImpl: (repairId: string) => Promise<TrackingLinkResponse> = async (repairId) => ({
        repair_id: repairId,
        url: `https://counter.example/s/alpha-repairs/t/${'a'.repeat(32)}`,
    });

    public async session(): Promise<CounterSession> {
        return this.sessionImpl();
    }

    public async catalog(options: CatalogQuery = {}): Promise<CounterCatalogResponse> {
        this.catalogCalls++;
        this.catalogQueries.push(options);

        return this.catalogImpl();
    }

    public async bootstrap(shopSlug: string, branchId: string): Promise<CounterBootstrap> {
        this.bootstrapCalls.push({ shopSlug, branchId });

        return this.bootstrapImpl(shopSlug, branchId);
    }

    public async repair(shopSlug: string, branchId: string, repairId: string): Promise<CounterRepairDetail> {
        this.repairCalls.push({ shopSlug, branchId, repairId });

        return this.repairImpl(repairId);
    }

    public async trackingLink(shopSlug: string, branchId: string, repairId: string): Promise<TrackingLinkResponse> {
        this.trackingLinkCalls.push({ shopSlug, branchId, repairId });

        return this.trackingLinkImpl(repairId);
    }

    public async changes(shopSlug: string, branchId: string, after: string): Promise<CounterChangesPage> {
        return {
            changes: [],
            next_cursor: after,
            has_more: false,
            settings_revision: 1,
            lease_expires_at: '2099-11-11T12:00:00+00:00',
        };
    }

    public commandCalls: Array<{ shopSlug: string; branchId: string; payload: CounterCommandPayload }> = [];
    public commandImpl: (payload: CounterCommandPayload) => Promise<CommandReceipt> = async (payload) => ({
        op_id: payload.op_id,
        repair_id: payload.repair_id,
        version: payload.type === 'set_status' ? payload.expected_version + 1 : 1,
        reference: 'RS-000099',
        accepted_at: '2026-11-10T12:00:00+00:00',
    });

    public async command(shopSlug: string, branchId: string, payload: CounterCommandPayload): Promise<CommandReceipt> {
        this.commandCalls.push({ shopSlug, branchId, payload });

        return this.commandImpl(payload);
    }

    public async logout(): Promise<void> {
        this.logoutCalls++;
    }
}

function detailFor(repairId: string, overrides: Partial<RepairDetail> = {}): RepairDetail {
    return {
        id: repairId,
        reference: 'RS-000001',
        branch_id: 'branch-alpha-main',
        version: 1,
        status_key: 'received',
        status_label: 'Received',
        device_summary: 'Example Demo 1',
        device: { type: 'phone', make: 'Example', model: 'Demo 1', lock_state: 'unknown' },
        customer: { name: 'Detail Customer', phone: '+233240000001' },
        complaint: 'Will not charge',
        condition_note: null,
        sms_opt_in: false,
        allowed_transitions: ['diagnosing', 'in_progress', 'unrepairable'],
        latest_event: { label: 'Received', version: 1, at: '2026-11-10T12:00:00+00:00' },
        updated_at: '2026-11-10T12:00:00+00:00',
        ...overrides,
    };
}

function intakeCall(api: FakeApi, index = 0): IntakeCommandPayload {
    const payload = api.commandCalls[index]?.payload;

    if (!payload || payload.type !== 'intake') {
        throw new Error('Expected an intake command.');
    }

    return payload;
}

class FakeStore implements CounterStorePort {
    public openScopeCalls: CounterStorageScope[] = [];
    public closeScopeCalls = 0;
    public drafts = new Map<string, IntakeDraftPayload>();
    public putDraftCalls = 0;
    public deleteDraftCalls = 0;
    public savedBootstraps: CounterBootstrap[] = [];
    public cursor: StoredCursor | null = null;
    public persistedCursor: StoredCursor | null = null;
    public lastSession: CounterSession | null = null;
    public lastScope: StoredCounterScope | null = null;
    public openScopeImpl: () => Promise<void> = async () => {};
    public saveBootstrapImpl: () => Promise<void> = async () => {};
    public putDraftImpl: () => Promise<void> = async () => {};

    public catalogCache: StoredCatalogCache | null = null;

    public async getCatalog(): Promise<StoredCatalogCache | null> {
        return this.catalogCache;
    }

    public async putCatalog(entries: StoredCatalogCache['entries']): Promise<void> {
        this.catalogCache = { entries, fetchedAt: new Date().toISOString() };
    }

    public async openScope(scope: CounterStorageScope): Promise<void> {
        this.openScopeCalls.push(scope);
        this.cursor = this.persistedCursor;
        await this.openScopeImpl();
    }

    public async closeScope(): Promise<void> {
        this.closeScopeCalls++;
    }

    public async saveBootstrap(bootstrap: CounterBootstrap): Promise<void> {
        await this.saveBootstrapImpl();
        this.savedBootstraps.push(bootstrap);
        this.cursor = {
            scopeKey: 'fake-scope',
            cursor: bootstrap.cursor,
            settingsRevision: bootstrap.settings_revision,
            leaseExpiresAt: bootstrap.lease_expires_at,
            serverTime: bootstrap.server_time,
            updatedAt: new Date().toISOString(),
            bootstrap,
            capturedAt: new Date().toISOString(),
            clockFloor: new Date(Math.max(Date.now(), Date.parse(bootstrap.server_time))).toISOString(),
            bootstrapReady: true,
            precacheReady: false,
            summaryCount: bootstrap.recent.length,
        };
    }

    public async getCursor(): Promise<StoredCursor | null> {
        return this.cursor;
    }

    public async saveLastSession(session: CounterSession): Promise<void> {
        this.lastSession = session;
    }

    public async getLastSession(): Promise<CounterSession | null> {
        return this.lastSession;
    }

    public async clearLastSession(): Promise<void> {
        this.lastSession = null;
    }

    public async saveLastScope(_userId: number, scope: StoredCounterScope): Promise<void> {
        this.lastScope = scope;
    }

    public async getLastScope(_userId: number): Promise<StoredCounterScope | null> {
        return this.lastScope;
    }

    public async clearLastScope(_userId: number): Promise<void> {
        this.lastScope = null;
    }

    public localSummaries: StoredRepairSummary[] = [];
    public offlineCommands: StoredCommand[] = [];

    public async listSummaries(): Promise<StoredRepairSummary[]> {
        return this.localSummaries;
    }

    public async listCommands(): Promise<StoredCommand[]> {
        return this.offlineCommands;
    }

    public async putCommand(command: Omit<StoredCommand, 'key' | 'scopeKey' | 'createdAt'>): Promise<void> {
        this.offlineCommands.push({
            ...command,
            key: `fake|${command.opId}`,
            scopeKey: 'fake-scope',
            createdAt: new Date().toISOString(),
        });
    }

    public async putReceipt(receipt: Omit<StoredReceipt, 'key' | 'scopeKey' | 'storedAt'>): Promise<void> {
        this.receipts.push(receipt);
    }

    public receipts: Array<Omit<StoredReceipt, 'key' | 'scopeKey' | 'storedAt'>> = [];

    public async getCommand(opId: string): Promise<StoredCommand | null> {
        return this.offlineCommands.find((command) => command.opId === opId) ?? null;
    }

    public async updateCommandState(
        opId: string,
        state: StoredCommand['state'],
        _claim?: SyncClaim,
        retry?: { attempts: number; nextAttemptAt: string | null },
        error?: StoredCommand['error'],
    ): Promise<void> {
        const command = this.offlineCommands.find((candidate) => candidate.opId === opId);

        if (command) {
            command.state = state;

            if (retry) {
                command.attempts = retry.attempts;
                command.nextAttemptAt = retry.nextAttemptAt;
            }

            if (error !== undefined) {
                command.error = error;
            }
        }
    }

    public syncLock: SyncClaim | null = null;

    public async claimSyncLock(ownerId: string, ttlMs = 30_000): Promise<SyncClaim | null> {
        if (this.syncLock && Date.parse(this.syncLock.expiresAt) > Date.now() && this.syncLock.ownerId !== ownerId) {
            return null;
        }

        this.syncLock = {
            ownerId,
            fence: (this.syncLock?.fence ?? 0) + 1,
            expiresAt: new Date(Date.now() + ttlMs).toISOString(),
        };

        return this.syncLock;
    }

    public async isSyncLockCurrent(claim: SyncClaim): Promise<boolean> {
        return this.syncLock?.ownerId === claim.ownerId
            && this.syncLock.fence === claim.fence
            && Date.parse(this.syncLock.expiresAt) > Date.now();
    }

    public async releaseSyncLock(claim: SyncClaim): Promise<void> {
        if (this.syncLock?.ownerId === claim.ownerId && this.syncLock.fence === claim.fence) {
            this.syncLock = null;
        }
    }

    public async putSummary(summary: Omit<StoredRepairSummary, 'key' | 'scopeKey'>): Promise<void> {
        this.localSummaries = [{
            key: `fake|${summary.repairId}`,
            scopeKey: 'fake-scope',
            ...summary,
        }, ...this.localSummaries.filter((item) => item.repairId !== summary.repairId)];
    }

    public async completeCommand(
        opId: string,
        claim: SyncClaim,
        receipt: Omit<StoredReceipt, 'key' | 'scopeKey' | 'storedAt'>,
        summary: Omit<StoredRepairSummary, 'key' | 'scopeKey'>,
    ): Promise<void> {
        const command = this.offlineCommands.find((candidate) => candidate.opId === opId);

        if (command) {
            command.state = 'accepted';
            command.claimFence = claim.fence;
        }

        await this.putReceipt(receipt);
        await this.putSummary(summary);
    }

    public async prepareIdentity(_userId: number): Promise<boolean> {
        return false;
    }

    public async discardPendingWork(): Promise<void> {
        this.drafts.clear();
        this.offlineCommands = [];
        this.localSummaries = this.localSummaries.filter((summary) => !summary.pending);
    }

    public async resolveCommand(opId: string, resolution: 'use_server' | 'replace'): Promise<void> {
        const command = this.offlineCommands.find((candidate) => candidate.opId === opId);

        if (!command) {
            return;
        }

        const error = {
            code: resolution === 'use_server' ? 'PRECEDING_COMMAND_USE_SERVER' : 'PRECEDING_COMMAND_REPLACED',
            message: 'This queued change was closed after an earlier command was resolved.',
        };

        command.state = 'resolved';
        command.error = command.error ?? error;

        for (const dependent of this.offlineCommands) {
            if (dependent.repairId === command.repairId
                && dependent.opId !== command.opId
                && ['pending', 'syncing', 'conflict', 'rejected'].includes(dependent.state)) {
                dependent.state = 'rejected';
                dependent.error = error;
            }
        }
    }

    public async deleteSummary(repairId: string): Promise<void> {
        this.localSummaries = this.localSummaries.filter((summary) => summary.repairId !== repairId);
    }

    public async applyChanges(page: { changes: Array<{ kind: string; repair_id: string; repair_version: number; repair: { reference: string; device_summary: string; status: string; updated_at: string } | null }> }): Promise<{ applied: number; skipped: number }> {
        let applied = 0;
        let skipped = 0;

        for (const change of page.changes) {
            const existing = this.localSummaries.find((summary) => summary.repairId === change.repair_id);

            if (existing && existing.version > change.repair_version) {
                skipped++;

                continue;
            }

            if (change.kind === 'removal') {
                this.localSummaries = this.localSummaries.filter((summary) => summary.repairId !== change.repair_id);
            } else if (change.repair) {
                await this.putSummary({
                    repairId: change.repair_id,
                    reference: change.repair.reference,
                    deviceSummary: change.repair.device_summary,
                    status: change.repair.status,
                    version: change.repair_version,
                    updatedAt: change.repair.updated_at,
                    pending: false,
                    localReference: null,
                });
            }

            applied++;
        }

        return { applied, skipped };
    }

    public async saveOfflineIntake(
        command: Omit<StoredCommand, 'key' | 'scopeKey' | 'createdAt'>,
        summary: PendingIntakeSummary,
    ): Promise<void> {
        this.offlineCommands.push({
            ...command,
            key: `fake|${command.opId}`,
            scopeKey: 'fake-scope',
            createdAt: new Date().toISOString(),
        });
        this.localSummaries = [{
            key: `fake|${summary.repairId}`,
            scopeKey: 'fake-scope',
            repairId: summary.repairId,
            reference: summary.reference,
            deviceSummary: summary.deviceSummary,
            status: summary.status,
            version: summary.version,
            updatedAt: summary.updatedAt,
            pending: true,
            localReference: summary.localReference,
        }, ...this.localSummaries.filter((item) => item.repairId !== summary.repairId)];
    }

    public async putDraft(draftId: string, payload: IntakeDraftPayload): Promise<void> {
        this.putDraftCalls++;
        await this.putDraftImpl();
        this.drafts.set(draftId, payload);
    }

    public async deleteDraft(draftId: string): Promise<void> {
        this.deleteDraftCalls++;
        this.drafts.delete(draftId);
    }
}

function bootstrapFor(shopSlug: string, branchId: string): CounterBootstrap {
    const shop = session.shops.find((candidate) => candidate.slug === shopSlug);
    const branch = shop?.branches.find((candidate) => candidate.id === branchId);

    if (!shop || !branch) {
        throw new CounterApiError(404, 'NOT_FOUND', 'Missing fixture scope.');
    }

    return {
        shop: { id: shop.id, slug: shop.slug, name: shop.name },
        branch: { id: branch.id, name: branch.name },
        settings_revision: 1,
        cursor: '2',
        recent,
        statuses,
        server_time: '2026-11-10T12:00:00+00:00',
        lease_expires_at: new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString(),
    };
}


function openIntake(root: HTMLElement): void {
    root.querySelector<HTMLButtonElement>('[data-counter-new-intake]')?.click();
}

function submitForm(root: HTMLElement): void {
    root.querySelector<HTMLFormElement>('[data-intake-form]')
        ?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
}

function fillIntake(root: HTMLElement, values: Record<string, string | boolean>): void {
    for (const [name, value] of Object.entries(values)) {
        const input = root.querySelector<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>(`[name="${name}"]`);

        if (!input) {
            continue;
        }

        if (input instanceof HTMLInputElement && input.type === 'checkbox') {
            input.checked = Boolean(value);
        } else {
            input.value = String(value);
        }
    }
}

const noopSyncFactory = (_options: SyncRunnerOptions): SyncRunnerPort => ({
    run: async (): Promise<SyncResult> => ({
        status: 'completed',
        accepted: 0,
        conflicts: 0,
        rejected: 0,
        retried: 0,
        pages: 0,
        reset: false,
    }),
});

function makeController(
    api = new FakeApi(),
    store = new FakeStore(),
    syncFactory: (options: SyncRunnerOptions) => SyncRunnerPort = noopSyncFactory,
): { controller: CounterController; root: HTMLElement; store: FakeStore } {
    const root = document.createElement('div');
    document.body.append(root);

    return { controller: new CounterController(root, api, undefined, store, syncFactory), root, store };
}

beforeEach(() => {
    sessionStorage.clear();
    document.body.innerHTML = '';
    vi.restoreAllMocks();
    Object.defineProperty(navigator, 'clipboard', { configurable: true, value: undefined });
    Object.defineProperty(navigator, 'share', { configurable: true, value: undefined });
});

describe('counter startup', () => {
    it('shows the sign-in state for an unauthenticated session', async () => {
        const api = new FakeApi();
        api.sessionImpl = async () => {
            throw new CounterApiError(401, 'UNAUTHENTICATED', 'Sign in.');
        };
        const { controller, root } = makeController(api);

        await controller.start();

        expect(controller.getState().status).toBe('unauthenticated');
        expect(root.textContent).toContain('Sign in to the counter');
        expect(root.querySelector('[data-counter-signout]')).toBeNull();
    });

    it('loads the first scope and renders the persistent header', async () => {
        const { controller, root } = makeController();

        await controller.start();

        const state = controller.getState();

        expect(state.status).toBe('ready');
        expect(state.scope?.shop.slug).toBe('alpha-repairs');
        expect(state.scope?.branch.name).toBe('Alpha Main');
        expect(state.bootstrap?.branch.name).toBe('Alpha Main');
        expect(root.querySelector('[data-counter-scope]')?.textContent).toContain('Alpha Repairs');
        expect(root.querySelector('[data-counter-scope]')?.textContent).toContain('Alpha Main');
        expect(root.textContent).toContain('Repair queue');
        expect(root.querySelectorAll('[data-counter-shop] option')).toHaveLength(2);
        expect(root.querySelectorAll('[data-counter-branch] option')).toHaveLength(2);
    });

    it('shows no-membership when there are no authorized shops', async () => {
        const api = new FakeApi();
        api.sessionImpl = async () => ({ ...session, shops: [] });
        const { controller, root } = makeController(api);

        await controller.start();

        expect(controller.getState().status).toBe('no_membership');
        expect(root.textContent).toContain('No shop access');
    });

    it('clears the previous bootstrap before loading a switched shop', async () => {
        const api = new FakeApi();
        let resolveBeta: (value: CounterBootstrap) => void = () => {};
        const betaPromise = new Promise<CounterBootstrap>((resolve) => {
            resolveBeta = resolve;
        });

        api.bootstrapImpl = async (shopSlug, branchId) => {
            if (shopSlug === 'beta-repairs') {
                return betaPromise;
            }

            return bootstrapFor(shopSlug, branchId);
        };

        const { controller, root } = makeController(api);
        await controller.start();

        const switching = controller.selectShop('beta-repairs');

        expect(controller.getState().scope?.shop.slug).toBe('beta-repairs');
        expect(controller.getState().bootstrap).toBeNull();
        expect(root.querySelector('[data-counter-scope]')?.textContent).toContain('Beta Repairs');

        resolveBeta(bootstrapFor('beta-repairs', 'branch-beta-main'));
        await switching;

        expect(controller.getState().status).toBe('ready');
        expect(controller.getState().bootstrap?.branch.name).toBe('Beta Main');
        expect(api.bootstrapCalls.at(-1)).toEqual({ shopSlug: 'beta-repairs', branchId: 'branch-beta-main' });
    });

    it('loads only the selected branch and saves the scope', async () => {
        const { controller, root } = makeController();
        await controller.start();

        await controller.selectBranch('branch-alpha-annex');

        expect(controller.getState().scope?.branch.name).toBe('Alpha Annex');
        expect(controller.getState().bootstrap?.branch.name).toBe('Alpha Annex');
        expect(root.querySelector('[data-counter-scope]')?.textContent).toContain('Alpha Annex');
        expect(JSON.parse(sessionStorage.getItem('repair-smart.counter.scope.7') ?? '{}')).toEqual({
            shopSlug: 'alpha-repairs',
            branchId: 'branch-alpha-annex',
        });
    });

    it('falls back to the first scope when stored scope is invalid', async () => {
        sessionStorage.setItem('repair-smart.counter.scope.7', JSON.stringify({
            shopSlug: 'missing-shop',
            branchId: 'missing-branch',
        }));

        const { controller } = makeController();
        await controller.start();

        expect(controller.getState().scope?.shop.slug).toBe('alpha-repairs');
        expect(controller.getState().scope?.branch.id).toBe('branch-alpha-main');
    });

    it('shows a retry state after bootstrap failure and recovers', async () => {
        const api = new FakeApi();
        api.bootstrapImpl = async () => {
            throw new CounterApiError(500, 'SERVER_ERROR', 'Synthetic bootstrap failure.');
        };
        const { controller, root } = makeController(api);

        await controller.start();

        expect(controller.getState().status).toBe('error');
        expect(controller.getState().bootstrap).toBeNull();
        expect(root.textContent).toContain('Counter could not start');

        api.bootstrapImpl = async (shopSlug, branchId) => bootstrapFor(shopSlug, branchId);
        await controller.retry();

        expect(controller.getState().status).toBe('ready');
        expect(root.textContent).toContain('Repair queue');
    });

    it('signs out, clears the stored scope, and returns to sign-in', async () => {
        const api = new FakeApi();
        const { controller, root } = makeController(api);
        await controller.start();

        await controller.signOut();

        expect(api.logoutCalls).toBe(1);
        expect(controller.getState().status).toBe('unauthenticated');
        expect(controller.getState().scope).toBeNull();
        expect(sessionStorage.getItem('repair-smart.counter.scope.7')).toBeNull();
        expect(root.textContent).toContain('Sign in to the counter');
    });

    it('escapes shop labels before rendering', async () => {
        const api = new FakeApi();
        api.sessionImpl = async () => ({
            ...session,
            shops: [{
                id: 'shop-xss',
                slug: 'xss-shop',
                name: '<script>alert(1)</script>',
                role: 'owner',
                branches: [{ id: 'branch-xss', name: 'Main' }],
            }],
        });
        api.bootstrapImpl = async () => ({
            shop: { id: 'shop-xss', slug: 'xss-shop', name: '<script>alert(1)</script>' },
            branch: { id: 'branch-xss', name: 'Main' },
            settings_revision: 1,
            cursor: '0',
            recent: [],
            statuses,
            server_time: '2026-11-10T12:00:00+00:00',
            lease_expires_at: new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString(),
        });
        const { controller, root } = makeController(api);

        await controller.start();

        expect(controller.getState().status).toBe('ready');
        expect(root.querySelector('script')).toBeNull();
        expect(root.textContent).toContain('<script>alert(1)</script>');
    });

    it('filters the queue by search and status without losing the branch scope', async () => {
        const { controller, root } = makeController();
        await controller.start();

        const search = root.querySelector<HTMLInputElement>('[data-counter-search]');
        const filter = root.querySelector<HTMLSelectElement>('[data-counter-filter]');
        const emptyFilter = root.querySelector<HTMLElement>('[data-empty-filter]');

        expect(search).not.toBeNull();
        expect(filter).not.toBeNull();
        expect(root.querySelectorAll('[data-queue-row]')).toHaveLength(2);
        expect(emptyFilter?.hidden).toBe(true);

        search!.value = 'Demo 2';
        search!.dispatchEvent(new Event('input'));

        expect(Array.from(root.querySelectorAll<HTMLElement>('[data-queue-row]')).filter((row) => !row.hidden)).toHaveLength(1);
        expect(root.textContent).toContain('RS-000002');

        search!.value = 'no-such-job';
        search!.dispatchEvent(new Event('input'));

        expect(Array.from(root.querySelectorAll<HTMLElement>('[data-queue-row]')).filter((row) => !row.hidden)).toHaveLength(0);
        expect(emptyFilter?.hidden).toBe(false);
        expect(root.textContent).toContain('No repairs match this search or status filter.');

        filter!.value = 'diagnosing';
        filter!.dispatchEvent(new Event('change'));
        search!.value = '';
        search!.dispatchEvent(new Event('input'));

        const visible = Array.from(root.querySelectorAll<HTMLElement>('[data-queue-row]')).filter((row) => !row.hidden);
        expect(visible).toHaveLength(1);
        expect(visible[0].textContent).toContain('RS-000002');

        root.querySelector<HTMLButtonElement>('[data-counter-clear-filters]')
            ?.click();

        expect(root.querySelectorAll<HTMLElement>('[data-queue-row]').length).toBe(2);
        expect(root.querySelectorAll<HTMLElement>('[data-queue-row]')[0].hidden).toBe(false);
        expect(controller.getState().queueStatus).toBe('all');
        expect(controller.getState().queueView).toBe('active');
    });

    it('keeps collected repairs in a Collected tab instead of removing them from the queue', async () => {
        const api = new FakeApi();
        api.bootstrapImpl = async (shopSlug, branchId) => ({
            ...bootstrapFor(shopSlug, branchId),
            recent: [
                ...recent,
                { repair_id: 'repair-done', reference: 'RS-000099', device_summary: 'Handed Over Phone', status: 'collected', version: 6, updated_at: '2026-11-09T10:00:00+00:00' },
            ],
        });
        const { controller, root } = makeController(api);
        await controller.start();

        const visibleRows = () => Array.from(root.querySelectorAll<HTMLElement>('[data-queue-row]')).filter((row) => !row.hidden);
        expect(visibleRows().map((row) => row.dataset.status)).not.toContain('collected');
        expect(root.querySelector('[data-queue-view="collected"]')?.textContent).toContain('1');

        root.querySelector<HTMLButtonElement>('[data-queue-view="collected"]')?.click();
        expect(controller.getState().queueView).toBe('collected');
        expect(visibleRows()).toHaveLength(1);
        expect(visibleRows()[0].textContent).toContain('RS-000099');
        expect(root.querySelector<HTMLElement>('[data-queue-view="collected"]')?.getAttribute('aria-pressed')).toBe('true');

        root.querySelector<HTMLButtonElement>('[data-queue-view="all"]')?.click();
        expect(visibleRows()).toHaveLength(3);

        const search = root.querySelector<HTMLInputElement>('[data-counter-search]')!;
        search.value = 'Handed Over';
        search.dispatchEvent(new Event('input'));
        expect(visibleRows()).toHaveLength(1);
    });

    it('explains an empty Collected tab and an all-collected branch', async () => {
        const { controller, root } = makeController();
        await controller.start();
        root.querySelector<HTMLButtonElement>('[data-queue-view="collected"]')?.click();
        expect(root.querySelector<HTMLElement>('[data-empty-filter]')?.hidden).toBe(false);
        expect(root.textContent).toContain('No collected devices yet.');
    });

    it('shows a distinct empty-branch state and placeholder actions', async () => {
        const api = new FakeApi();
        api.bootstrapImpl = async (shopSlug, branchId) => ({
            ...bootstrapFor(shopSlug, branchId),
            recent: [],
        });
        const { controller, root } = makeController(api);

        await controller.start();

        expect(root.textContent).toContain('No repairs in this branch yet.');
        expect(root.textContent).not.toContain('No repairs match this search or status filter.');

        root.querySelector<HTMLButtonElement>('[data-counter-new-intake]')
            ?.click();

        expect(root.querySelector('[data-intake-form]')).not.toBeNull();
        expect(root.textContent).toContain('Intake');
    });

    it('submits a new customer and phone-less SMS-off intake', async () => {
        const api = new FakeApi();
        const { controller, root, store } = makeController(api);
        await controller.start();
        openIntake(root);

        fillIntake(root, {
            customer_name: 'Online Customer',
            customer_phone: '',
            device_type: 'phone',
            device_brand: 'Example',
            device_model: 'Demo 9',
            complaint: 'Will not charge',
        });

        submitForm(root);

        await vi.waitFor(() => expect(api.commandCalls).toHaveLength(1));
        await vi.waitFor(() => expect(controller.getState().screen).toBe('detail'));

        const payload = intakeCall(api);

        expect(payload.data.customer).toEqual({ name: 'Online Customer', phone: null });
        expect(payload.data.sms_opt_in).toBe(false);
        expect(payload.data.device).toMatchObject({ type: 'phone', brand: 'Example', model: 'Demo 9' });
        expect(root.textContent).toContain('Repair RS-000099 saved.');
        expect(root.textContent).toContain('Customer tracking link');
        expect(root.querySelector('[data-detail-get-link]')).not.toBeNull();
        expect(store.offlineCommands).toHaveLength(1);
        expect(store.offlineCommands[0]).toMatchObject({
            type: 'intake',
            state: 'accepted',
            repairId: payload.repair_id,
            baseVersion: 0,
            expectedVersion: null,
        });
        expect(store.receipts).toHaveLength(1);
    });

    it('focuses the first invalid field and does not submit when required fields are missing', async () => {
        const api = new FakeApi();
        const { controller, root } = makeController(api);
        await controller.start();
        openIntake(root);

        submitForm(root);

        expect(api.commandCalls).toHaveLength(0);
        expect(root.querySelector<HTMLElement>('[data-error-for="customer_name"]')?.hidden).toBe(false);
        expect(document.activeElement).toBe(root.querySelector('[data-intake-field="customer_name"]'));
    });

    it('requires a phone when SMS is enabled', async () => {
        const api = new FakeApi();
        const { controller, root } = makeController(api);
        await controller.start();
        openIntake(root);
        fillIntake(root, {
            customer_name: 'SMS Customer',
            customer_phone: '',
            device_type: 'phone',
            device_brand: 'Example',
            device_model: 'Demo 9',
            complaint: 'Will not charge',
            sms_opt_in: true,
        });

        submitForm(root);

        expect(api.commandCalls).toHaveLength(0);
        expect(root.querySelector<HTMLElement>('[data-error-for="customer_phone"]')?.hidden).toBe(false);
        expect(document.activeElement).toBe(root.querySelector('[data-intake-field="customer_phone"]'));
    });

    it('prevents duplicate submits while the command is pending', async () => {
        const api = new FakeApi();
        let resolveCommand: () => void = () => {};
        api.commandImpl = async (payload) => new Promise<CommandReceipt>((resolve) => {
            resolveCommand = () => resolve({
                op_id: payload.op_id,
                repair_id: payload.repair_id,
                version: 1,
                reference: 'RS-000100',
                accepted_at: '2026-11-10T12:00:00+00:00',
            });
        });
        const { controller, root } = makeController(api);
        await controller.start();
        openIntake(root);
        fillIntake(root, {
            customer_name: 'Pending Customer',
            device_type: 'phone',
            device_brand: 'Example',
            device_model: 'Demo 9',
            complaint: 'Will not charge',
        });

        submitForm(root);
        submitForm(root);

        expect(api.commandCalls).toHaveLength(1);
        expect(root.querySelector<HTMLButtonElement>('[data-intake-submit]')?.disabled).toBe(true);
        expect(root.querySelector<HTMLButtonElement>('[data-intake-submit]')?.textContent).toContain('Saving');

        resolveCommand();
        await vi.waitFor(() => expect(controller.getState().screen).toBe('detail'));
    });

    it('shows mapped server validation errors and focuses the field', async () => {
        const api = new FakeApi();
        api.commandImpl = async () => {
            throw new CounterApiError(422, 'VALIDATION_FAILED', 'Invalid input.', {
                complaint: ['The complaint is too long.'],
            });
        };
        const { controller, root } = makeController(api);
        await controller.start();
        openIntake(root);
        fillIntake(root, {
            customer_name: 'Server Error Customer',
            device_type: 'phone',
            device_brand: 'Example',
            device_model: 'Demo 9',
            complaint: 'Will not charge',
        });

        submitForm(root);

        await vi.waitFor(() => expect(root.querySelector<HTMLElement>('[data-error-for="complaint"]')?.hidden).toBe(false));
        expect(root.querySelector<HTMLElement>('[data-error-for="complaint"]')?.textContent).toContain('too long');
        expect(document.activeElement).toBe(root.querySelector('[data-intake-field="complaint"]'));
    });

    it('builds an existing customer/device command and rejects oversized input locally', async () => {
        const api = new FakeApi();
        const { controller, root } = makeController(api);
        await controller.start();
        openIntake(root);

        const mode = root.querySelector<HTMLInputElement>('[data-customer-mode][value="existing"]');
        mode!.checked = true;
        mode!.dispatchEvent(new Event('change'));
        const deviceMode = root.querySelector<HTMLInputElement>('[data-device-mode][value="existing"]');
        deviceMode!.checked = true;
        deviceMode!.dispatchEvent(new Event('change'));

        fillIntake(root, {
            customer_id: '0199f0a0-0000-7000-8000-000000000001',
            device_id: '0199f0a0-0000-7000-8000-000000000002',
            complaint: 'x'.repeat(501),
        });

        submitForm(root);

        expect(api.commandCalls).toHaveLength(0);
        expect(root.querySelector<HTMLElement>('[data-error-for="complaint"]')?.hidden).toBe(false);
        expect(document.activeElement).toBe(root.querySelector('[data-intake-field="complaint"]'));

        const complaint = root.querySelector<HTMLTextAreaElement>('[name="complaint"]');
        complaint!.value = 'Will not charge';
        submitForm(root);

        await vi.waitFor(() => expect(api.commandCalls).toHaveLength(1));
        const payload = intakeCall(api);

        expect(payload.data.customer).toEqual({ id: '0199f0a0-0000-7000-8000-000000000001' });
        expect(payload.data.device).toEqual({ id: '0199f0a0-0000-7000-8000-000000000002' });
    });

    it('opens the job detail with the current version, latest event, and allowed transitions', async () => {
        const api = new FakeApi();
        const { controller, root } = makeController(api);
        await controller.start();

        root.querySelector<HTMLAnchorElement>('[data-counter-job]')?.click();

        await vi.waitFor(() => expect(controller.getState().detail?.reference).toBe('RS-000001'));

        expect(api.repairCalls.at(-1)).toEqual({
            shopSlug: 'alpha-repairs',
            branchId: 'branch-alpha-main',
            repairId: 'repair-1',
        });
        expect(controller.getState().screen).toBe('detail');
        expect(root.textContent).toContain('RS-000001');
        expect(root.textContent).toContain('Received');
        expect(root.textContent).toContain('Version 1');
        expect(root.textContent).toContain('Latest public event');
        expect(root.querySelectorAll('[data-counter-transition]')).toHaveLength(3);
        expect(root.querySelector('[data-counter-transition="diagnosing"]')?.textContent).toContain('Under Diagnosis');
        expect(root.querySelector('[data-detail-back]')).not.toBeNull();
    });

    it('posts a versioned status command and shows the accepted transition', async () => {
        const api = new FakeApi();
        const { controller, root, store } = makeController(api);
        await controller.start();
        await controller.openDetail('repair-1');

        root.querySelector<HTMLButtonElement>('[data-counter-transition="diagnosing"]')?.click();

        await vi.waitFor(() => expect(api.commandCalls).toHaveLength(1));

        const payload = api.commandCalls[0].payload;

        expect(payload.type).toBe('set_status');
        expect(payload.expected_version).toBe(1);
        expect(payload.repair_id).toBe('repair-1');
        expect(payload.data).toEqual({ status: 'diagnosing' });
        await vi.waitFor(() => expect(root.textContent).toContain('Repair RS-000099 is now Under Diagnosis.'));
        expect(controller.getState().screen).toBe('detail');
        expect(controller.getState().detailSubmitting).toBe(false);
        expect(store.offlineCommands).toHaveLength(1);
        expect(store.offlineCommands[0]).toMatchObject({
            type: 'set_status',
            state: 'accepted',
            baseVersion: 1,
            expectedVersion: 1,
            dependsOn: null,
        });
        expect(store.receipts).toHaveLength(1);
        expect(store.receipts[0].reference).toBe('RS-000099');
    });

    it('queues a status on this device when the command cannot reach the server', async () => {
        const api = new FakeApi();
        api.commandImpl = async () => {
            throw new CounterApiError(0, 'NETWORK_ERROR', 'Connection lost.');
        };
        const { controller, root, store } = makeController(api);
        await controller.start();
        await controller.openDetail('repair-1');

        root.querySelector<HTMLButtonElement>('[data-counter-transition="diagnosing"]')?.click();

        await vi.waitFor(() => expect(controller.getState().offline).toBe(true));

        expect(controller.getState().detailSubmitting).toBe(false);
        expect(root.textContent).toContain('status queued on this device');
        expect(store.offlineCommands).toHaveLength(1);
        expect(store.offlineCommands[0]).toMatchObject({
            type: 'set_status',
            state: 'pending',
            baseVersion: 1,
            expectedVersion: 1,
        });
        expect(store.localSummaries[0]).toMatchObject({
            repairId: 'repair-1',
            status: 'diagnosing',
            version: 2,
            pending: true,
        });
    });

    it('chains a new status behind an existing pending command instead of sending it', async () => {
        const api = new FakeApi();
        const { controller, root, store } = makeController(api);
        await controller.start();

        store.offlineCommands.push({
            key: 'fake|op-blocking',
            scopeKey: 'fake-scope',
            opId: 'op-blocking',
            repairId: 'repair-1',
            type: 'set_status',
            payload: {
                op_id: 'op-blocking',
                type: 'set_status',
                repair_id: 'repair-1',
                expected_version: 1,
                data: { status: 'in_progress' },
            },
            state: 'pending',
            baseVersion: 1,
            dependsOn: null,
            expectedVersion: 1,
            attempts: 0,
            nextAttemptAt: null,
            claimFence: null,
                error: null,
            createdAt: '2026-11-11T00:00:00.000Z',
        });
        await controller.openDetail('repair-1');

        root.querySelector<HTMLButtonElement>('[data-counter-transition="diagnosing"]')?.click();

        await vi.waitFor(() => expect(root.textContent).toContain('queued on this device'));

        expect(api.commandCalls).toHaveLength(0);
        expect(store.offlineCommands).toHaveLength(2);
        expect(store.offlineCommands[1]).toMatchObject({
            type: 'set_status',
            state: 'pending',
            dependsOn: 'op-blocking',
            expectedVersion: 2,
        });
    });

    it('shows a version conflict with both the operator intent and current server values', async () => {
        const api = new FakeApi();
        api.commandImpl = async () => {
            throw new CounterApiError(409, 'VERSION_CONFLICT', 'The repair changed.', {}, {
                current_version: 2,
                current_status: 'diagnosing',
            });
        };
        const { controller, root, store } = makeController(api);
        await controller.start();
        await controller.openDetail('repair-1');

        root.querySelector<HTMLButtonElement>('[data-counter-transition="in_progress"]')?.click();

        await vi.waitFor(() => expect(root.querySelector('[data-detail-conflict]')).not.toBeNull());
        expect(store.offlineCommands[0].state).toBe('conflict');

        const conflict = root.querySelector<HTMLElement>('[data-detail-conflict]');

        expect(conflict?.textContent).toContain('This repair changed');
        expect(conflict?.textContent).toContain('In Progress');
        expect(conflict?.textContent).toContain('Under Diagnosis');
        expect(conflict?.textContent).toContain('version 2');
        expect(controller.getState().conflict).toEqual({ current_version: 2, current_status: 'diagnosing', attempted_version: 1 });
        expect(root.querySelectorAll('[data-counter-transition]').length).toBeGreaterThan(0);
        expect(root.querySelector('[data-detail-reload]')).not.toBeNull();
    });

    it('explains a forbidden status change without discarding the detail view', async () => {
        const api = new FakeApi();
        api.commandImpl = async () => {
            throw new CounterApiError(403, 'FORBIDDEN', 'No access.');
        };
        const { controller, root, store } = makeController(api);
        await controller.start();
        await controller.openDetail('repair-1');

        root.querySelector<HTMLButtonElement>('[data-counter-transition="diagnosing"]')?.click();

        await vi.waitFor(() => expect(root.querySelector('[data-detail-error]')).not.toBeNull());

        expect(root.querySelector('[data-detail-error]')?.textContent).toContain('access changed');
        expect(store.offlineCommands[0].state).toBe('rejected');
        expect(root.textContent).toContain('RS-000001');
        expect(controller.getState().screen).toBe('detail');
    });

    it('prevents duplicate status submits while the command is pending', async () => {
        const api = new FakeApi();
        let resolveCommand: () => void = () => {};
        api.commandImpl = async (payload) => new Promise<CommandReceipt>((resolve) => {
            resolveCommand = () => resolve({
                op_id: payload.op_id,
                repair_id: payload.repair_id,
                version: 2,
                reference: 'RS-000001',
                accepted_at: '2026-11-10T12:00:00+00:00',
            });
        });
        const { controller, root } = makeController(api);
        await controller.start();
        await controller.openDetail('repair-1');

        root.querySelector<HTMLButtonElement>('[data-counter-transition="diagnosing"]')?.click();

        await vi.waitFor(() => expect(api.commandCalls).toHaveLength(1));

        root.querySelector<HTMLButtonElement>('[data-counter-transition="diagnosing"]')?.click();
        await new Promise((resolve) => setTimeout(resolve, 50));

        expect(api.commandCalls).toHaveLength(1);

        resolveCommand();
        await vi.waitFor(() => expect(controller.getState().detailSubmitting).toBe(false));
    });

    it('fetches and copies the tracking link without persisting the token', async () => {
        const clipboard = { writeText: vi.fn().mockResolvedValue(undefined) };
        Object.defineProperty(navigator, 'clipboard', { configurable: true, value: clipboard });
        const api = new FakeApi();
        const { controller, root } = makeController(api);
        await controller.start();
        await controller.openDetail('repair-1');

        root.querySelector<HTMLButtonElement>('[data-detail-get-link]')?.click();

        await vi.waitFor(() => expect(controller.getState().shareUrl).not.toBeNull());

        const url = controller.getState().shareUrl ?? '';

        expect(api.trackingLinkCalls.at(-1)).toEqual({
            shopSlug: 'alpha-repairs',
            branchId: 'branch-alpha-main',
            repairId: 'repair-1',
        });
        expect(clipboard.writeText).toHaveBeenCalledWith(url);
        expect(root.querySelector<HTMLInputElement>('[data-detail-share-url]')?.value).toBe(url);
        expect(root.textContent).toContain('Tracking link copied');
        expect(sessionStorage.getItem('repair-smart.counter.scope.7')).toContain('alpha-repairs');
        expect(Object.values(sessionStorage).join(' ')).not.toContain(url.split('/').at(-1));
    });

    it('keeps a manually copyable link when clipboard permission is declined', async () => {
        Object.defineProperty(navigator, 'clipboard', {
            configurable: true,
            value: { writeText: vi.fn().mockRejectedValue(new Error('Denied')) },
        });
        const api = new FakeApi();
        const { controller, root } = makeController(api);
        await controller.start();
        await controller.openDetail('repair-1');

        root.querySelector<HTMLButtonElement>('[data-detail-get-link]')?.click();

        await vi.waitFor(() => expect(controller.getState().shareUrl).not.toBeNull());

        const input = root.querySelector<HTMLInputElement>('[data-detail-share-url]');

        expect(input?.value).toBe(controller.getState().shareUrl);
        expect(root.textContent).toContain('Clipboard permission was declined');
        expect(root.querySelector('[data-detail-copy]')).not.toBeNull();
        expect(root.querySelector('[data-detail-share-link]')).toBeNull();
    });

    it('uses native share when available and leaves the URL visible', async () => {
        const share = vi.fn().mockResolvedValue(undefined);
        Object.defineProperty(navigator, 'share', { configurable: true, value: share });
        const api = new FakeApi();
        const { controller, root } = makeController(api);
        await controller.start();
        await controller.openDetail('repair-1');

        root.querySelector<HTMLButtonElement>('[data-detail-get-link]')?.click();

        await vi.waitFor(() => expect(controller.getState().shareUrl).not.toBeNull());

        const shareButton = root.querySelector<HTMLButtonElement>('[data-detail-share-link]');
        expect(shareButton).not.toBeNull();
        shareButton!.click();

        await vi.waitFor(() => expect(root.textContent).toContain('Tracking link shared'));
        expect(share).toHaveBeenCalledWith(expect.objectContaining({
            url: controller.getState().shareUrl,
            title: expect.stringContaining('RS-000001'),
        }));
        expect(root.querySelector<HTMLInputElement>('[data-detail-share-url]')?.value).toBe(controller.getState().shareUrl);
    });

    it('clears the transient tracking link on a scope switch', async () => {
        Object.defineProperty(navigator, 'clipboard', {
            configurable: true,
            value: { writeText: vi.fn().mockResolvedValue(undefined) },
        });
        const api = new FakeApi();
        const { controller, root } = makeController(api);
        await controller.start();
        await controller.openDetail('repair-1');
        root.querySelector<HTMLButtonElement>('[data-detail-get-link]')?.click();
        await vi.waitFor(() => expect(controller.getState().shareUrl).not.toBeNull());

        await controller.selectShop('beta-repairs');
        await vi.waitFor(() => expect(controller.getState().status).toBe('ready'));

        expect(controller.getState().screen).toBe('queue');
        expect(controller.getState().shareUrl).toBeNull();
        expect(root.querySelector('[data-detail-share-url]')).toBeNull();
    });

    it('explains a repair detail access failure and returns to the queue', async () => {
        const api = new FakeApi();
        api.repairImpl = async () => {
            throw new CounterApiError(404, 'NOT_FOUND', 'Missing repair.');
        };
        const { controller, root } = makeController(api);
        await controller.start();
        await controller.openDetail('missing-repair');

        await vi.waitFor(() => expect(root.querySelector('[data-detail-error]')).not.toBeNull());

        expect(root.querySelector('[data-detail-error]')?.textContent).toContain('not available');
        expect(controller.getState().screen).toBe('detail');

        root.querySelector<HTMLButtonElement>('[data-detail-back]')?.click();

        expect(controller.getState().screen).toBe('queue');
        expect(root.textContent).toContain('Repair queue');
    });

    it('saves the bootstrap working set and lease atomically', async () => {
        const { controller, store } = makeController();
        await controller.start();

        expect(store.savedBootstraps).toHaveLength(1);
        expect(store.savedBootstraps[0].cursor).toBe('2');
        expect(store.cursor?.bootstrapReady).toBe(true);
        expect(store.cursor?.precacheReady).toBe(false);
        expect(store.cursor?.summaryCount).toBe(2);
        expect(controller.getState().offline).toBe(false);
        expect(controller.getState().lease).toBe('valid');
        expect(controller.getState().lastSyncedAt).toBe('2026-11-10T12:00:00+00:00');
    });

    it('opens a valid local working set when the bootstrap request fails', async () => {
        const api = new FakeApi();
        const { controller, root, store } = makeController(api);
        await controller.start();

        api.bootstrapImpl = async () => {
            throw new CounterApiError(0, 'NETWORK_ERROR', 'Offline.');
        };
        await controller.retry();

        expect(controller.getState().status).toBe('ready');
        expect(controller.getState().offline).toBe(true);
        expect(controller.getState().lease).toBe('valid');
        expect(controller.getState().bootstrap?.cursor).toBe('2');
        expect(store.cursor).not.toBeNull();
        expect(root.textContent).toContain('Offline working set');
        expect(root.textContent).toContain('RS-000001');
        expect(root.querySelector<HTMLButtonElement>('[data-counter-new-intake]')?.disabled).toBe(false);

        await controller.openIntake();

        expect(controller.getState().screen).toBe('intake');
        expect(root.querySelector('[data-intake-form]')).not.toBeNull();
    });

    it('saves an offline intake as a pending local job without a tracking link', async () => {
        const api = new FakeApi();
        const { controller, root, store } = makeController(api);
        await controller.start();
        api.bootstrapImpl = async () => {
            throw new CounterApiError(0, 'NETWORK_ERROR', 'Offline.');
        };
        await controller.retry();
        await controller.openIntake();

        fillIntake(root, {
            customer_name: 'Offline Customer',
            customer_phone: '',
            device_type: 'phone',
            device_brand: 'Example',
            device_model: 'Offline Demo',
            complaint: 'No power',
        });
        submitForm(root);

        await vi.waitFor(() => expect(controller.getState().screen).toBe('queue'));

        expect(store.offlineCommands).toHaveLength(1);
        expect(store.localSummaries).toHaveLength(1);
        expect(store.localSummaries[0].pending).toBe(true);
        expect(store.localSummaries[0].reference).toMatch(/^LOCAL-[A-F0-9]{6}$/);
        expect(store.localSummaries[0].localReference).toBe(store.localSummaries[0].reference);
        expect(root.textContent).toContain(store.localSummaries[0].reference);
        expect(root.textContent).toContain('Pending sync');
        expect(root.textContent).toContain('saved on this device');
        expect(root.querySelector('[data-detail-share-url]')).toBeNull();
        expect(controller.getState().offline).toBe(true);
    });

    it('loads catalog results, prefills the device, and sends the optional catalog id', async () => {
        const api = new FakeApi();
        api.catalogImpl = async () => ({
            data: [{
                id: 'catalog-1',
                slug: 'catalog-demo',
                device_type: 'phone',
                make: 'Example',
                model: 'Catalog Demo',
                variant: '128 GB',
                key_specs: { display: '6.1 in' },
                image: null,
            }],
            meta: { count: 1, limit: 20 },
        });
        const { controller, root } = makeController(api);

        await controller.start();
        await controller.openIntake();
        await vi.waitFor(() => expect(root.textContent).toContain('Catalog Demo'));

        root.querySelector<HTMLButtonElement>('[data-catalog-select]')?.click();

        expect(root.querySelector<HTMLInputElement>('[name="device_type"]')?.value).toBe('phone');
        expect(root.querySelector<HTMLInputElement>('[name="device_brand"]')?.value).toBe('Example');
        expect(root.querySelector<HTMLInputElement>('[name="device_model"]')?.value).toBe('Catalog Demo');
        expect(root.querySelector<HTMLInputElement>('[name="catalog_device_id"]')?.value).toBe('catalog-1');
        expect(root.textContent).toContain('Selected catalog device');

        fillIntake(root, {
            customer_name: 'Catalog Customer',
            complaint: 'Will not charge',
        });
        submitForm(root);

        await vi.waitFor(() => expect(api.commandCalls).toHaveLength(1));

        expect(intakeCall(api).data.device).toMatchObject({
            type: 'phone',
            brand: 'Example',
            model: 'Catalog Demo',
            catalog_device_id: 'catalog-1',
        });
    });

    it('searches directly from the Device step and retains the chosen model code in drafts and commands', async () => {
        const api = new FakeApi();
        api.catalogImpl = async () => ({ data: [{ id: 'catalog-camon', slug: 'tecno-camon-17', make: 'TECNO', model: 'CAMON 17', device_type: 'phone', variant: null, key_specs: { 'model codes': 'TECNO CG6 / TECNO CG6j' }, image: null }], meta: { count: 1, limit: 50 } });
        const { controller, root, store } = makeController(api);
        await controller.start();
        openIntake(root);
        fillIntake(root, { customer_name: 'Code Search Customer', complaint: 'No power' });
        root.querySelector<HTMLButtonElement>('[data-intake-next]')!.click();
        await vi.waitFor(() => expect(controller.getState().catalogStatus).toBe('ready'));
        const input = root.querySelector<HTMLInputElement>('[data-device-search]')!;
        input.value = 'CG6j';
        input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }));
        await vi.waitFor(() => expect(api.catalogQueries.at(-1)).toEqual({ q: 'CG6j' }));
        expect(api.commandCalls).toHaveLength(0);
        expect(root.querySelector<HTMLFormElement>('[data-intake-form]')?.dataset.intakeStep).toBe('1');
        root.querySelector<HTMLButtonElement>('[data-catalog-select]')!.click();
        expect(root.querySelector<HTMLInputElement>('[name="device_model_code"]')?.value).toBe('CG6j');
        await vi.waitFor(() => expect(store.drafts.get('intake')?.deviceModelCode).toBe('CG6j'));
        submitForm(root);
        await vi.waitFor(() => expect(api.commandCalls).toHaveLength(1));
        expect(intakeCall(api).data.device).toMatchObject({ model: 'CAMON 17', model_code: 'CG6j' });
    });

    it('keeps an explicit model-code search when the initial catalog response arrives late', async () => {
        const api = new FakeApi();
        let finishInitial!: (response: CounterCatalogResponse) => void;
        const initial = new Promise<CounterCatalogResponse>(resolve => { finishInitial = resolve; });
        const searched: CounterCatalogResponse = { data: [{ id: 'catalog-camon', slug: 'tecno-camon-17', make: 'TECNO', model: 'CAMON 17', device_type: 'phone', variant: null, key_specs: { 'model codes': 'TECNO CG6 / TECNO CG6j' }, image: null }], meta: { count: 1, limit: 50 } };
        api.catalogImpl = () => api.catalogQueries.at(-1)?.q ? Promise.resolve(searched) : initial;
        const { controller, root, store } = makeController(api);
        await controller.start();
        openIntake(root);
        await vi.waitFor(() => expect(api.catalogCalls).toBe(1));
        fillIntake(root, { customer_name: 'Slow Network Customer' });
        root.querySelector<HTMLButtonElement>('[data-intake-next]')!.click();
        const input = root.querySelector<HTMLInputElement>('[data-device-search]')!;
        input.value = 'CG6j';
        input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }));
        await vi.waitFor(() => expect(api.catalogQueries.at(-1)).toEqual({ q: 'CG6j' }));
        await vi.waitFor(() => expect(root.querySelector('[data-catalog-results]')?.textContent).toContain('CAMON 17'));
        finishInitial({ data: [], meta: { count: 0, limit: 50 } });
        await initial;
        await Promise.resolve();
        expect(controller.getState().catalogRemoteQuery).toBe('CG6j');
        expect(store.catalogCache?.entries[0].id).toBe('catalog-camon');
        expect(root.querySelector('[data-catalog-results]')?.textContent).toContain('CAMON 17');
        root.querySelector<HTMLButtonElement>('[data-catalog-select]')!.click();
        expect(root.querySelector<HTMLInputElement>('[name="device_model_code"]')?.value).toBe('CG6j');
        expect(api.commandCalls).toHaveLength(0);
    });

    it('flushes the ordinary intake draft when opening mobile navigation without waiting for debounce', async () => {
        const { controller, root, store } = makeController();
        await controller.start();
        controller.openIntake();
        fillIntake(root, { customer_name: 'Mobile menu draft' });
        const callsBefore = store.putDraftCalls;
        const menu = root.querySelector<HTMLDetailsElement>('[data-workspace-menu]')!;
        menu.open = true;
        menu.dispatchEvent(new Event('toggle'));
        expect(store.putDraftCalls).toBe(callsBefore + 1);
        await vi.waitFor(() => expect(store.drafts.get('intake')?.customerName).toBe('Mobile menu draft'));
        menu.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        expect(menu.open).toBe(false);
        controller.openIntake();
        const callsAfterClosingView = store.putDraftCalls;
        menu.open = true;
        menu.dispatchEvent(new Event('toggle'));
        expect(store.putDraftCalls).toBe(callsAfterClosingView);
    });

    it('opens a focused technician desk without intake, contact or tracking-share controls', async () => {
        const api = new FakeApi();
        api.sessionImpl = async () => {
            const value = structuredClone(session);
            value.shops = [{ ...value.shops[0], role: 'technician', branches: [value.shops[0].branches[0]] }];
            return value;
        };
        const { controller, root } = makeController(api);
        await controller.start();
        expect(controller.getState().screen).toBe('technician');
        expect(root.querySelector('[data-technician-lookup]')).not.toBeNull();
        controller.openIntake();
        expect(root.querySelector('[data-intake-form]')).toBeNull();
        await controller.openDetail('repair-1');
        expect(root.textContent).not.toContain('Detail Customer');
        expect(root.textContent).not.toContain('+233240000001');
        expect(root.querySelector('[data-detail-get-link]')).toBeNull();
        expect(root.querySelector('[data-unlock-edit]')).toBeNull();
        expect(root.querySelector('[data-handoff-print]')).not.toBeNull();
        expect(root.textContent).toContain('No printer?');
        root.querySelector<HTMLButtonElement>('[data-detail-back]')!.click();
        expect(controller.getState().screen).toBe('technician');
    });

    it('refreshes a fresh catalog cache without losing the intake draft and retains it on failure', async () => {
        const api = new FakeApi();
        const store = new FakeStore();
        store.catalogCache = { entries: [], fetchedAt: new Date().toISOString() };
        const { controller, root } = makeController(api, store);
        await controller.start();
        controller.openIntake();
        await vi.waitFor(() => expect(controller.getState().catalogStatus).toBe('ready'));
        expect(api.catalogCalls).toBe(0);
        fillIntake(root, { customer_name: 'Keep this draft', complaint: 'Keep this fault' });

        api.catalogImpl = async () => ({
            data: [{ id: 'new-phone', slug: 'new-phone', device_type: 'phone', make: 'Example', model: 'New Phone', variant: null, key_specs: {}, image: null }],
            meta: { count: 1, limit: 50 },
        });
        root.querySelector<HTMLButtonElement>('[data-catalog-refresh]')?.click();
        await vi.waitFor(() => expect(root.textContent).toContain('New Phone'));
        expect(api.catalogCalls).toBe(1);
        expect(root.querySelector<HTMLInputElement>('[name="customer_name"]')?.value).toBe('Keep this draft');
        expect(store.catalogCache?.entries[0].id).toBe('new-phone');

        api.catalogImpl = async () => { throw new Error('Unavailable'); };
        root.querySelector<HTMLButtonElement>('[data-catalog-refresh]')?.click();
        await vi.waitFor(() => expect(root.textContent).toContain('Could not refresh'));
        expect(root.textContent).toContain('New Phone');
        expect(root.querySelector<HTMLInputElement>('[name="customer_name"]')?.value).toBe('Keep this draft');
        expect(store.catalogCache?.entries[0].id).toBe('new-phone');
    });

    it('searches the full catalog explicitly, pages it, and retains the selected device and draft', async () => {
        const api = new FakeApi();
        let response: CounterCatalogResponse = {
            data: [{ id: 'remote-1', slug: 'remote-1', device_type: 'phone', make: 'Infinix', model: 'Review 001', variant: null, key_specs: {}, image: null }],
            meta: { count: 1, limit: 50, total: 75, offset: 0, has_more: true },
        };
        api.catalogImpl = async () => response;
        const { controller, root } = makeController(api);
        await controller.start();
        controller.openIntake();
        await vi.waitFor(() => expect(root.querySelector('[data-catalog-select]')).not.toBeNull());
        fillIntake(root, { customer_name: 'Retain this name', complaint: 'Retain this complaint' });
        root.querySelector<HTMLButtonElement>('[data-catalog-select]')?.click();

        const input = root.querySelector<HTMLInputElement>('[data-catalog-search]')!;
        const callsBeforeSearch = api.catalogCalls;
        input.value = 'Infinix';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        expect(api.catalogCalls).toBe(callsBeforeSearch);
        input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }));
        await vi.waitFor(() => expect(api.catalogCalls).toBe(callsBeforeSearch + 1));
        await vi.waitFor(() => expect(root.querySelector('[data-catalog-next]')).not.toBeNull());
        expect(api.catalogQueries.at(-1)).toEqual({ q: 'Infinix' });
        expect(api.commandCalls).toHaveLength(0);

        response = {
            data: [{ ...response.data[0], id: 'remote-2', slug: 'remote-2', model: 'Review 051' }],
            meta: { count: 1, limit: 50, total: 75, offset: 50, has_more: false },
        };
        root.querySelector<HTMLButtonElement>('[data-catalog-next]')?.click();
        await vi.waitFor(() => expect(root.textContent).toContain('Review 051'));
        expect(api.catalogQueries.at(-1)).toEqual({ q: 'Infinix', offset: 50 });
        expect(root.querySelector('[data-catalog-selected]')?.textContent).toContain('Review 001');
        expect(root.querySelector<HTMLInputElement>('[name="catalog_device_id"]')?.value).toBe('remote-1');
        expect(root.querySelector<HTMLInputElement>('[name="device_model"]')?.value).toBe('Review 001');
        expect(root.querySelector<HTMLInputElement>('[name="customer_name"]')?.value).toBe('Retain this name');

        root.querySelector<HTMLButtonElement>('[data-catalog-brand="Laptops"]')?.click();
        await vi.waitFor(() => expect(api.catalogQueries.at(-1)).toEqual({ type: 'laptop' }));
        await vi.waitFor(() => expect(controller.getState().catalogStatus).toBe('ready'));
        root.querySelector<HTMLButtonElement>('[data-catalog-brand="TECNO"]')?.click();
        await vi.waitFor(() => expect(api.catalogQueries.at(-1)).toEqual({ q: 'TECNO' }));
    });

    it('uses a cached catalog offline without calling the catalog API', async () => {
        const api = new FakeApi();
        const store = new FakeStore();
        store.catalogCache = {
            entries: [{
                id: 'cached-1',
                slug: 'cached-demo',
                device_type: 'phone',
                make: 'Cached',
                model: 'Offline Demo',
                variant: null,
                key_specs: {},
                image: null,
            }],
            fetchedAt: new Date().toISOString(),
        };
        const { controller, root } = makeController(api, store);

        await controller.start();
        api.bootstrapImpl = async () => {
            throw new CounterApiError(0, 'NETWORK_ERROR', 'Offline.');
        };
        await controller.retry();
        await controller.openIntake();

        await vi.waitFor(() => expect(root.textContent).toContain('Offline Demo'));
        expect(api.catalogCalls).toBe(0);
        expect(controller.getState().catalogStatus).toBe('ready');
    });

    it('shows browser connectivity as a hint and preserves saved models when an online search fails', async () => {
        const api = new FakeApi();
        api.catalogImpl = async () => ({ data: [{ id: 'hint-model', slug: 'hint-model', device_type: 'phone', make: 'Example', model: 'Saved Phone', variant: null, key_specs: {}, image: null }], meta: { count: 1, limit: 50 } });
        const { controller, root } = makeController(api);
        await controller.start();
        controller.openIntake();
        await vi.waitFor(() => expect(root.textContent).toContain('Saved Phone'));
        Object.defineProperty(navigator, 'onLine', { value: false, configurable: true });
        try {
            window.dispatchEvent(new Event('offline'));
            expect(root.querySelector('[data-catalog-network]')?.textContent).toContain('Connection appears offline');
            expect(root.querySelector<HTMLButtonElement>('[data-catalog-refresh]')?.disabled).toBe(false);
            api.catalogImpl = async () => { throw new Error('Network request failed'); };
            root.querySelector<HTMLButtonElement>('[data-catalog-refresh]')?.click();
            await vi.waitFor(() => expect(root.textContent).toContain('Could not refresh'));
            expect(root.textContent).toContain('Saved Phone');
        } finally {
            Object.defineProperty(navigator, 'onLine', { value: true, configurable: true });
        }
    });

    it('clears the catalog link when the selected device is edited manually', async () => {
        const api = new FakeApi();
        api.catalogImpl = async () => ({
            data: [{
                id: 'catalog-2',
                slug: 'catalog-edit',
                device_type: 'phone',
                make: 'Example',
                model: 'Edited Demo',
                variant: null,
                key_specs: {},
                image: null,
            }],
            meta: { count: 1, limit: 20 },
        });
        const { controller, root } = makeController(api);

        await controller.start();
        await controller.openIntake();
        await vi.waitFor(() => expect(root.textContent).toContain('Edited Demo'));
        root.querySelector<HTMLButtonElement>('[data-catalog-select]')?.click();

        const model = root.querySelector<HTMLInputElement>('[name="device_model"]');

        if (model) {
            model.value = 'Manual Edit';
            model.dispatchEvent(new Event('input', { bubbles: true }));
        }

        expect(root.querySelector<HTMLInputElement>('[name="catalog_device_id"]')?.value).toBe('');

        fillIntake(root, {
            customer_name: 'Manual Customer',
            complaint: 'No power',
        });
        submitForm(root);

        await vi.waitFor(() => expect(api.commandCalls).toHaveLength(1));
        expect(intakeCall(api).data.device).not.toHaveProperty('catalog_device_id');
    });

    it('falls back to a local command when the online intake request is retryable', async () => {
        const api = new FakeApi();
        api.commandImpl = async () => {
            throw new CounterApiError(0, 'NETWORK_ERROR', 'Connection lost.');
        };
        const { controller, root, store } = makeController(api);
        await controller.start();
        openIntake(root);
        fillIntake(root, {
            customer_name: 'Network Loss Customer',
            device_type: 'phone',
            device_brand: 'Example',
            device_model: 'Demo 9',
            complaint: 'Will not charge',
        });
        submitForm(root);

        await vi.waitFor(() => expect(controller.getState().screen).toBe('queue'));

        expect(controller.getState().offline).toBe(true);
        expect(store.offlineCommands).toHaveLength(1);
        expect(store.offlineCommands[0].state).toBe('pending');
        expect(store.offlineCommands[0].payload.type).toBe('intake');
        expect(root.textContent).toContain('LOCAL-');
    });

    it('does not create a local command for a validation or invariant failure', async () => {
        const api = new FakeApi();
        api.commandImpl = async () => {
            throw new CounterApiError(422, 'VALIDATION_FAILED', 'Invalid input.', {
                sms_opt_in: ['SMS requires a phone.'],
            });
        };
        const { controller, root, store } = makeController(api);
        await controller.start();
        openIntake(root);
        fillIntake(root, {
            customer_name: 'Invalid Customer',
            device_type: 'phone',
            device_brand: 'Example',
            device_model: 'Demo 9',
            complaint: 'Will not charge',
        });
        submitForm(root);

        await vi.waitFor(() => expect(root.querySelector<HTMLElement>('[data-error-for="sms_opt_in"]')?.hidden).toBe(false));

        expect(store.offlineCommands).toHaveLength(0);
        expect(controller.getState().screen).toBe('intake');
    });

    it('blocks local access when the offline lease expired or the clock moved backwards', async () => {
        const api = new FakeApi();
        const { controller, store } = makeController(api);
        await controller.start();

        store.cursor!.leaseExpiresAt = '2020-01-01T00:00:00+00:00';
        api.bootstrapImpl = async () => {
            throw new CounterApiError(0, 'NETWORK_ERROR', 'Offline.');
        };
        await controller.retry();

        expect(controller.getState().status).toBe('error');
        expect(controller.getState().lease).toBe('expired');
        expect(controller.getState().error).toContain('Offline access expired');
        expect(store.cursor).not.toBeNull();

        store.cursor!.leaseExpiresAt = '2099-01-01T00:00:00+00:00';
        store.cursor!.clockFloor = new Date(Date.now() + 60 * 60 * 1000).toISOString();
        await controller.retry();

        expect(controller.getState().status).toBe('error');
        expect(controller.getState().lease).toBe('clock_rollback');
        expect(controller.getState().error).toContain('device clock');
    });

    it('keeps online startup available when the working set cannot be stored', async () => {
        const store = new FakeStore();
        store.saveBootstrapImpl = async () => {
            throw new CounterStorageError('QUOTA_EXCEEDED', 'This device is out of storage space.');
        };
        const { controller, root } = makeController(new FakeApi(), store);

        await controller.start();

        expect(controller.getState().status).toBe('ready');
        expect(controller.getState().offline).toBe(false);
        expect(controller.getState().storageStatus).toBe('error');
        expect(root.textContent).toContain('This device is out of storage space.');
        expect(root.textContent).toContain('RS-000001');
    });

    it('saves the open intake draft and pauses sync before an update', async () => {
        const factory = vi.fn(noopSyncFactory);
        const { controller, root, store } = makeController(new FakeApi(), new FakeStore(), factory);
        await controller.start();
        openIntake(root);
        fillIntake(root, {
            customer_name: 'Update Draft',
            device_type: 'phone',
            device_brand: 'Example',
            device_model: 'Demo 9',
            complaint: 'Will not charge',
        });

        await controller.prepareForUpdate();

        expect(store.drafts.get('intake')?.customerName).toBe('Update Draft');
        expect(controller.getState().syncPaused).toBe(true);

        const calls = factory.mock.calls.length;
        await controller.syncNow(true);

        expect(factory).toHaveBeenCalledTimes(calls);

        controller.resumeAfterUpdateFailure();

        expect(controller.getState().syncPaused).toBe(false);
    });

    it('keeps unlock details out of drafts and blocks app activation until the editor is cleared', async () => {
        const { controller, root, store } = makeController();
        await controller.start();
        openIntake(root);
        const method = root.querySelector<HTMLSelectElement>('[data-unlock-kind]')!;
        method.value = 'pin';
        method.dispatchEvent(new Event('change', { bubbles: true }));
        const input = root.querySelector<HTMLInputElement>('[data-unlock-value]')!;
        input.value = '083752';
        input.dispatchEvent(new Event('input', { bubbles: true }));

        expect(controller.hasTransientUnlock()).toBe(true);
        expect(controller.isBusyForUpdate().busyReason).toBe('unlock details are being entered');
        await expect(controller.prepareForUpdate()).rejects.toThrow('Save or clear the unlock details');
        expect(controller.getState().syncPaused).toBe(false);
        await vi.waitFor(() => expect(store.drafts.has('intake')).toBe(true));
        expect(JSON.stringify(store.drafts.get('intake'))).not.toMatch(/083752|unlock|pattern/);
        expect(store.offlineCommands).toHaveLength(0);
        controller.backToQueue();
        expect(controller.hasTransientUnlock()).toBe(false);
    });

    it('does not pause an update when the open draft cannot be saved', async () => {
        const store = new FakeStore();
        store.putDraftImpl = async () => {
            throw new CounterStorageError('QUOTA_EXCEEDED', 'Device storage is full.');
        };
        const { controller, root } = makeController(new FakeApi(), store);
        await controller.start();
        openIntake(root);
        fillIntake(root, {
            customer_name: 'Cannot Save',
            device_type: 'phone',
            device_brand: 'Example',
            device_model: 'Demo 9',
            complaint: 'Will not charge',
        });

        await expect(controller.prepareForUpdate()).rejects.toMatchObject({ code: 'QUOTA_EXCEEDED' });
        expect(controller.getState().syncPaused).toBe(false);
    });

    it('remembers the last session and selected scope', async () => {
        const { controller, store } = makeController();
        await controller.start();

        expect(store.lastSession?.user.id).toBe(7);
        expect(store.lastSession?.csrf_token).toBe('csrf-token');
        expect(store.lastScope).toEqual({
            shopSlug: 'alpha-repairs',
            branchId: 'branch-alpha-main',
        });
    });

    it('reopens the saved session and branch when the network is unavailable', async () => {
        const api = new FakeApi();
        const first = makeController(api);
        await first.controller.start();

        first.store.persistedCursor = first.store.cursor;
        api.sessionImpl = async () => {
            throw new TypeError('Offline.');
        };
        api.bootstrapImpl = async () => {
            throw new CounterApiError(0, 'NETWORK_ERROR', 'Offline.');
        };

        const second = makeController(api, first.store);
        await second.controller.start();

        expect(second.controller.getState().status).toBe('ready');
        expect(second.controller.getState().offline).toBe(true);
        expect(second.controller.getState().scope?.branch.name).toBe('Alpha Main');
        expect(second.root.textContent).toContain('Offline working set');
        expect(second.root.textContent).toContain('RS-000001');
    });

    it('clears the saved session when the server reports an expired session', async () => {
        const api = new FakeApi();
        const first = makeController(api);
        await first.controller.start();

        api.sessionImpl = async () => {
            throw new CounterApiError(401, 'UNAUTHENTICATED', 'Sign in again.');
        };

        const second = makeController(api, first.store);
        await second.controller.start();

        expect(second.controller.getState().status).toBe('unauthenticated');
        expect(first.store.lastSession).toBeNull();
    });

    it('clears the saved session and scope on sign-out', async () => {
        const { controller, store } = makeController();
        await controller.start();

        expect(store.lastSession).not.toBeNull();
        expect(store.lastScope).not.toBeNull();

        await controller.signOut();

        expect(store.lastSession).toBeNull();
        expect(store.lastScope).toBeNull();
    });

    it('opens one device-storage namespace per authorized scope', async () => {
        const { controller, store } = makeController();
        await controller.start();

        expect(store.openScopeCalls[0]).toMatchObject({
            userId: 7,
            shopId: 'shop-alpha',
            shopSlug: 'alpha-repairs',
            branchId: 'branch-alpha-main',
            branchName: 'Alpha Main',
        });

        await controller.selectShop('beta-repairs');

        expect(store.openScopeCalls.at(-1)).toMatchObject({
            userId: 7,
            shopId: 'shop-beta',
            shopSlug: 'beta-repairs',
            branchId: 'branch-beta-main',
            branchName: 'Beta Main',
        });
    });

    it('saves an intake draft and deletes it after an accepted command', async () => {
        const { controller, root, store } = makeController();
        await controller.start();
        openIntake(root);
        fillIntake(root, {
            customer_name: 'Draft Customer',
            device_type: 'phone',
            device_brand: 'Example',
            device_model: 'Demo 9',
            complaint: 'Will not charge',
        });

        root.querySelector<HTMLInputElement>('[name="customer_name"]')
            ?.dispatchEvent(new Event('input', { bubbles: true }));

        await vi.waitFor(() => expect(store.drafts.get('intake')?.customerName).toBe('Draft Customer'));
        expect(controller.getState().draftStatus).toBe('saved');
        expect(root.textContent).toContain('Draft saved on this device.');

        submitForm(root);

        await vi.waitFor(() => expect(controller.getState().screen).toBe('detail'));
        expect(store.deleteDraftCalls).toBe(1);
        expect(store.drafts.has('intake')).toBe(false);

        await new Promise((resolve) => setTimeout(resolve, 400));

        expect(store.drafts.has('intake')).toBe(false);
    });

    it('keeps online startup working when device storage is unavailable', async () => {
        const store = new FakeStore();
        store.openScopeImpl = async () => {
            throw new CounterStorageError('UNAVAILABLE', 'This browser does not provide device storage.');
        };
        const { controller, root } = makeController(new FakeApi(), store);

        await controller.start();

        expect(controller.getState().status).toBe('ready');
        expect(controller.getState().storageStatus).toBe('error');
        expect(root.textContent).toContain('This browser does not provide device storage.');
        expect(root.textContent).toContain('Repair queue');
    });

    it('shows a reload action when the local schema is outdated', async () => {
        const store = new FakeStore();
        store.openScopeImpl = async () => {
            throw new CounterStorageError(
                'SCHEMA_OUTDATED',
                'This counter tab uses older device storage. Reload the counter to finish updating.',
            );
        };
        const { controller, root } = makeController(new FakeApi(), store);

        await controller.start();

        expect(controller.getState().storageStatus).toBe('error');
        expect(root.textContent).toContain('Reload the counter to finish updating.');
        expect(root.querySelector<HTMLElement>('[data-storage-retry]')?.hidden).toBe(false);
    });

    it('explains possible local data loss and retries device storage', async () => {
        const store = new FakeStore();
        store.openScopeImpl = async () => {
            throw new CounterStorageError('FAILED', 'Device storage could not be opened.');
        };
        const { controller, root } = makeController(new FakeApi(), store);

        await controller.start();

        expect(controller.getState().storageStatus).toBe('error');
        expect(root.textContent).toContain('may be lost');
        expect(root.textContent).toContain('do not clear browser data');

        store.openScopeImpl = async () => {};
        root.querySelector<HTMLButtonElement>('[data-storage-retry]')?.click();

        await vi.waitFor(() => expect(controller.getState().storageStatus).toBe('ready'));
        expect(root.textContent).toContain('Device storage ready');
    });

    it('keeps intake entries when the draft cannot be stored', async () => {
        const store = new FakeStore();
        store.putDraftImpl = async () => {
            throw new CounterStorageError('QUOTA_EXCEEDED', 'This device is out of storage space.');
        };
        const { controller, root } = makeController(new FakeApi(), store);
        await controller.start();
        openIntake(root);
        const name = root.querySelector<HTMLInputElement>('[name="customer_name"]');
        name!.value = 'Recoverable Customer';
        name!.dispatchEvent(new Event('input', { bubbles: true }));

        await vi.waitFor(() => expect(controller.getState().storageStatus).toBe('error'));

        expect(name?.value).toBe('Recoverable Customer');
        expect(root.querySelector<HTMLElement>('[data-storage-error]')?.hidden).toBe(false);
        expect(root.textContent).toContain('This device is out of storage space.');
        expect(controller.getState().draftStatus).toBe('error');
        expect(root.textContent).toContain('Draft could not be saved. Your entries are still here.');
    });

    it('closes the device-storage scope on sign-out', async () => {
        const { controller, store } = makeController();
        await controller.start();

        await controller.signOut();

        expect(store.closeScopeCalls).toBe(1);
    });

    it('shows a sync conflict with server state and resolves it explicitly', async () => {
        const { controller, root, store } = makeController();
        await controller.start();

        store.offlineCommands.push({
            key: 'fake|op-conflict',
            scopeKey: 'fake-scope',
            opId: 'op-conflict',
            repairId: 'repair-1',
            type: 'set_status',
            payload: {
                op_id: 'op-conflict',
                type: 'set_status',
                repair_id: 'repair-1',
                expected_version: 1,
                data: { status: 'in_progress' },
            },
            state: 'conflict',
            baseVersion: 1,
            dependsOn: null,
            expectedVersion: 2,
            attempts: 1,
            nextAttemptAt: null,
            claimFence: null,
            error: {
                code: 'VERSION_CONFLICT',
                message: 'The repair changed since it was loaded.',
                details: { current_version: 3, current_status: 'diagnosing' },
            },
            createdAt: '2026-11-11T00:00:00.000Z',
        });
        store.offlineCommands.push({
            ...store.offlineCommands[0],
            key: 'fake|op-dependent',
            opId: 'op-dependent',
            state: 'pending',
            dependsOn: 'op-conflict',
            expectedVersion: 3,
            error: null,
        });

        controller.backToQueue();

        await vi.waitFor(() => expect(controller.getState().issues).toHaveLength(1));

        expect(root.textContent).toContain('Needs attention');
        expect(root.textContent).toContain('VERSION_CONFLICT');
        expect(root.textContent).toContain('Server:');
        expect(root.textContent).toContain('Under Diagnosis');
        expect(root.querySelector('[data-issue-use]')).not.toBeNull();

        await controller.resolveIssueUseServer('op-conflict');

        await vi.waitFor(() => expect(controller.getState().issues).toHaveLength(1));

        expect(store.offlineCommands.find((command) => command.opId === 'op-conflict')?.state).toBe('resolved');
        expect(store.offlineCommands.find((command) => command.opId === 'op-dependent')?.state).toBe('rejected');
        expect(controller.getState().issues[0].error?.code).toBe('PRECEDING_COMMAND_USE_SERVER');
        expect(root.textContent).toContain('Server state accepted');
        expect(root.textContent).toContain('PRECEDING_COMMAND_USE_SERVER');
    });

    it('reopens a rejected intake with a new operation without mutating the old one', async () => {
        const api = new FakeApi();
        const { controller, root, store } = makeController(api);
        await controller.start();

        store.offlineCommands.push({
            key: 'fake|op-rejected-intake',
            scopeKey: 'fake-scope',
            opId: 'op-rejected-intake',
            repairId: 'repair-rejected',
            type: 'intake',
            payload: {
                op_id: 'op-rejected-intake',
                type: 'intake',
                repair_id: 'repair-rejected',
                expected_version: null,
                data: {
                    customer: { name: 'Old Rejected Customer', phone: '0240000001' },
                    device: { type: 'phone', brand: 'Example', model: 'Old Demo', lock_state: 'unknown' },
                    complaint: 'No power',
                    condition_note: null,
                    sms_opt_in: false,
                },
            },
            state: 'rejected',
            baseVersion: 0,
            dependsOn: null,
            expectedVersion: null,
            attempts: 2,
            nextAttemptAt: null,
            claimFence: null,
            error: {
                code: 'VALIDATION_FAILED',
                message: 'The request contains invalid input.',
                fields: { complaint: ['The complaint is invalid.'] },
            },
            createdAt: '2026-11-11T00:00:00.000Z',
        });
        controller.backToQueue();
        await vi.waitFor(() => expect(controller.getState().issues).toHaveLength(1));

        expect(root.textContent).toContain('Correct intake');

        await controller.resolveIssueReplace('op-rejected-intake');

        expect(controller.getState().screen).toBe('intake');
        expect(root.querySelector<HTMLInputElement>('[name="customer_name"]')?.value).toBe('Old Rejected Customer');
        expect(store.offlineCommands.find((command) => command.opId === 'op-rejected-intake')?.state).toBe('resolved');

        const name = root.querySelector<HTMLInputElement>('[name="customer_name"]');
        name!.value = 'Corrected Customer';
        submitForm(root);

        await vi.waitFor(() => expect(controller.getState().screen).toBe('detail'));

        const oldCommand = store.offlineCommands.find((command) => command.opId === 'op-rejected-intake');
        const newCommand = store.offlineCommands.find((command) => command.type === 'intake' && command.opId !== 'op-rejected-intake');

        expect(oldCommand?.state).toBe('resolved');
        expect(oldCommand?.attempts).toBe(2);
        expect(oldCommand?.payload.type === 'intake' && oldCommand.payload.data.customer).toEqual({
            name: 'Old Rejected Customer',
            phone: '0240000001',
        });
        expect(newCommand?.state).toBe('accepted');
        expect(newCommand?.opId).not.toBe('op-rejected-intake');
        expect(newCommand?.payload.type === 'intake' && newCommand.payload.data.customer).toEqual({
            name: 'Corrected Customer',
            phone: '0240000001',
        });
    });

    it('pauses for reauthentication when sync reports an expired session', async () => {
        const factory = vi.fn(() => ({
            run: async (): Promise<SyncResult> => ({
                status: 'auth_expired',
                accepted: 0,
                conflicts: 0,
                rejected: 0,
                retried: 0,
                pages: 0,
                reset: false,
            }),
        }));
        const { controller, root } = makeController(new FakeApi(), new FakeStore(), factory);

        await controller.start();

        await vi.waitFor(() => expect(controller.getState().authPaused).toBe(true));

        expect(root.textContent).toContain('session expired');
        expect(root.querySelector('a[href="/login?return_to=/counter"]')).not.toBeNull();
        expect(root.querySelector('[data-counter-sync]')).toBeNull();
        expect(root.querySelector<HTMLButtonElement>('[data-counter-new-intake]')?.disabled).toBe(true);
    });

    it('requires confirmation before discarding pending local work', async () => {
        const confirm = vi.fn().mockReturnValue(false);
        Object.defineProperty(window, 'confirm', { configurable: true, value: confirm });
        const { controller, store } = makeController();
        await controller.start();

        store.offlineCommands.push({
            key: 'fake|op-discard',
            scopeKey: 'fake-scope',
            opId: 'op-discard',
            repairId: 'repair-1',
            type: 'set_status',
            payload: {
                op_id: 'op-discard',
                type: 'set_status',
                repair_id: 'repair-1',
                expected_version: 1,
                data: { status: 'diagnosing' },
            },
            state: 'pending',
            baseVersion: 1,
            dependsOn: null,
            expectedVersion: 1,
            attempts: 0,
            nextAttemptAt: null,
            claimFence: null,
            error: null,
            createdAt: '2026-11-11T00:00:00.000Z',
        });

        await controller.discardPendingWork();

        expect(confirm).toHaveBeenCalled();
        expect(store.offlineCommands).toHaveLength(1);

        confirm.mockReturnValue(true);
        await controller.discardPendingWork();

        expect(store.offlineCommands).toHaveLength(0);
    });

    it('uses foreground online/focus triggers when Background Sync is unavailable', async () => {
        const factory = vi.fn(noopSyncFactory);
        const { controller } = makeController(new FakeApi(), new FakeStore(), factory);

        await controller.start();
        await vi.waitFor(() => expect(factory).toHaveBeenCalled());
        await controller.syncNow(true);

        factory.mockClear();
        window.dispatchEvent(new Event('online'));
        await vi.waitFor(() => expect(factory).toHaveBeenCalledTimes(1));
        await new Promise((resolve) => setTimeout(resolve, 50));

        factory.mockClear();
        window.dispatchEvent(new Event('focus'));
        await vi.waitFor(() => expect(factory).toHaveBeenCalledTimes(1));
    });

    it.each(['retrying', 'auth_expired'] as const)('ignores a stale %s sync result after a branch switch', async (status) => {
        let finishOld!: (result: SyncResult) => void;
        let calls = 0;
        const factory = vi.fn((options: SyncRunnerOptions): SyncRunnerPort => ({
            run: () => ++calls === 1 ? new Promise<SyncResult>((resolve) => { finishOld = resolve; }) : noopSyncFactory(options).run(),
        }));
        const { controller, root } = makeController(new FakeApi(), new FakeStore(), factory);
        await controller.start();
        await controller.selectBranch('branch-alpha-annex');
        finishOld({ status, accepted: 0, conflicts: 0, rejected: 0, retried: 1, pages: 0, reset: false });
        await vi.waitFor(() => expect(calls).toBeGreaterThanOrEqual(2));
        expect(controller.getState().scope?.branch.id).toBe('branch-alpha-annex');
        expect(controller.getState().authPaused).toBe(false);
        expect(root.textContent).not.toContain('The connection failed');
        expect(root.textContent).not.toContain('Your session expired');
    });

    it('runs the sync factory on startup and manual sync', async () => {
        const factory = vi.fn(noopSyncFactory);
        const { controller } = makeController(new FakeApi(), new FakeStore(), factory);

        await controller.start();
        await vi.waitFor(() => expect(factory).toHaveBeenCalled());

        const startupCalls = factory.mock.calls.length;

        await controller.syncNow(true);

        expect(factory).toHaveBeenCalledTimes(startupCalls + 1);
    });

    it('keeps keyboard focus on New intake when a background sync has no issues to display', async () => {
        const { controller, root } = makeController();
        await controller.start();
        await vi.waitFor(() => expect(controller.isBusyForUpdate().busy).toBe(false));
        const button = root.querySelector<HTMLButtonElement>('[data-counter-new-intake]')!;
        button.focus();

        await controller.syncNow(false);

        expect(document.activeElement).toBe(button);
        button.click();
        expect(root.querySelector('[data-intake-form]')).not.toBeNull();
    });

    it('reacts to shop selector changes', async () => {
        const { controller, root } = makeController();
        await controller.start();

        const select = root.querySelector<HTMLSelectElement>('[data-counter-shop]');
        expect(select).not.toBeNull();
        select!.value = 'beta-repairs';
        select!.dispatchEvent(new Event('change'));

        await vi.waitFor(() => {
            expect(controller.getState().scope?.shop.slug).toBe('beta-repairs');
            expect(controller.getState().status).toBe('ready');
        });
    });

    it('clears conflict state on reloadDetail and resolveIssueUseServer, and displays notices on detail', async () => {
        const api = new FakeApi();
        api.commandImpl = async () => {
            throw new CounterApiError(409, 'VERSION_CONFLICT', 'Changed.', {}, {
                current_version: 2,
                current_status: 'diagnosing',
            });
        };
        const { controller, root, store } = makeController(api);
        await controller.start();
        await controller.openDetail('repair-1');

        root.querySelector<HTMLButtonElement>('[data-counter-transition="in_progress"]')?.click();
        await vi.waitFor(() => expect(root.querySelector('[data-detail-conflict]')).not.toBeNull());

        await controller.reloadDetail();
        expect(controller.getState().conflict).toBeNull();
        expect(controller.getState().pendingStatus).toBeNull();
        expect(root.querySelector('[data-detail-conflict]')).toBeNull();

        store.offlineCommands[0].state = 'conflict';
        await controller.resolveDetailConflictUseServer();
        expect(controller.getState().conflict).toBeNull();
        expect(root.querySelector<HTMLElement>('[data-detail-notice]')?.hidden).toBe(false);
        expect(root.querySelector<HTMLElement>('[data-detail-notice]')?.textContent).toContain('Server state accepted');
    });

    it('populates open detail conflict from background sync and preserves visit search on background sync', async () => {
        const api = new FakeApi();
        let runCount = 0;
        const syncFactory = vi.fn((options: SyncRunnerOptions): SyncRunnerPort => ({
            run: async () => {
                runCount++;
                if (runCount === 2) {
                    await options.store.putCommand({
                        opId: 'bg-conflict',
                        repairId: 'repair-1',
                        type: 'set_status',
                        payload: { op_id: 'bg-conflict', type: 'set_status', repair_id: 'repair-1', expected_version: 2, data: { status: 'in_progress' } },
                        state: 'conflict',
                        baseVersion: 1,
                        dependsOn: null,
                        expectedVersion: 2,
                        attempts: 1,
                        nextAttemptAt: null,
                        claimFence: null,
                        error: { code: 'VERSION_CONFLICT', message: 'Conflict', details: { current_version: 3, current_status: 'diagnosing' } },
                    });
                    return { status: 'completed', accepted: 0, conflicts: 1, rejected: 0, retried: 0, pages: 1, reset: false };
                }
                return { status: 'completed', accepted: 0, conflicts: 0, rejected: 0, retried: 0, pages: 1, reset: false };
            },
        }));
        const { controller, root } = makeController(api, new FakeStore(), syncFactory);
        await controller.start();

        controller.openRepairVisit();
        const visitInput = root.querySelector<HTMLInputElement>('[data-visit-search]')!;
        expect(document.activeElement).toBe(visitInput);
        visitInput.value = 'RS-000001';
        await controller.syncNow(false);
        expect(root.querySelector<HTMLInputElement>('[data-visit-search]')?.value).toBe('RS-000001');
        expect(document.activeElement).toBe(visitInput);

        await controller.openDetail('repair-1');
        await controller.syncNow(false);
        expect(controller.getState().conflict).toEqual({
            current_version: 3,
            current_status: 'diagnosing',
            attempted_version: 2,
        });
        expect(root.querySelector('[data-detail-conflict]')).not.toBeNull();
    });

    it('requires confirmation before marking collected and closes mobile menu on outside click', async () => {
        const confirm = vi.fn().mockReturnValue(false);
        Object.defineProperty(window, 'confirm', { configurable: true, value: confirm });
        const api = new FakeApi();
        api.repairImpl = async (repairId) => ({
            settings_revision: 1,
            repair: detailFor(repairId, { allowed_transitions: ['collected'] }),
        });
        const { controller, root } = makeController(api);
        await controller.start();

        const menu = root.querySelector<HTMLDetailsElement>('[data-workspace-menu]')!;
        menu.open = true;
        document.body.dispatchEvent(new Event('pointerdown', { bubbles: true }));
        expect(menu.open).toBe(false);

        await controller.openDetail('repair-1');
        root.querySelector<HTMLButtonElement>('[data-counter-transition="collected"]')?.click();
        expect(confirm).toHaveBeenCalledTimes(1);
        expect(api.commandCalls).toHaveLength(0);
    });
});
