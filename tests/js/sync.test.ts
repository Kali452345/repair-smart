import { describe, expect, it } from 'vitest';
import { CounterApiError, type CounterApiPort } from '../../resources/counter/api';
import { SyncRunner } from '../../resources/counter/sync';
import type {
    CounterStorageScope,
    IntakeDraftPayload,
    PendingIntakeSummary,
    StoredCommand,
    StoredCursor,
    StoredReceipt,
    StoredRepairSummary,
    SyncClaim,
} from '../../resources/counter/storage';
import type { CommandReceipt, CounterBootstrap, CounterCommandPayload, CounterRepairDetail, CounterSession, TrackingLinkResponse } from '../../resources/counter/types';

class SyncStore {
    public commands: StoredCommand[] = [];
    public receipts: StoredReceipt[] = [];
    public summaries: StoredRepairSummary[] = [];
    public lock: SyncClaim | null = null;
    public current = true;
    public claimed = 0;
    public released = 0;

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

    public async listSummaries(): Promise<StoredRepairSummary[]> {
        return this.summaries;
    }

    // Unused CounterStorePort methods.
    public async openScope(_scope: CounterStorageScope): Promise<void> {}
    public async closeScope(): Promise<void> {}
    public async saveBootstrap(_bootstrap: CounterBootstrap): Promise<void> {}
    public async getCursor(): Promise<StoredCursor | null> { return null; }
    public async saveOfflineIntake(_command: Omit<StoredCommand, 'key' | 'scopeKey' | 'createdAt'>, _summary: PendingIntakeSummary): Promise<void> {}
    public async putCommand(command: Omit<StoredCommand, 'key' | 'scopeKey' | 'createdAt'>): Promise<void> {
        this.commands.push({ ...command, key: `scope|${command.opId}`, scopeKey: 'scope', createdAt: new Date().toISOString() });
    }
    public async putDraft(_draftId: string, _payload: IntakeDraftPayload): Promise<void> {}
    public async deleteDraft(_draftId: string): Promise<void> {}
}

class SyncApi implements CounterApiPort {
    public calls: Array<{ payload: CounterCommandPayload; opId: string }> = [];
    public impl: (payload: CounterCommandPayload) => Promise<CommandReceipt> = async (payload) => ({
        op_id: payload.op_id,
        repair_id: payload.repair_id,
        version: payload.type === 'set_status' ? payload.expected_version + 1 : 1,
        reference: 'RS-000010',
        accepted_at: '2026-11-11T00:00:00+00:00',
    });

    public async command(_shopSlug: string, _branchId: string, payload: CounterCommandPayload): Promise<CommandReceipt> {
        this.calls.push({ payload, opId: payload.op_id });

        return this.impl(payload);
    }

    public async session(): Promise<CounterSession> { throw new Error('Unused'); }
    public async bootstrap(): Promise<CounterBootstrap> { throw new Error('Unused'); }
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
        expect(store.commands[1].state).toBe('accepted');
    });
});
