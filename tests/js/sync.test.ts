import { describe, expect, it, vi } from 'vitest';
import { CounterApiError, type CounterApiPort } from '../../resources/counter/api';
import { SyncRunner } from '../../resources/counter/sync';
import type {
    CounterStorageScope,
    IntakeDraftPayload,
    PendingIntakeSummary,
    StoredCommand,
    StoredCounterScope,
    StoredCursor,
    StoredReceipt,
    StoredRepairSummary,
    SyncClaim,
} from '../../resources/counter/storage';
import type { CommandReceipt, CounterBootstrap, CounterCatalogResponse, CounterChangesPage, CounterCommandPayload, CounterRepairDetail, CounterSession, TrackingLinkResponse } from '../../resources/counter/types';

class SyncStore {
    public async getCatalog(): Promise<null> {
        return null;
    }

    public async putCatalog(): Promise<void> {}

    public commands: StoredCommand[] = [];
    public receipts: StoredReceipt[] = [];
    public summaries: StoredRepairSummary[] = [];
    public lock: SyncClaim | null = null;
    public current = true;
    public claimed = 0;
    public released = 0;
    public cursor: StoredCursor | null = null;
    public savedBootstrap: CounterBootstrap | null = null;

    public async claimSyncLock(ownerId: string, ttlMs = 30_000): Promise<SyncClaim | null> {
        this.claimed++;

        if (this.lock && Date.parse(this.lock.expiresAt) > Date.now() && this.lock.ownerId !== ownerId) {
            return null;
        }

        this.lock = { ownerId, fence: (this.lock?.fence ?? 0) + 1, expiresAt: new Date(Date.now() + ttlMs).toISOString() };

        return this.lock;
    }

    public async isSyncLockCurrent(): Promise<boolean> {
        return this.current;
    }

    public async releaseSyncLock(): Promise<void> {
        this.released++;
        this.lock = null;
    }

    public async listCommands(): Promise<StoredCommand[]> {
        return this.commands;
    }

    public async updateCommandState(
        opId: string,
        state: StoredCommand['state'],
        _claim?: SyncClaim,
        retry?: { attempts: number; nextAttemptAt: string | null },
        error?: StoredCommand['error'],
    ): Promise<void> {
        const command = this.commands.find((candidate) => candidate.opId === opId);

        if (!command) {
            throw new Error('Missing command.');
        }

        command.state = state;

        if (retry) {
            command.attempts = retry.attempts;
            command.nextAttemptAt = retry.nextAttemptAt;
        }

        if (error !== undefined) {
            command.error = error;
        }
    }

    public async putReceipt(receipt: Omit<StoredReceipt, 'key' | 'scopeKey' | 'storedAt'>): Promise<void> {
        this.receipts.push({
            ...receipt,
            key: `scope|${receipt.opId}`,
            scopeKey: 'scope',
            storedAt: new Date().toISOString(),
        });
    }

    public async putSummary(summary: Omit<StoredRepairSummary, 'key' | 'scopeKey'>): Promise<void> {
        this.summaries = [{
            ...summary,
            key: `scope|${summary.repairId}`,
            scopeKey: 'scope',
        }, ...this.summaries.filter((item) => item.repairId !== summary.repairId)];
    }

    public async completeCommand(
        opId: string,
        claim: SyncClaim,
        receipt: Omit<StoredReceipt, 'key' | 'scopeKey' | 'storedAt'>,
        summary: Omit<StoredRepairSummary, 'key' | 'scopeKey'>,
    ): Promise<void> {
        const command = this.commands.find((candidate) => candidate.opId === opId);

        if (command) {
            command.state = 'accepted';
            command.claimFence = claim.fence;
        }

        await this.putReceipt(receipt);
        await this.putSummary(summary);
    }

    public async resolveCommand(_opId: string, _resolution: 'use_server' | 'replace'): Promise<void> {}

    public async prepareIdentity(_userId: number): Promise<boolean> { return false; }

    public async discardPendingWork(): Promise<void> {
        this.commands = [];
        this.summaries = this.summaries.filter((summary) => !summary.pending);
    }

    public async deleteSummary(repairId: string): Promise<void> {
        this.summaries = this.summaries.filter((summary) => summary.repairId !== repairId);
    }

    public async applyChanges(page: CounterChangesPage): Promise<{ applied: number; skipped: number }> {
        let applied = 0;
        let skipped = 0;

        for (const change of page.changes) {
            const existing = this.summaries.find((summary) => summary.repairId === change.repair_id);

            if (existing && existing.version > change.repair_version) {
                skipped++;

                continue;
            }

            if (change.kind === 'removal') {
                this.summaries = this.summaries.filter((summary) => summary.repairId !== change.repair_id);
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

    public async listSummaries(): Promise<StoredRepairSummary[]> {
        return this.summaries;
    }

    // Unused CounterStorePort methods.
    public async openScope(_scope: CounterStorageScope): Promise<void> {}
    public async closeScope(): Promise<void> {}
    public async saveBootstrap(bootstrap: CounterBootstrap): Promise<void> {
        this.savedBootstrap = bootstrap;
    }
    public async getCursor(): Promise<StoredCursor | null> { return this.cursor; }
    public async saveLastSession(_session: CounterSession): Promise<void> {}
    public async getLastSession(): Promise<CounterSession | null> { return null; }
    public async clearLastSession(): Promise<void> {}
    public async saveLastScope(_userId: number, _scope: StoredCounterScope): Promise<void> {}
    public async getLastScope(_userId: number): Promise<StoredCounterScope | null> { return null; }
    public async clearLastScope(_userId: number): Promise<void> {}
    public async saveOfflineIntake(_command: Omit<StoredCommand, 'key' | 'scopeKey' | 'createdAt'>, _summary: PendingIntakeSummary): Promise<void> {}
    public async putCommand(command: Omit<StoredCommand, 'key' | 'scopeKey' | 'createdAt'>): Promise<void> {
        this.commands.push({ ...command, key: `scope|${command.opId}`, scopeKey: 'scope', createdAt: new Date().toISOString() });
    }
    public async putDraft(_draftId: string, _payload: IntakeDraftPayload): Promise<void> {}
    public async deleteDraft(_draftId: string): Promise<void> {}
}

class SyncApi implements CounterApiPort {
    public async lookup() { return { customers: [], repairs: [] }; }
    public calls: Array<{ payload: CounterCommandPayload; opId: string }> = [];
    public impl: (payload: CounterCommandPayload) => Promise<CommandReceipt> = async (payload) => ({
        op_id: payload.op_id,
        repair_id: payload.repair_id,
        version: payload.type === 'set_status' ? payload.expected_version + 1 : 1,
        reference: 'RS-000010',
        accepted_at: '2026-11-11T00:00:00+00:00',
    });

    public async catalog(): Promise<CounterCatalogResponse> {
        return { data: [], meta: { count: 0, limit: 20 } };
    }

    public async command(_shopSlug: string, _branchId: string, payload: CounterCommandPayload): Promise<CommandReceipt> {
        this.calls.push({ payload, opId: payload.op_id });

        return this.impl(payload);
    }

    public changesImpl: (after: string) => Promise<CounterChangesPage> = async (after) => ({
        changes: [],
        next_cursor: after,
        has_more: false,
        settings_revision: 1,
        lease_expires_at: '2099-11-11T00:00:00+00:00',
    });
    public bootstrapImpl: () => Promise<CounterBootstrap> = async () => ({
        shop: { id: 'shop-alpha', slug: 'alpha-repairs', name: 'Alpha Repairs' },
        branch: { id: 'branch-alpha-main', name: 'Alpha Main' },
        settings_revision: 1,
        cursor: '9',
        recent: [],
        statuses: [],
        server_time: '2026-11-11T00:00:00+00:00',
        lease_expires_at: '2099-11-11T00:00:00+00:00',
    });

    public async changes(_shopSlug: string, _branchId: string, after: string): Promise<CounterChangesPage> {
        return this.changesImpl(after);
    }

    public async session(): Promise<CounterSession> { throw new Error('Unused'); }
    public async bootstrap(): Promise<CounterBootstrap> { return this.bootstrapImpl(); }
    public async repair(): Promise<CounterRepairDetail> { throw new Error('Unused'); }
    public async trackingLink(): Promise<TrackingLinkResponse> { throw new Error('Unused'); }
    public async logout(): Promise<void> {}
}

let sequence = 0;

function command(overrides: Partial<StoredCommand> = {}): StoredCommand {
    const opId = overrides.opId ?? `op-${++sequence}`;
    const repairId = overrides.repairId ?? 'repair-1';
    const expectedVersion = overrides.expectedVersion ?? 1;

    return {
        key: `scope|${opId}`,
        scopeKey: 'scope',
        opId,
        repairId,
        type: 'set_status',
        payload: {
            op_id: opId,
            type: 'set_status',
            repair_id: repairId,
            expected_version: expectedVersion,
            data: { status: 'diagnosing' },
        },
        state: 'pending',
        baseVersion: 1,
        dependsOn: null,
        expectedVersion,
        attempts: 0,
        nextAttemptAt: null,
        claimFence: null,
                error: null,
        createdAt: `2026-11-11T00:00:0${sequence}.000Z`,
        ...overrides,
    };
}

function intake(): StoredCommand {
    return command({
        opId: 'op-intake',
        repairId: 'repair-new',
        type: 'intake',
        payload: {
            op_id: 'op-intake',
            type: 'intake',
            repair_id: 'repair-new',
            expected_version: null,
            data: {
                customer: { name: 'Sync Customer', phone: null },
                device: { type: 'phone', brand: 'Example', model: 'Sync Demo', lock_state: 'unknown' },
                complaint: 'No power',
                condition_note: null,
                sms_opt_in: false,
            },
        },
        baseVersion: 0,
        expectedVersion: null,
        createdAt: '2026-11-11T00:00:00.000Z',
    });
}

function runner(store: SyncStore, api: SyncApi, now: () => number = () => Date.now()): SyncRunner {
    return new SyncRunner({
        store,
        api,
        shopSlug: 'alpha-repairs',
        branchId: 'branch-alpha-main',
        scopeKey: '7|shop-alpha|branch-alpha-main',
        csrfToken: 'csrf',
        ownerId: 'owner-tab-1',
        now,
    });
}

describe('single-writer sync runner', () => {
    it('drains an intake before its dependent status and stores receipts', async () => {
        const store = new SyncStore();
        const api = new SyncApi();
        const status = command({
            opId: 'op-status',
            repairId: 'repair-new',
            dependsOn: 'op-intake',
            baseVersion: 0,
            expectedVersion: 1,
            createdAt: '2026-11-11T00:00:01.000Z',
        });
        store.commands = [status, intake()];
        store.summaries = [{
            key: 'scope|repair-new',
            scopeKey: 'scope',
            repairId: 'repair-new',
            reference: 'LOCAL-ABC123',
            deviceSummary: 'Example Sync Demo',
            status: 'received',
            version: 1,
            updatedAt: '2026-11-11T00:00:00.000Z',
            pending: true,
            localReference: 'LOCAL-ABC123',
        }];

        const result = await runner(store, api).run();

        expect(result).toMatchObject({ status: 'completed', accepted: 2, conflicts: 0, rejected: 0 });
        expect(api.calls.map((call) => call.payload.type)).toEqual(['intake', 'set_status']);
        expect(store.receipts).toHaveLength(2);
        expect(store.commands.every((item) => item.state === 'accepted')).toBe(true);
        expect(store.summaries[0]).toMatchObject({
            reference: 'RS-000010',
            pending: false,
            status: 'diagnosing',
            version: 2,
        });
        expect(store.claimed).toBe(1);
        expect(store.released).toBe(1);
    });

    it('marks a command sending while the request is in flight', async () => {
        const store = new SyncStore();
        const api = new SyncApi();
        store.commands = [command({ opId: 'op-sending' })];
        let resolveReceipt: (receipt: CommandReceipt) => void = () => {};
        api.impl = async (payload) => new Promise<CommandReceipt>((resolve) => {
            resolveReceipt = resolve;
            void payload;
        });

        const running = runner(store, api).run();

        await vi.waitFor(() => expect(store.commands[0].state).toBe('syncing'));

        resolveReceipt({
            op_id: 'op-sending',
            repair_id: 'repair-1',
            version: 2,
            reference: 'RS-000010',
            accepted_at: '2026-11-11T00:00:00+00:00',
        });

        const result = await running;

        expect(result.accepted).toBe(1);
        expect(store.commands[0].state).toBe('accepted');
    });

    it('refuses to run when another tab holds the lease', async () => {
        const store = new SyncStore();
        store.lock = {
            ownerId: 'other-tab',
            fence: 1,
            expiresAt: new Date(Date.now() + 30_000).toISOString(),
        };
        store.commands = [command()];

        const result = await runner(store, new SyncApi()).run();

        expect(result.status).toBe('locked');
        expect(store.claimed).toBe(1);
    });

    it('stops without writing accepted state when the lease was lost', async () => {
        const store = new SyncStore();
        store.current = false;
        store.commands = [command()];

        const result = await runner(store, new SyncApi()).run();

        expect(result.status).toBe('lease_lost');
        expect(store.commands[0].state).toBe('pending');
    });

    it('replays the same operation ID after a lost response and backs off', async () => {
        let now = Date.parse('2026-11-11T00:00:00.000Z');
        const store = new SyncStore();
        const api = new SyncApi();
        const original = command({ opId: 'op-lost', repairId: 'repair-1' });
        store.commands = [original];
        let first = true;
        api.impl = async (payload) => {
            if (first) {
                first = false;
                throw new TypeError('Connection reset.');
            }

            return {
                op_id: payload.op_id,
                repair_id: payload.repair_id,
                version: 2,
                reference: 'RS-000010',
                accepted_at: '2026-11-11T00:00:02+00:00',
            };
        };

        const firstRun = await runner(store, api, () => now).run();

        expect(firstRun.status).toBe('retrying');
        expect(firstRun.retried).toBe(1);
        expect(store.commands[0].state).toBe('pending');
        expect(store.commands[0].attempts).toBe(1);
        expect(store.commands[0].nextAttemptAt).toBe(new Date(now + 4_000).toISOString());

        now += 4_001;

        const secondRun = await runner(store, api, () => now).run();

        expect(secondRun.status).toBe('completed');
        expect(secondRun.accepted).toBe(1);
        expect(api.calls).toHaveLength(2);
        expect(api.calls[1].opId).toBe('op-lost');
        expect(store.commands[0].state).toBe('accepted');
    });

    it('pulls delta pages until caught up', async () => {
        const store = new SyncStore();
        const api = new SyncApi();
        store.cursor = {
            scopeKey: 'scope',
            cursor: '1',
            settingsRevision: 1,
            leaseExpiresAt: '2099-11-11T00:00:00+00:00',
            serverTime: '2026-11-11T00:00:00+00:00',
            updatedAt: '2026-11-11T00:00:00+00:00',
            bootstrap: (await api.bootstrapImpl()),
            capturedAt: '2026-11-11T00:00:00+00:00',
            clockFloor: '2026-11-11T00:00:00+00:00',
            bootstrapReady: true,
            precacheReady: false,
            summaryCount: 0,
        };
        api.changesImpl = async (after) => after === '1'
            ? {
                changes: [{
                    seq: '2',
                    kind: 'upsert',
                    repair_id: 'repair-1',
                    repair_version: 2,
                    repair: {
                        repair_id: 'repair-1',
                        reference: 'RS-000001',
                        device_summary: 'Example Demo',
                        status: 'diagnosing',
                        version: 2,
                        updated_at: '2026-11-11T00:00:01+00:00',
                    },
                }],
                next_cursor: '2',
                has_more: true,
                settings_revision: 1,
                lease_expires_at: '2099-11-11T00:00:00+00:00',
            }
            : {
                changes: [{
                    seq: '3',
                    kind: 'removal',
                    repair_id: 'repair-1',
                    repair_version: 3,
                    repair: null,
                }],
                next_cursor: '3',
                has_more: false,
                settings_revision: 1,
                lease_expires_at: '2099-11-11T00:00:00+00:00',
            };

        const result = await runner(store, api).run();

        expect(result.status).toBe('completed');
        expect(result.pages).toBe(2);
        expect(store.summaries).toEqual([]);
        expect(store.released).toBe(1);
    });

    it('resets from bootstrap on RESET_REQUIRED while retaining queued work', async () => {
        const store = new SyncStore();
        const api = new SyncApi();
        store.commands = [command({ opId: 'op-retained', nextAttemptAt: '2099-01-01T00:00:00+00:00' })];
        api.changesImpl = async () => {
            throw new CounterApiError(409, 'RESET_REQUIRED', 'Cursor too old.');
        };

        const result = await runner(store, api).run();

        expect(result.status).toBe('completed');
        expect(result.reset).toBe(true);
        expect(store.savedBootstrap?.cursor).toBe('9');
        expect(store.commands[0].state).toBe('pending');
        expect(store.commands[0].opId).toBe('op-retained');
    });

    it('pauses on authentication expiry and leaves the command pending', async () => {
        const store = new SyncStore();
        const api = new SyncApi();
        store.commands = [command({ opId: 'op-auth' })];
        api.impl = async () => {
            throw new CounterApiError(401, 'UNAUTHENTICATED', 'Sign in.');
        };

        const result = await runner(store, api).run();

        expect(result.status).toBe('auth_expired');
        expect(store.commands[0].state).toBe('pending');
    });

    it('rejects a revoked or forbidden write after reconnect', async () => {
        const store = new SyncStore();
        const api = new SyncApi();
        store.commands = [command({ opId: 'op-revoked' })];
        api.impl = async () => {
            throw new CounterApiError(403, 'FORBIDDEN', 'Branch access was revoked.');
        };

        const result = await runner(store, api).run();

        expect(result.status).toBe('completed');
        expect(result.rejected).toBe(1);
        expect(store.commands[0].state).toBe('rejected');
        expect(store.commands[0].error).toMatchObject({ code: 'FORBIDDEN' });
    });

    it('continues with independent repairs after a conflict', async () => {
        const store = new SyncStore();
        const api = new SyncApi();
        const conflicting = command({
            opId: 'op-conflict',
            repairId: 'repair-1',
            createdAt: '2026-11-11T00:00:00.000Z',
        });
        const independent = command({
            opId: 'op-independent',
            repairId: 'repair-2',
            createdAt: '2026-11-11T00:00:01.000Z',
        });
        store.commands = [conflicting, independent];
        api.impl = async (payload) => {
            if (payload.repair_id === 'repair-1') {
                throw new CounterApiError(409, 'VERSION_CONFLICT', 'Conflict.', {}, {
                    current_version: 2,
                    current_status: 'diagnosing',
                });
            }

            return {
                op_id: payload.op_id,
                repair_id: payload.repair_id,
                version: 2,
                reference: 'RS-000011',
                accepted_at: '2026-11-11T00:00:02+00:00',
            };
        };

        const result = await runner(store, api).run();

        expect(result).toMatchObject({ status: 'completed', accepted: 1, conflicts: 1 });
        expect(store.commands[0].state).toBe('conflict');
        expect(store.commands[0].error).toMatchObject({
            code: 'VERSION_CONFLICT',
            details: { current_version: 2, current_status: 'diagnosing' },
        });
        expect(store.commands[1].state).toBe('accepted');
    });
});
