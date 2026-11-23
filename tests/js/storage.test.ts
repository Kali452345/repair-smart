import { IDBFactory } from 'fake-indexeddb';
import { beforeEach, describe, expect, it } from 'vitest';
import {
    CounterStorageError,
    CounterStore,
    DATABASE_VERSION,
    leaseState,
    MAX_STORED_SUMMARIES,
    toStorageError,
    type CounterStorageScope,
} from '../../resources/counter/storage';
import type { CounterBootstrap, CounterChangesPage, CounterSession } from '../../resources/counter/types';

const alphaMain: CounterStorageScope = {
    userId: 7,
    shopId: 'shop-alpha',
    shopSlug: 'alpha-repairs',
    branchId: 'branch-alpha-main',
    branchName: 'Alpha Main',
};

const alphaAnnex: CounterStorageScope = {
    ...alphaMain,
    branchId: 'branch-alpha-annex',
    branchName: 'Alpha Annex',
};

const betaMain: CounterStorageScope = {
    userId: 7,
    shopId: 'shop-beta',
    shopSlug: 'beta-repairs',
    branchId: 'branch-beta-main',
    branchName: 'Beta Main',
};

let factory: IDBFactory;
let databaseName: string;
let store: CounterStore;

beforeEach(() => {
    factory = new IDBFactory();
    databaseName = `repair-smart-test-${crypto.randomUUID()}`;
    store = new CounterStore(factory, databaseName);
});

describe('counter IndexedDB storage', () => {
    it('isolates summaries, drafts, commands, receipts and cursors by branch and shop', async () => {
        await store.openScope(alphaMain);

        await store.saveBootstrap(bootstrapFor());
        await store.putDraft('intake', draftFor('Alpha Draft'));
        await store.putCommand({
            opId: 'op-alpha',
            repairId: 'repair-alpha',
            type: 'intake',
            state: 'pending',
            baseVersion: 0,
            dependsOn: null,
            expectedVersion: null,
            attempts: 0,
            nextAttemptAt: null,
            claimFence: null,
                error: null,
            payload: {
                op_id: 'op-alpha',
                type: 'intake',
                repair_id: 'repair-alpha',
                expected_version: null,
                data: {
                    customer: { name: 'Alpha Draft', phone: null },
                    device: { type: 'phone', brand: 'Example', model: 'Demo 1', lock_state: 'unknown' },
                    complaint: 'Will not charge',
                    condition_note: null,
                    sms_opt_in: false,
                },
            },
        });
        await store.putReceipt({
            opId: 'op-alpha',
            repairId: 'repair-alpha',
            version: 1,
            reference: 'RS-000001',
            acceptedAt: '2026-11-10T12:00:00+00:00',
        });
        expect(await store.listSummaries()).toHaveLength(1);
        expect((await store.getDraft('intake'))?.payload.customerName).toBe('Alpha Draft');
        expect(await store.listCommands()).toHaveLength(1);
        expect((await store.getReceipt('op-alpha'))?.reference).toBe('RS-000001');
        expect((await store.getCursor())?.cursor).toBe('1');
        expect((await store.getCursor())?.summaryCount).toBe(1);
        expect((await store.getCursor())?.precacheReady).toBe(false);

        await store.openScope(alphaAnnex);
        expect(await store.listSummaries()).toEqual([]);
        expect(await store.getDraft('intake')).toBeNull();
        expect(await store.listCommands()).toEqual([]);
        expect(await store.getReceipt('op-alpha')).toBeNull();
        expect(await store.getCursor()).toBeNull();

        await store.putDraft('intake', draftFor('Annex Draft'));
        expect((await store.getDraft('intake'))?.payload.customerName).toBe('Annex Draft');

        await store.openScope(betaMain);
        expect(await store.getDraft('intake')).toBeNull();

        await store.openScope(alphaMain);
        expect((await store.getDraft('intake'))?.payload.customerName).toBe('Alpha Draft');
        expect((await store.getReceipt('op-alpha'))?.reference).toBe('RS-000001');
    });

    it('persists data and the schema version across a reopen', async () => {
        await store.openScope(alphaMain);
        await store.putDraft('intake', draftFor('Persistent Draft'));
        await store.close();

        const reopened = new CounterStore(factory, databaseName);
        await reopened.openScope(alphaMain);

        expect((await reopened.getDraft('intake'))?.payload.customerName).toBe('Persistent Draft');
        expect(await reopened.getMetadata('schema_version')).toBe(DATABASE_VERSION);

        await reopened.close();
    });

    it('caps stored summaries and replaces the previous working set atomically', async () => {
        await store.openScope(alphaMain);

        const bootstrap = bootstrapFor();
        bootstrap.recent = Array.from({ length: MAX_STORED_SUMMARIES + 5 }, (_, index) => ({
            repair_id: `repair-${index}`,
            reference: `RS-${String(index).padStart(6, '0')}`,
            device_summary: 'Example Demo',
            status: 'received',
            version: 1,
            updated_at: '2026-11-10T12:00:00+00:00',
        }));

        await store.saveBootstrap(bootstrap);

        expect(await store.listSummaries()).toHaveLength(MAX_STORED_SUMMARIES);
        expect((await store.getCursor())?.summaryCount).toBe(MAX_STORED_SUMMARIES);
        expect((await store.getCursor())?.bootstrapReady).toBe(true);
        expect((await store.getCursor())?.precacheReady).toBe(false);

        const replacement = bootstrapFor();
        replacement.recent = [{
            repair_id: 'repair-replacement',
            reference: 'RS-999999',
            device_summary: 'Replacement Demo',
            status: 'diagnosing',
            version: 2,
            updated_at: '2026-11-10T13:00:00+00:00',
        }];

        await store.saveBootstrap(replacement);

        const summaries = await store.listSummaries();

        expect(summaries).toHaveLength(1);
        expect(summaries[0].repairId).toBe('repair-replacement');
    });

    it('evaluates the 24-hour lease, clock floor, and retained queued work', async () => {
        await store.openScope(alphaMain);
        await store.saveBootstrap(bootstrapFor());
        await store.putCommand({
            opId: 'op-retained',
            repairId: 'repair-alpha',
            type: 'intake',
            state: 'pending',
            baseVersion: 0,
            dependsOn: null,
            expectedVersion: null,
            attempts: 0,
            nextAttemptAt: null,
            claimFence: null,
                error: null,
            payload: {
                op_id: 'op-retained',
                type: 'intake',
                repair_id: 'repair-alpha',
                expected_version: null,
                data: {
                    customer: { name: 'Retained', phone: null },
                    device: { type: 'phone', brand: 'Example', model: 'Demo 1', lock_state: 'unknown' },
                    complaint: 'Will not charge',
                    condition_note: null,
                    sms_opt_in: false,
                },
            },
        });

        const cursor = await store.getCursor();

        expect(cursor).not.toBeNull();
        expect(leaseState(cursor, Date.now())).toBe('valid');
        expect(leaseState(cursor, Date.parse('2100-11-11T12:00:00+00:00'))).toBe('expired');
        expect(leaseState(cursor, Date.parse(cursor!.clockFloor) - 10 * 60 * 1000)).toBe('clock_rollback');
        expect(leaseState(null)).toBe('missing');
        expect(await store.listCommands()).toHaveLength(1);
    });

    it('persists an offline intake command and optimistic summary across a reload', async () => {
        await store.openScope(alphaMain);
        await store.putDraft('intake', draftFor('Offline Draft'));

        await store.saveOfflineIntake({
            opId: 'op-offline',
            repairId: 'repair-offline',
            type: 'intake',
            state: 'pending',
            baseVersion: 0,
            dependsOn: null,
            expectedVersion: null,
            attempts: 0,
            nextAttemptAt: null,
            claimFence: null,
                error: null,
            payload: {
                op_id: 'op-offline',
                type: 'intake',
                repair_id: 'repair-offline',
                expected_version: null,
                data: {
                    customer: { name: 'Offline Customer', phone: null },
                    device: { type: 'phone', brand: 'Example', model: 'Offline Demo', lock_state: 'unknown' },
                    complaint: 'No power',
                    condition_note: null,
                    sms_opt_in: false,
                },
            },
        }, {
            repairId: 'repair-offline',
            reference: 'LOCAL-ABC123',
            deviceSummary: 'Example Offline Demo',
            status: 'received',
            version: 1,
            updatedAt: '2026-11-11T00:00:00+00:00',
            localReference: 'LOCAL-ABC123',
        });

        expect(await store.getDraft('intake')).toBeNull();
        expect(await store.listCommands()).toHaveLength(1);
        expect((await store.listSummaries())[0]).toMatchObject({
            repairId: 'repair-offline',
            reference: 'LOCAL-ABC123',
            pending: true,
            localReference: 'LOCAL-ABC123',
        });

        await store.close();

        const reopened = new CounterStore(factory, databaseName);
        await reopened.openScope(alphaMain);

        const commands = await reopened.listCommands();
        const summaries = await reopened.listSummaries();

        expect(commands).toHaveLength(1);
        expect(commands[0].state).toBe('pending');
        expect(commands[0].payload.type).toBe('intake');
        expect(summaries[0].pending).toBe(true);
        expect(summaries[0].localReference).toBe('LOCAL-ABC123');
        expect(summaries[0]).not.toHaveProperty('trackingLinkAvailable');

        await reopened.saveBootstrap(bootstrapFor());

        const merged = await reopened.listSummaries();

        expect(merged).toHaveLength(2);
        expect(merged.some((summary) => summary.repairId === 'repair-offline' && summary.pending)).toBe(true);
        expect(merged.some((summary) => summary.repairId === 'repair-alpha' && !summary.pending)).toBe(true);

        await reopened.close();
    });

    it('keeps a pending status summary over a later server bootstrap for the same repair', async () => {
        await store.openScope(alphaMain);
        await store.saveBootstrap(bootstrapFor());
        await store.putSummary({
            repairId: 'repair-alpha',
            reference: 'RS-000001',
            deviceSummary: 'Example Demo 1',
            status: 'diagnosing',
            version: 2,
            updatedAt: '2026-11-11T00:00:00+00:00',
            pending: true,
            localReference: null,
        });

        await store.saveBootstrap(bootstrapFor());

        const summaries = await store.listSummaries();
        const row = summaries.find((summary) => summary.repairId === 'repair-alpha');

        expect(summaries).toHaveLength(1);
        expect(row).toMatchObject({
            status: 'diagnosing',
            version: 2,
            pending: true,
        });
    });

    it('allows one sync claim and fences stale writers', async () => {
        await store.openScope(alphaMain);
        await store.putCommand({
            opId: 'op-claim',
            repairId: 'repair-alpha',
            type: 'intake',
            state: 'pending',
            baseVersion: 0,
            dependsOn: null,
            expectedVersion: null,
            attempts: 0,
            nextAttemptAt: null,
            claimFence: null,
                error: null,
            payload: {
                op_id: 'op-claim',
                type: 'intake',
                repair_id: 'repair-alpha',
                expected_version: null,
                data: {
                    customer: { name: 'Claim Customer', phone: null },
                    device: { type: 'phone', brand: 'Example', model: 'Demo 1', lock_state: 'unknown' },
                    complaint: 'No power',
                    condition_note: null,
                    sms_opt_in: false,
                },
            },
        });

        const first = await store.claimSyncLock('tab-one');

        expect(first).not.toBeNull();
        await expect(store.claimSyncLock('tab-two')).resolves.toBeNull();
        expect(await store.isSyncLockCurrent(first!)).toBe(true);

        await expect(store.updateCommandState('op-claim', 'accepted', { ...first!, fence: first!.fence + 10 }))
            .rejects.toMatchObject({ code: 'SYNC_LEASE_LOST' });

        await store.updateCommandState('op-claim', 'pending', first!, {
            attempts: 1,
            nextAttemptAt: '2026-11-11T00:00:04.000Z',
        });

        const command = await store.getCommand('op-claim');

        expect(command).toMatchObject({
            state: 'pending',
            attempts: 1,
            nextAttemptAt: '2026-11-11T00:00:04.000Z',
            claimFence: first!.fence,
        });

        await store.releaseSyncLock(first!);
        expect(await store.isSyncLockCurrent(first!)).toBe(false);

        const second = await store.claimSyncLock('tab-two');

        expect(second).not.toBeNull();
        expect(second!.fence).toBe(first!.fence + 1);
        await expect(store.updateCommandState('op-claim', 'accepted', first!))
            .rejects.toMatchObject({ code: 'SYNC_LEASE_LOST' });
    });

    it.each(['owner', 'front_desk', 'technician'] as const)('persists the %s session and scope across reopen and clears them', async (role) => {
        await store.openScope(alphaMain);
        const session = sessionFor();
        session.shops[0].role = role;
        await store.saveLastSession(session);
        await store.saveLastScope(7, {
            shopSlug: 'alpha-repairs',
            branchId: 'branch-alpha-main',
        });
        await store.close();

        const reopened = new CounterStore(factory, databaseName);
        await reopened.openScope(alphaMain);

        expect((await reopened.getLastSession())?.user.id).toBe(7);
        expect((await reopened.getLastSession())?.csrf_token).toBe('csrf-token');
        expect((await reopened.getLastSession())?.shops[0].role).toBe(role);
        expect((await reopened.getLastSession())?.shops[0].branches[0].id).toBe('branch-alpha-main');
        expect(await reopened.getLastScope(7)).toEqual({
            shopSlug: 'alpha-repairs',
            branchId: 'branch-alpha-main',
        });
        expect(await reopened.getLastScope(8)).toBeNull();

        await reopened.clearLastSession();
        await reopened.clearLastScope(7);

        expect(await reopened.getLastSession()).toBeNull();
        expect(await reopened.getLastScope(7)).toBeNull();

        await reopened.close();
    });

    it('migrates a version 1 database forward without dropping queued commands or drafts', async () => {
        await createVersionOneDatabase(factory, databaseName);

        const migrated = new CounterStore(factory, databaseName);
        await migrated.openScope(alphaMain);

        const commands = await migrated.listCommands();
        const drafts = await migrated.getMetadata('drafts');

        expect(commands).toHaveLength(1);
        expect(commands[0].opId).toBe('op-old-schema');
        expect(commands[0].state).toBe('pending');
        expect(drafts).toBeNull();
        expect(await migrated.getMetadata('schema_version')).toBe(DATABASE_VERSION);
        expect(await migrated.getMetadata('schema_migrated_from')).toBe(1);

        await migrated.putCatalog([{
            id: 'catalog-after-migration',
            slug: 'catalog-after-migration',
            device_type: 'phone',
            make: 'Example',
            model: 'Migrated Catalog',
            variant: null,
            key_specs: {},
            image: null,
        }]);

        expect((await migrated.getCatalog())?.entries[0].model).toBe('Migrated Catalog');

        await migrated.putCommand({
            opId: 'op-after-migration',
            repairId: 'repair-after',
            type: 'intake',
            state: 'pending',
            baseVersion: 0,
            dependsOn: 'op-old-schema',
            expectedVersion: null,
            attempts: 0,
            nextAttemptAt: null,
            claimFence: null,
            error: null,
            payload: {
                op_id: 'op-after-migration',
                type: 'intake',
                repair_id: 'repair-after',
                expected_version: null,
                data: {
                    customer: { name: 'After Migration', phone: null },
                    device: { type: 'phone', brand: 'Example', model: 'Demo 2', lock_state: 'unknown' },
                    complaint: 'No power',
                    condition_note: null,
                    sms_opt_in: false,
                },
            },
        });

        expect((await migrated.listCommands()).map((command) => command.opId).sort()).toEqual([
            'op-after-migration',
            'op-old-schema',
        ]);

        await migrated.close();
    });

    it('maps a version or connection-state error to a reloadable schema error', () => {
        const version = toStorageError(new DOMException('Newer version exists.', 'VersionError'));
        const closed = toStorageError(new DOMException('Connection closed.', 'InvalidStateError'));

        expect(version.code).toBe('SCHEMA_OUTDATED');
        expect(version.message).toContain('Reload');
        expect(closed.code).toBe('SCHEMA_OUTDATED');
    });

    it('applies delta pages idempotently and refuses older projections', async () => {
        await store.openScope(alphaMain);
        await store.saveBootstrap(bootstrapFor());

        const newer: CounterChangesPage = {
            changes: [{
                seq: '2',
                kind: 'upsert',
                repair_id: 'repair-alpha',
                repair_version: 2,
                repair: {
                    repair_id: 'repair-alpha',
                    reference: 'RS-000001',
                    device_summary: 'Example Demo 1',
                    status: 'diagnosing',
                    version: 2,
                    updated_at: '2026-11-11T00:00:01+00:00',
                },
            }],
            next_cursor: '2',
            has_more: false,
            settings_revision: 1,
            lease_expires_at: '2099-11-11T00:00:00+00:00',
        };

        expect(await store.applyChanges(newer)).toEqual({ applied: 1, skipped: 0 });

        let summaries = await store.listSummaries();

        expect(summaries[0]).toMatchObject({ version: 2, status: 'diagnosing', pending: false });
        expect((await store.getCursor())?.cursor).toBe('2');

        const older: CounterChangesPage = {
            ...newer,
            changes: [{
                ...newer.changes[0],
                seq: '1',
                repair_version: 1,
                repair: {
                    ...newer.changes[0].repair!,
                    status: 'received',
                    version: 1,
                },
            }],
            next_cursor: '1',
        };

        expect(await store.applyChanges(older)).toEqual({ applied: 0, skipped: 1 });

        summaries = await store.listSummaries();

        expect(summaries[0]).toMatchObject({ version: 2, status: 'diagnosing' });
        expect((await store.getCursor())?.cursor).toBe('2');

        expect(await store.applyChanges(newer)).toEqual({ applied: 1, skipped: 0 });

        summaries = await store.listSummaries();

        expect(summaries[0]).toMatchObject({ version: 2, status: 'diagnosing' });
        expect((await store.getCursor())?.cursor).toBe('2');
    });

    it('keeps drafts, commands, and pending summaries through delta/reset', async () => {
        await store.openScope(alphaMain);
        await store.putDraft('intake', draftFor('Retained Draft'));
        await store.putCommand({
            opId: 'op-retained',
            repairId: 'repair-offline',
            type: 'intake',
            state: 'pending',
            baseVersion: 0,
            dependsOn: null,
            expectedVersion: null,
            attempts: 0,
            nextAttemptAt: null,
            claimFence: null,
                error: null,
            payload: {
                op_id: 'op-retained',
                type: 'intake',
                repair_id: 'repair-offline',
                expected_version: null,
                data: {
                    customer: { name: 'Retained Customer', phone: null },
                    device: { type: 'phone', brand: 'Example', model: 'Demo 1', lock_state: 'unknown' },
                    complaint: 'No power',
                    condition_note: null,
                    sms_opt_in: false,
                },
            },
        });
        await store.putSummary({
            repairId: 'repair-offline',
            reference: 'LOCAL-ABC123',
            deviceSummary: 'Example Demo 1',
            status: 'received',
            version: 1,
            updatedAt: '2026-11-11T00:00:00+00:00',
            pending: true,
            localReference: 'LOCAL-ABC123',
        });
        await store.saveBootstrap(bootstrapFor());

        const page: CounterChangesPage = {
            changes: [{
                seq: '2',
                kind: 'upsert',
                repair_id: 'repair-alpha',
                repair_version: 2,
                repair: {
                    repair_id: 'repair-alpha',
                    reference: 'RS-000001',
                    device_summary: 'Example Demo 1',
                    status: 'diagnosing',
                    version: 2,
                    updated_at: '2026-11-11T00:00:01+00:00',
                },
            }],
            next_cursor: '2',
            has_more: false,
            settings_revision: 1,
            lease_expires_at: '2099-11-11T00:00:00+00:00',
        };

        await store.applyChanges(page);
        await store.saveBootstrap({ ...bootstrapFor(), cursor: '9', recent: [] });

        expect((await store.getDraft('intake'))?.payload.customerName).toBe('Retained Draft');
        expect((await store.listCommands())[0]).toMatchObject({ opId: 'op-retained', state: 'pending' });
        expect((await store.listSummaries()).find((summary) => summary.repairId === 'repair-offline'))
            .toMatchObject({ pending: true, reference: 'LOCAL-ABC123' });
        expect((await store.getCursor())?.cursor).toBe('9');
    });

    it('resolves an issue and closes dependent commands without mutating attempts', async () => {
        await store.openScope(alphaMain);
        const conflict = commandRecord('op-conflict', 'pending', 2);
        const dependent = commandRecord('op-dependent', 'pending', 1);

        await store.putCommand({ ...conflict, state: 'conflict', error: { code: 'VERSION_CONFLICT', message: 'Conflict.' } });
        await store.putCommand(dependent);

        await store.resolveCommand('op-conflict', 'use_server');

        const commands = await store.listCommands();
        const resolved = commands.find((command) => command.opId === 'op-conflict');
        const closed = commands.find((command) => command.opId === 'op-dependent');

        expect(resolved).toMatchObject({ state: 'resolved', attempts: 2 });
        expect(resolved?.error?.code).toBe('VERSION_CONFLICT');
        expect(closed).toMatchObject({ state: 'rejected', attempts: 1 });
        expect(closed?.error?.code).toBe('PRECEDING_COMMAND_USE_SERVER');
    });

    it('clears synchronized data and locks pending work when the identity switches', async () => {
        await store.openScope(alphaMain);
        await store.prepareIdentity(7);
        await store.saveBootstrap(bootstrapFor());
        await store.putDraft('intake', draftFor('Identity Draft'));
        await store.putSummary({
            repairId: 'repair-pending',
            reference: 'LOCAL-ABC123',
            deviceSummary: 'Pending Demo',
            status: 'received',
            version: 1,
            updatedAt: '2026-11-11T00:00:00+00:00',
            pending: true,
            localReference: 'LOCAL-ABC123',
        });
        await store.putCommand({
            opId: 'op-pending',
            repairId: 'repair-pending',
            type: 'intake',
            state: 'pending',
            baseVersion: 0,
            dependsOn: null,
            expectedVersion: null,
            attempts: 1,
            nextAttemptAt: null,
            claimFence: null,
            error: null,
            payload: {
                op_id: 'op-pending',
                type: 'intake',
                repair_id: 'repair-pending',
                expected_version: null,
                data: {
                    customer: { name: 'Pending Customer', phone: null },
                    device: { type: 'phone', brand: 'Example', model: 'Demo 1', lock_state: 'unknown' },
                    complaint: 'No power',
                    condition_note: null,
                    sms_opt_in: false,
                },
            },
        });
        await store.putCommand({
            opId: 'op-accepted',
            repairId: 'repair-alpha',
            type: 'set_status',
            state: 'accepted',
            baseVersion: 1,
            dependsOn: null,
            expectedVersion: 1,
            attempts: 0,
            nextAttemptAt: null,
            claimFence: 1,
            error: null,
            payload: {
                op_id: 'op-accepted',
                type: 'set_status',
                repair_id: 'repair-alpha',
                expected_version: 1,
                data: { status: 'diagnosing' },
            },
        });

        expect(await store.prepareIdentity(8)).toBe(true);
        await store.openScope({ ...alphaMain, userId: 8 });

        expect(await store.listSummaries()).toEqual([]);
        expect(await store.listCommands()).toEqual([]);
        expect(await store.getDraft('intake')).toBeNull();

        await store.openScope(alphaMain);
        expect(await store.prepareIdentity(7)).toBe(true);

        expect((await store.getDraft('intake'))?.payload.customerName).toBe('Identity Draft');
        expect((await store.listCommands()).map((command) => command.opId)).toEqual(['op-pending']);
        expect((await store.listSummaries()).map((summary) => summary.repairId)).toEqual(['repair-pending']);
        expect(await store.getCursor()).toBeNull();

        await store.discardPendingWork();

        expect(await store.getDraft('intake')).toBeNull();
        expect(await store.listCommands()).toEqual([]);
        expect(await store.listSummaries()).toEqual([]);
    });

    it('requires an active scope before scoped records can be used', async () => {
        await expect(store.putDraft('intake', draftFor('No Scope'))).rejects.toMatchObject({
            code: 'SCOPE_REQUIRED',
        });
        await expect(store.listSummaries()).rejects.toMatchObject({
            code: 'SCOPE_REQUIRED',
        });
    });

    it('clears only the active scope and keeps other branch records', async () => {
        await store.openScope(alphaMain);
        await store.putDraft('intake', draftFor('Clear Me'));
        await store.openScope(alphaAnnex);
        await store.putDraft('intake', draftFor('Keep Me'));

        await store.openScope(alphaMain);
        await store.clearScope();

        expect(store.scope).toBeNull();
        await expect(store.listSummaries()).rejects.toMatchObject({ code: 'SCOPE_REQUIRED' });

        await store.openScope(alphaAnnex);
        expect((await store.getDraft('intake'))?.payload.customerName).toBe('Keep Me');
    });

    it('maps quota and unavailable failures to bounded storage errors', async () => {
        expect(toStorageError(new DOMException('full', 'QuotaExceededError')).code).toBe('QUOTA_EXCEEDED');
        expect(await store.estimate()).toBeNull();
        expect(await store.requestPersistence()).toBe(false);

        const unavailable = new CounterStore(null, databaseName);

        await expect(unavailable.openScope(alphaMain)).rejects.toBeInstanceOf(CounterStorageError);
        await expect(unavailable.openScope(alphaMain)).rejects.toMatchObject({ code: 'UNAVAILABLE' });
    });
});

function sessionFor(): CounterSession {
    return {
        user: { id: 7, name: 'Counter Owner', is_platform_admin: false },
        csrf_token: 'csrf-token',
        shops: [{
            id: 'shop-alpha',
            slug: 'alpha-repairs',
            name: 'Alpha Repairs',
            role: 'owner',
            branches: [{
                id: 'branch-alpha-main',
                name: 'Alpha Main',
            }],
        }],
    };
}

function bootstrapFor(): CounterBootstrap {
    return {
        shop: { id: 'shop-alpha', slug: 'alpha-repairs', name: 'Alpha Repairs' },
        branch: { id: 'branch-alpha-main', name: 'Alpha Main' },
        settings_revision: 1,
        cursor: '1',
        recent: [{
            repair_id: 'repair-alpha',
            reference: 'RS-000001',
            device_summary: 'Example Demo 1',
            status: 'received',
            version: 1,
            updated_at: '2026-11-10T12:00:00+00:00',
        }],
        statuses: [],
        server_time: '2026-11-10T12:00:00+00:00',
        lease_expires_at: '2099-11-11T12:00:00+00:00',
    };
}

function commandRecord(opId: string, state: 'pending' | 'conflict' | 'rejected', attempts = 0) {
    return {
        opId,
        repairId: 'repair-alpha',
        type: 'set_status' as const,
        state,
        baseVersion: 1,
        dependsOn: null,
        expectedVersion: 1,
        attempts,
        nextAttemptAt: null,
        claimFence: null,
        error: null,
        payload: {
            op_id: opId,
            type: 'set_status' as const,
            repair_id: 'repair-alpha',
            expected_version: 1,
            data: { status: 'diagnosing' },
        },
    };
}

function draftFor(customerName: string) {
    return {
        customerMode: 'new' as const,
        customerName,
        customerPhone: '',
        customerId: '',
        deviceMode: 'new' as const,
        deviceType: 'phone',
        deviceBrand: 'Example',
        deviceModel: 'Demo 1',
        deviceLockState: 'unknown',
        deviceId: '',
        complaint: 'Will not charge',
        conditionNote: '',
        smsOptIn: false,
    };
}

async function createVersionOneDatabase(factory: IDBFactory, name: string): Promise<void> {
    const database = await new Promise<IDBDatabase>((resolve, reject) => {
        const request = factory.open(name, 1);

        request.onupgradeneeded = () => {
            const db = request.result;

            db.createObjectStore('metadata', { keyPath: 'key' });
            db.createObjectStore('scopes', { keyPath: 'key' });

            for (const storeName of ['summaries', 'drafts', 'commands', 'receipts']) {
                const store = db.createObjectStore(storeName, { keyPath: 'key' });
                store.createIndex('scopeKey', 'scopeKey', { unique: false });
            }

            db.createObjectStore('cursors', { keyPath: 'scopeKey' });
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });

    const scopeKey = '7|shop-alpha|branch-alpha-main';

    await new Promise<void>((resolve, reject) => {
        const transaction = database.transaction('commands', 'readwrite');

        transaction.objectStore('commands').put({
            key: `${scopeKey}|op-old-schema`,
            scopeKey,
            opId: 'op-old-schema',
            repairId: 'repair-old',
            type: 'intake',
            state: 'pending',
            baseVersion: 0,
            dependsOn: null,
            expectedVersion: null,
            attempts: 0,
            nextAttemptAt: null,
            claimFence: null,
            error: null,
            createdAt: new Date().toISOString(),
            payload: {
                op_id: 'op-old-schema',
                type: 'intake',
                repair_id: 'repair-old',
                expected_version: null,
                data: {
                    customer: { name: 'Old Schema', phone: null },
                    device: { type: 'phone', brand: 'Example', model: 'Demo 1', lock_state: 'unknown' },
                    complaint: 'No power',
                    condition_note: null,
                    sms_opt_in: false,
                },
            },
        });

        transaction.oncomplete = () => resolve();
        transaction.onerror = () => reject(transaction.error);
        transaction.onabort = () => reject(transaction.error);
    });

    database.close();
}
