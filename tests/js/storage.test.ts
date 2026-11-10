import { IDBFactory } from 'fake-indexeddb';
import { beforeEach, describe, expect, it } from 'vitest';
import {
    CounterStorageError,
    CounterStore,
    toStorageError,
    type CounterStorageScope,
} from '../../resources/counter/storage';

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

        await store.putSummaries([{
            repairId: 'repair-alpha',
            reference: 'RS-000001',
            deviceSummary: 'Example Demo 1',
            status: 'received',
            version: 1,
            updatedAt: '2026-11-10T12:00:00+00:00',
        }]);
        await store.putDraft('intake', draftFor('Alpha Draft'));
        await store.putCommand({
            opId: 'op-alpha',
            type: 'intake',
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
            state: 'pending',
        });
        await store.putReceipt({
            opId: 'op-alpha',
            repairId: 'repair-alpha',
            version: 1,
            reference: 'RS-000001',
            acceptedAt: '2026-11-10T12:00:00+00:00',
        });
        await store.putCursor({
            cursor: '1',
            settingsRevision: 1,
            leaseExpiresAt: '2026-11-11T12:00:00+00:00',
            serverTime: '2026-11-10T12:00:00+00:00',
        });

        expect(await store.listSummaries()).toHaveLength(1);
        expect((await store.getDraft('intake'))?.payload.customerName).toBe('Alpha Draft');
        expect(await store.listCommands()).toHaveLength(1);
        expect((await store.getReceipt('op-alpha'))?.reference).toBe('RS-000001');
        expect((await store.getCursor())?.cursor).toBe('1');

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
        expect(await reopened.getMetadata('schema_version')).toBe(1);

        await reopened.close();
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
