import type { CounterBootstrap, CounterCatalogEntry, CounterChangesPage, CounterCommandPayload, CounterSession } from './types';

export type CounterStorageErrorCode =
    | 'UNAVAILABLE'
    | 'BLOCKED'
    | 'QUOTA_EXCEEDED'
    | 'SCOPE_REQUIRED'
    | 'SCOPE_MISMATCH'
    | 'SYNC_LEASE_LOST'
    | 'SCHEMA_OUTDATED'
    | 'FAILED';

export class CounterStorageError extends Error {
    public constructor(
        public readonly code: CounterStorageErrorCode,
        message: string,
    ) {
        super(message);
    }
}

export function toStorageError(error: unknown): CounterStorageError {
    if (error instanceof CounterStorageError) {
        return error;
    }

    if (typeof DOMException !== 'undefined' && error instanceof DOMException) {
        if (error.name === 'QuotaExceededError' || error.name === 'NS_ERROR_DOM_QUOTA_REACHED') {
            return new CounterStorageError(
                'QUOTA_EXCEEDED',
                'This device is out of storage space. Keep the form open and free some space before retrying.',
            );
        }

        if (error.name === 'VersionError') {
            return new CounterStorageError(
                'SCHEMA_OUTDATED',
                'This counter tab uses older device storage. Reload the counter to finish updating.',
            );
        }

        if (error.name === 'InvalidStateError') {
            return new CounterStorageError(
                'SCHEMA_OUTDATED',
                'Device storage was upgraded by another counter tab. Reload the counter to continue.',
            );
        }
    }

    return new CounterStorageError('FAILED', 'Device storage is unavailable.');
}

export interface CounterStorageScope {
    userId: number;
    shopId: string;
    shopSlug: string;
    branchId: string;
    branchName: string;
}

export interface StoredCounterScope {
    shopSlug: string;
    branchId: string;
}

export interface StoredRepairSummary {
    key: string;
    scopeKey: string;
    repairId: string;
    reference: string;
    deviceSummary: string;
    status: string;
    version: number;
    updatedAt: string;
    pending: boolean;
    localReference: string | null;
}

export interface PendingIntakeSummary {
    repairId: string;
    reference: string;
    deviceSummary: string;
    status: string;
    version: number;
    updatedAt: string;
    localReference: string;
}

export interface IntakeDraftPayload {
    wizardStep?: number;
    customerMode: 'new' | 'existing';
    customerName: string;
    customerPhone: string;
    customerId: string;
    deviceMode: 'new' | 'existing';
    deviceType: string;
    deviceBrand: string;
    deviceModel: string;
    deviceModelCode?: string;
    deviceLockState: string;
    deviceId: string;
    deviceCatalogId?: string;
    complaint: string;
    conditionNote: string;
    smsOptIn: boolean;
}

export interface StoredCatalogCache {
    entries: CounterCatalogEntry[];
    fetchedAt: string;
}

export interface StoredDraft {
    key: string;
    scopeKey: string;
    draftId: string;
    payload: IntakeDraftPayload;
    updatedAt: string;
}

export interface StoredCommandError {
    code: string;
    message: string;
    fields?: Record<string, string[]>;
    details?: Record<string, unknown>;
}

export interface StoredCommand {
    key: string;
    scopeKey: string;
    opId: string;
    repairId: string;
    type: CounterCommandPayload['type'];
    payload: CounterCommandPayload;
    state: 'pending' | 'syncing' | 'accepted' | 'conflict' | 'rejected' | 'resolved';
    baseVersion: number;
    dependsOn: string | null;
    expectedVersion: number | null;
    attempts: number;
    nextAttemptAt: string | null;
    claimFence: number | null;
    error: StoredCommandError | null;
    createdAt: string;
}

export interface SyncClaim {
    ownerId: string;
    fence: number;
    expiresAt: string;
}

export class SyncLeaseLostError extends CounterStorageError {
    public constructor() {
        super('SYNC_LEASE_LOST', 'Another counter tab owns the sync runner lease.');
    }
}

export interface StoredReceipt {
    key: string;
    scopeKey: string;
    opId: string;
    repairId: string;
    version: number;
    reference: string;
    acceptedAt: string;
    storedAt: string;
}

export interface StoredCursor {
    scopeKey: string;
    cursor: string;
    settingsRevision: number;
    leaseExpiresAt: string;
    serverTime: string;
    updatedAt: string;
    bootstrap: CounterBootstrap;
    capturedAt: string;
    clockFloor: string;
    bootstrapReady: boolean;
    precacheReady: boolean;
    summaryCount: number;
}

export type LeaseState = 'valid' | 'expired' | 'clock_rollback' | 'missing';

export const MAX_STORED_SUMMARIES = 100;

const CLOCK_ROLLBACK_TOLERANCE_MS = 5 * 60 * 1000;

export function leaseState(cursor: StoredCursor | null, now: number = Date.now()): LeaseState {
    if (!cursor?.bootstrapReady || !cursor.bootstrap) {
        return 'missing';
    }

    const leaseExpiresAt = Date.parse(cursor.leaseExpiresAt);
    const clockFloor = Date.parse(cursor.clockFloor);

    if (Number.isNaN(leaseExpiresAt) || Number.isNaN(clockFloor)) {
        return 'missing';
    }

    if (now + CLOCK_ROLLBACK_TOLERANCE_MS < clockFloor) {
        return 'clock_rollback';
    }

    if (now >= leaseExpiresAt) {
        return 'expired';
    }

    return 'valid';
}

export interface CounterStorePort {
    openScope(scope: CounterStorageScope): Promise<void>;
    closeScope(): Promise<void>;
    saveBootstrap(bootstrap: CounterBootstrap): Promise<void>;
    getCursor(): Promise<StoredCursor | null>;
    listSummaries(): Promise<StoredRepairSummary[]>;
    saveOfflineIntake(
        command: Omit<StoredCommand, 'key' | 'scopeKey' | 'createdAt'>,
        summary: PendingIntakeSummary,
    ): Promise<void>;
    listCommands(): Promise<StoredCommand[]>;
    putCommand(command: Omit<StoredCommand, 'key' | 'scopeKey' | 'createdAt'>): Promise<void>;
    updateCommandState(
        opId: string,
        state: StoredCommand['state'],
        claim?: SyncClaim,
        retry?: { attempts: number; nextAttemptAt: string | null },
        error?: StoredCommandError | null,
    ): Promise<void>;
    resolveCommand(opId: string, resolution: 'use_server' | 'replace'): Promise<void>;
    deleteSummary(repairId: string): Promise<void>;
    prepareIdentity(userId: number): Promise<boolean>;
    discardPendingWork(): Promise<void>;
    saveLastSession(session: CounterSession): Promise<void>;
    getLastSession(): Promise<CounterSession | null>;
    clearLastSession(): Promise<void>;
    saveLastScope(userId: number, scope: StoredCounterScope): Promise<void>;
    getLastScope(userId: number): Promise<StoredCounterScope | null>;
    clearLastScope(userId: number): Promise<void>;
    claimSyncLock(ownerId: string, ttlMs?: number): Promise<SyncClaim | null>;
    isSyncLockCurrent(claim: SyncClaim): Promise<boolean>;
    releaseSyncLock(claim: SyncClaim): Promise<void>;
    putReceipt(receipt: Omit<StoredReceipt, 'key' | 'scopeKey' | 'storedAt'>): Promise<void>;
    putSummary(summary: Omit<StoredRepairSummary, 'key' | 'scopeKey'>): Promise<void>;
    completeCommand(
        opId: string,
        claim: SyncClaim,
        receipt: Omit<StoredReceipt, 'key' | 'scopeKey' | 'storedAt'>,
        summary: Omit<StoredRepairSummary, 'key' | 'scopeKey'>,
    ): Promise<void>;
    applyChanges(page: CounterChangesPage): Promise<{ applied: number; skipped: number }>;
    putDraft(draftId: string, payload: IntakeDraftPayload): Promise<void>;
    getDraft?(draftId: string): Promise<StoredDraft | null>;
    deleteDraft(draftId: string): Promise<void>;
    getCatalog(): Promise<StoredCatalogCache | null>;
    putCatalog(entries: CounterCatalogEntry[]): Promise<void>;
}

export const DATABASE_VERSION = 3;
const DATABASE_NAME = 'repair-smart-counter';

const STORES = {
    metadata: 'metadata',
    scopes: 'scopes',
    summaries: 'summaries',
    drafts: 'drafts',
    commands: 'commands',
    receipts: 'receipts',
    cursors: 'cursors',
    catalog: 'catalog',
} as const;

const SCOPED_STORES = [
    STORES.summaries,
    STORES.drafts,
    STORES.commands,
    STORES.receipts,
] as const;

function defaultFactory(): IDBFactory | null {
    try {
        return typeof indexedDB === 'undefined' ? null : indexedDB;
    } catch {
        return null;
    }
}

export function scopeKeyFor(scope: CounterStorageScope): string {
    return `${scope.userId}|${scope.shopId}|${scope.branchId}`;
}

function recordKey(scopeKey: string, id: string): string {
    return `${scopeKey}|${id}`;
}

function isCounterSession(value: unknown): value is CounterSession {
    if (! value || typeof value !== 'object') {
        return false;
    }

    const session = value as Partial<CounterSession>;

    if (! session.user
        || typeof session.user.id !== 'number'
        || typeof session.user.name !== 'string'
        || typeof session.user.is_platform_admin !== 'boolean'
        || typeof session.csrf_token !== 'string'
        || ! Array.isArray(session.shops)) {
        return false;
    }

    return session.shops.every((shop) => shop
        && typeof shop.id === 'string'
        && typeof shop.slug === 'string'
        && typeof shop.name === 'string'
        && (shop.role === 'owner' || shop.role === 'front_desk' || shop.role === 'technician')
        && Array.isArray(shop.branches)
        && shop.branches.every((branch) => branch
            && typeof branch.id === 'string'
            && typeof branch.name === 'string'));
}

function requestResult<T>(request: IDBRequest<T>): Promise<T> {
    return new Promise((resolve, reject) => {
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

function transactionComplete(transaction: IDBTransaction): Promise<void> {
    return new Promise((resolve, reject) => {
        transaction.oncomplete = () => resolve();
        transaction.onerror = () => reject(transaction.error);
        transaction.onabort = () => reject(transaction.error);
    });
}

export class CounterStore implements CounterStorePort {
    private databasePromise: Promise<IDBDatabase> | null = null;
    private activeScope: CounterStorageScope | null = null;

    public constructor(
        private readonly factory: IDBFactory | null = defaultFactory(),
        private readonly databaseName: string = DATABASE_NAME,
    ) {}

    public get scopeKey(): string {
        if (!this.activeScope) {
            throw new CounterStorageError('SCOPE_REQUIRED', 'Open a shop and branch before using device storage.');
        }

        return scopeKeyFor(this.activeScope);
    }

    public get scope(): CounterStorageScope | null {
        return this.activeScope;
    }

    public async openScope(scope: CounterStorageScope): Promise<void> {
        const key = scopeKeyFor(scope);

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction([STORES.metadata, STORES.scopes], 'readwrite');

            transaction.objectStore(STORES.scopes).put({
                key,
                scopeKey: key,
                ...scope,
                openedAt: new Date().toISOString(),
            });
            transaction.objectStore(STORES.metadata).put({ key: 'schema_version', value: DATABASE_VERSION });
            transaction.objectStore(STORES.metadata).put({ key: 'active_scope_key', value: key });

            await transactionComplete(transaction);
        });

        this.activeScope = scope;
    }

    public async closeScope(): Promise<void> {
        const key = this.activeScope ? scopeKeyFor(this.activeScope) : null;

        if (key) {
            await this.guard(async () => {
                const database = await this.database();
                const transaction = database.transaction(STORES.metadata, 'readwrite');

                transaction.objectStore(STORES.metadata).delete('active_scope_key');

                await transactionComplete(transaction);
            });
        }

        this.activeScope = null;
    }

    public async close(): Promise<void> {
        if (!this.databasePromise) {
            return;
        }

        const database = await this.databasePromise.catch(() => null);

        database?.close();
        this.databasePromise = null;
        this.activeScope = null;
    }

    public async putSummaries(summaries: Array<Omit<StoredRepairSummary, 'key' | 'scopeKey'>>): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.summaries, 'readwrite');

            for (const summary of summaries) {
                transaction.objectStore(STORES.summaries).put({
                    key: recordKey(scopeKey, summary.repairId),
                    scopeKey,
                    ...summary,
                });
            }

            await transactionComplete(transaction);
        });
    }

    public async listSummaries(): Promise<StoredRepairSummary[]> {
        return this.listByScope<StoredRepairSummary>(STORES.summaries);
    }

    public async saveOfflineIntake(
        command: Omit<StoredCommand, 'key' | 'scopeKey' | 'createdAt'>,
        summary: PendingIntakeSummary,
    ): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(
                [STORES.drafts, STORES.commands, STORES.summaries],
                'readwrite',
            );

            transaction.objectStore(STORES.drafts).delete(recordKey(scopeKey, 'intake'));
            transaction.objectStore(STORES.commands).put({
                key: recordKey(scopeKey, command.opId),
                scopeKey,
                ...command,
                createdAt: new Date().toISOString(),
            });
            transaction.objectStore(STORES.summaries).put({
                key: recordKey(scopeKey, summary.repairId),
                scopeKey,
                repairId: summary.repairId,
                reference: summary.reference,
                deviceSummary: summary.deviceSummary,
                status: summary.status,
                version: summary.version,
                updatedAt: summary.updatedAt,
                pending: true,
                localReference: summary.localReference,
            });

            await transactionComplete(transaction);
        });
    }

    public async putDraft(draftId: string, payload: IntakeDraftPayload): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.drafts, 'readwrite');

            transaction.objectStore(STORES.drafts).put({
                key: recordKey(scopeKey, draftId),
                scopeKey,
                draftId,
                payload,
                updatedAt: new Date().toISOString(),
            });

            await transactionComplete(transaction);
        });
    }

    public async getDraft(draftId: string): Promise<StoredDraft | null> {
        const scopeKey = this.scopeKey;

        return this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.drafts, 'readonly');
            const draft = await requestResult(
                transaction.objectStore(STORES.drafts).get(recordKey(scopeKey, draftId)),
            ) as StoredDraft | undefined;

            await transactionComplete(transaction);

            return draft ?? null;
        });
    }

    public async deleteDraft(draftId: string): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.drafts, 'readwrite');

            transaction.objectStore(STORES.drafts).delete(recordKey(scopeKey, draftId));

            await transactionComplete(transaction);
        });
    }

    public async getCatalog(): Promise<StoredCatalogCache | null> {
        const scope = this.activeScope;

        if (!scope) {
            throw new CounterStorageError('SCOPE_REQUIRED', 'Open a shop and branch before using device storage.');
        }

        return this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.catalog, 'readonly');
            const record = await requestResult(
                transaction.objectStore(STORES.catalog).get(`catalog|${scope.userId}`),
            ) as { entries?: CounterCatalogEntry[]; fetchedAt?: string } | undefined;

            await transactionComplete(transaction);

            return record && Array.isArray(record.entries) && typeof record.fetchedAt === 'string'
                ? { entries: record.entries, fetchedAt: record.fetchedAt }
                : null;
        });
    }

    public async putCatalog(entries: CounterCatalogEntry[]): Promise<void> {
        const scope = this.activeScope;

        if (!scope) {
            throw new CounterStorageError('SCOPE_REQUIRED', 'Open a shop and branch before using device storage.');
        }

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.catalog, 'readwrite');

            transaction.objectStore(STORES.catalog).put({
                key: `catalog|${scope.userId}`,
                entries,
                fetchedAt: new Date().toISOString(),
            });

            await transactionComplete(transaction);
        });
    }

    public async putCommand(command: Omit<StoredCommand, 'key' | 'scopeKey' | 'createdAt'>): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.commands, 'readwrite');

            transaction.objectStore(STORES.commands).put({
                key: recordKey(scopeKey, command.opId),
                scopeKey,
                ...command,
                createdAt: new Date().toISOString(),
            });

            await transactionComplete(transaction);
        });
    }

    public async listCommands(): Promise<StoredCommand[]> {
        return this.listByScope<StoredCommand>(STORES.commands);
    }

    public async getCommand(opId: string): Promise<StoredCommand | null> {
        const scopeKey = this.scopeKey;

        return this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.commands, 'readonly');
            const command = await requestResult(
                transaction.objectStore(STORES.commands).get(recordKey(scopeKey, opId)),
            ) as StoredCommand | undefined;

            await transactionComplete(transaction);

            return command ?? null;
        });
    }

    public async updateCommandState(
        opId: string,
        state: StoredCommand['state'],
        claim?: SyncClaim,
        retry?: { attempts: number; nextAttemptAt: string | null },
        error?: StoredCommandError | null,
    ): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const stores = claim ? [STORES.commands, STORES.metadata] : [STORES.commands];
            const transaction = database.transaction(stores, 'readwrite');

            if (claim) {
                const lock = await requestResult(
                    transaction.objectStore(STORES.metadata).get(`sync_lock:${scopeKey}`),
                ) as { value?: SyncClaim } | undefined;

                if (!lock?.value || !this.claimMatches(lock.value, claim)) {
                    throw new SyncLeaseLostError;
                }
            }

            const store = transaction.objectStore(STORES.commands);
            const command = await requestResult(store.get(recordKey(scopeKey, opId))) as StoredCommand | undefined;

            if (!command) {
                throw new CounterStorageError('FAILED', 'The queued command was not found.');
            }

            store.put({
                ...command,
                state,
                ...(claim ? { claimFence: claim.fence } : {}),
                ...(retry ? { attempts: retry.attempts, nextAttemptAt: retry.nextAttemptAt } : {}),
                ...(error !== undefined ? { error } : {}),
            });

            await transactionComplete(transaction);
        });
    }

    public async claimSyncLock(ownerId: string, ttlMs: number = 30_000): Promise<SyncClaim | null> {
        const scopeKey = this.scopeKey;

        return this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.metadata, 'readwrite');
            const store = transaction.objectStore(STORES.metadata);
            const key = `sync_lock:${scopeKey}`;
            const fenceKey = `sync_fence:${scopeKey}`;
            const existing = await requestResult(store.get(key)) as { value?: SyncClaim } | undefined;
            const fence = await requestResult(store.get(fenceKey)) as { value?: number } | undefined;
            const now = Date.now();

            if (existing?.value && Date.parse(existing.value.expiresAt) > now && existing.value.ownerId !== ownerId) {
                await transactionComplete(transaction);

                return null;
            }

            const nextFence = Math.max(existing?.value?.fence ?? 0, fence?.value ?? 0) + 1;
            const claim: SyncClaim = {
                ownerId,
                fence: nextFence,
                expiresAt: new Date(now + ttlMs).toISOString(),
            };

            store.put({ key, value: claim });
            store.put({ key: fenceKey, value: nextFence });

            await transactionComplete(transaction);

            return claim;
        });
    }

    public async isSyncLockCurrent(claim: SyncClaim): Promise<boolean> {
        const scopeKey = this.scopeKey;

        return this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.metadata, 'readonly');
            const record = await requestResult(
                transaction.objectStore(STORES.metadata).get(`sync_lock:${scopeKey}`),
            ) as { value?: SyncClaim } | undefined;

            await transactionComplete(transaction);

            return record?.value ? this.claimMatches(record.value, claim) : false;
        });
    }

    public async releaseSyncLock(claim: SyncClaim): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.metadata, 'readwrite');
            const store = transaction.objectStore(STORES.metadata);
            const key = `sync_lock:${scopeKey}`;
            const record = await requestResult(store.get(key)) as { value?: SyncClaim } | undefined;

            if (record?.value && this.claimMatches(record.value, claim)) {
                store.delete(key);
            }

            await transactionComplete(transaction);
        });
    }

    private claimMatches(current: SyncClaim, claim: SyncClaim): boolean {
        return current.ownerId === claim.ownerId
            && current.fence === claim.fence
            && Date.parse(current.expiresAt) > Date.now();
    }

    public async putSummary(summary: Omit<StoredRepairSummary, 'key' | 'scopeKey'>): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.summaries, 'readwrite');

            transaction.objectStore(STORES.summaries).put({
                key: recordKey(scopeKey, summary.repairId),
                scopeKey,
                ...summary,
            });

            await transactionComplete(transaction);
        });
    }

    public async completeCommand(
        opId: string,
        claim: SyncClaim,
        receipt: Omit<StoredReceipt, 'key' | 'scopeKey' | 'storedAt'>,
        summary: Omit<StoredRepairSummary, 'key' | 'scopeKey'>,
    ): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(
                [STORES.commands, STORES.receipts, STORES.summaries, STORES.metadata],
                'readwrite',
            );
            const lock = await requestResult(
                transaction.objectStore(STORES.metadata).get(`sync_lock:${scopeKey}`),
            ) as { value?: SyncClaim } | undefined;

            if (!lock?.value || !this.claimMatches(lock.value, claim)) {
                throw new SyncLeaseLostError;
            }

            const commandStore = transaction.objectStore(STORES.commands);
            const command = await requestResult(commandStore.get(recordKey(scopeKey, opId))) as StoredCommand | undefined;

            if (!command) {
                throw new CounterStorageError('FAILED', 'The queued command was not found.');
            }

            transaction.objectStore(STORES.receipts).put({
                key: recordKey(scopeKey, receipt.opId),
                scopeKey,
                ...receipt,
                storedAt: new Date().toISOString(),
            });
            commandStore.put({ ...command, state: 'accepted', claimFence: claim.fence });
            transaction.objectStore(STORES.summaries).put({
                key: recordKey(scopeKey, summary.repairId),
                scopeKey,
                ...summary,
            });

            await transactionComplete(transaction);
        });
    }

    public async resolveCommand(opId: string, resolution: 'use_server' | 'replace'): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.commands, 'readwrite');
            const store = transaction.objectStore(STORES.commands);
            const command = await requestResult(store.get(recordKey(scopeKey, opId))) as StoredCommand | undefined;

            if (!command) {
                throw new CounterStorageError('FAILED', 'The unresolved command was not found.');
            }

            const resolutionError: StoredCommandError = {
                code: resolution === 'use_server' ? 'PRECEDING_COMMAND_USE_SERVER' : 'PRECEDING_COMMAND_REPLACED',
                message: 'This queued change was closed after an earlier command was resolved. Reapply it from the latest server state.',
            };

            store.put({ ...command, state: 'resolved', error: command.error ?? resolutionError });

            const all = await requestResult(store.getAll()) as StoredCommand[];

            for (const dependent of all) {
                if (dependent.repairId === command.repairId
                    && dependent.opId !== command.opId
                    && ['pending', 'syncing', 'conflict', 'rejected'].includes(dependent.state)) {
                    store.put({ ...dependent, state: 'rejected', error: resolutionError });
                }
            }

            await transactionComplete(transaction);
        });
    }

    public async deleteSummary(repairId: string): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.summaries, 'readwrite');

            transaction.objectStore(STORES.summaries).delete(recordKey(scopeKey, repairId));

            await transactionComplete(transaction);
        });
    }

    public async prepareIdentity(userId: number): Promise<boolean> {
        return this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(
                [STORES.metadata, STORES.summaries, STORES.cursors, STORES.receipts, STORES.commands],
                'readwrite',
            );
            const metadata = transaction.objectStore(STORES.metadata);
            const last = await requestResult(metadata.get('last_user_id')) as { value?: number } | undefined;

            if (last?.value === userId) {
                await transactionComplete(transaction);

                return false;
            }

            if (last?.value === undefined) {
                metadata.put({ key: 'last_user_id', value: userId });
                await transactionComplete(transaction);

                return false;
            }

            const summaries = transaction.objectStore(STORES.summaries);
            const allSummaries = await requestResult(summaries.getAll()) as StoredRepairSummary[];

            for (const summary of allSummaries) {
                if (!summary.pending) {
                    summaries.delete(summary.key);
                }
            }

            transaction.objectStore(STORES.cursors).clear();
            transaction.objectStore(STORES.receipts).clear();

            const commands = transaction.objectStore(STORES.commands);
            const allCommands = await requestResult(commands.getAll()) as StoredCommand[];

            for (const command of allCommands) {
                if (command.state === 'accepted' || command.state === 'resolved') {
                    commands.delete(command.key);
                } else if (command.state === 'syncing') {
                    commands.put({ ...command, state: 'pending', claimFence: null });
                }
            }

            metadata.put({ key: 'last_user_id', value: userId });
            metadata.put({ key: 'identity_switched_at', value: new Date().toISOString() });

            await transactionComplete(transaction);

            return true;
        });
    }

    public async discardPendingWork(): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(
                [STORES.drafts, STORES.commands, STORES.receipts, STORES.summaries],
                'readwrite',
            );

            for (const storeName of [STORES.drafts, STORES.commands, STORES.receipts]) {
                const store = transaction.objectStore(storeName);
                const keys = await requestResult(store.index('scopeKey').getAllKeys(scopeKey));

                for (const key of keys) {
                    store.delete(key);
                }
            }

            const summaries = transaction.objectStore(STORES.summaries);
            const allSummaries = await requestResult(summaries.index('scopeKey').getAll(scopeKey)) as StoredRepairSummary[];

            for (const summary of allSummaries) {
                if (summary.pending) {
                    summaries.delete(summary.key);
                }
            }

            await transactionComplete(transaction);
        });
    }

    public async applyChanges(page: CounterChangesPage): Promise<{ applied: number; skipped: number }> {
        const scopeKey = this.scopeKey;

        return this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(
                [STORES.summaries, STORES.cursors, STORES.metadata],
                'readwrite',
            );
            const summaries = transaction.objectStore(STORES.summaries);
            const cursorStore = transaction.objectStore(STORES.cursors);
            const existingCursor = await requestResult(cursorStore.get(scopeKey)) as StoredCursor | undefined;

            if (!existingCursor?.bootstrapReady) {
                throw new CounterStorageError('FAILED', 'A bootstrap snapshot is required before applying changes.');
            }

            let applied = 0;
            let skipped = 0;

            for (const change of page.changes) {
                const key = recordKey(scopeKey, change.repair_id);
                const existing = await requestResult(summaries.get(key)) as StoredRepairSummary | undefined;

                if (existing && (existing.version > change.repair_version
                    || (existing.pending && existing.version >= change.repair_version))) {
                    skipped++;

                    continue;
                }

                if (change.kind === 'removal') {
                    if (existing) {
                        summaries.delete(key);
                    }
                } else if (change.repair) {
                    summaries.put({
                        key,
                        scopeKey,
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

            const now = new Date().toISOString();
            let nextCursor = existingCursor.cursor;

            try {
                if (BigInt(page.next_cursor) >= BigInt(existingCursor.cursor)) {
                    nextCursor = page.next_cursor;
                }
            } catch {
                nextCursor = page.next_cursor;
            }

            cursorStore.put({
                ...existingCursor,
                cursor: nextCursor,
                settingsRevision: page.settings_revision,
                leaseExpiresAt: page.lease_expires_at,
                updatedAt: now,
            });
            transaction.objectStore(STORES.metadata).put({ key: 'last_delta_at', value: now });

            await transactionComplete(transaction);

            return { applied, skipped };
        });
    }

    public async putReceipt(receipt: Omit<StoredReceipt, 'key' | 'scopeKey' | 'storedAt'>): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.receipts, 'readwrite');

            transaction.objectStore(STORES.receipts).put({
                key: recordKey(scopeKey, receipt.opId),
                scopeKey,
                ...receipt,
                storedAt: new Date().toISOString(),
            });

            await transactionComplete(transaction);
        });
    }

    public async getReceipt(opId: string): Promise<StoredReceipt | null> {
        const scopeKey = this.scopeKey;

        return this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.receipts, 'readonly');
            const receipt = await requestResult(
                transaction.objectStore(STORES.receipts).get(recordKey(scopeKey, opId)),
            ) as StoredReceipt | undefined;

            await transactionComplete(transaction);

            return receipt ?? null;
        });
    }

    public async saveBootstrap(bootstrap: CounterBootstrap): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(
                [STORES.summaries, STORES.cursors, STORES.metadata],
                'readwrite',
            );
            const summaries = transaction.objectStore(STORES.summaries);
            const existingSummaries = await requestResult(summaries.index('scopeKey').getAll(scopeKey)) as StoredRepairSummary[];
            const existingKeys = existingSummaries.map((summary) => summary.key);
            const pendingSummaries = existingSummaries.filter((summary) => summary.pending);

            for (const key of existingKeys) {
                summaries.delete(key);
            }

            const recent = bootstrap.recent.slice(0, MAX_STORED_SUMMARIES);

            for (const summary of recent) {
                summaries.put({
                    key: recordKey(scopeKey, summary.repair_id),
                    scopeKey,
                    repairId: summary.repair_id,
                    reference: summary.reference,
                    deviceSummary: summary.device_summary,
                    status: summary.status,
                    version: summary.version,
                    updatedAt: summary.updated_at,
                    pending: false,
                    localReference: null,
                });
            }

            for (const summary of pendingSummaries) {
                summaries.put(summary);
            }

            const cursorStore = transaction.objectStore(STORES.cursors);
            const existing = await requestResult(cursorStore.get(scopeKey)) as StoredCursor | undefined;
            const capturedAt = new Date().toISOString();
            const serverTime = Date.parse(bootstrap.server_time);
            const existingFloor = existing ? Date.parse(existing.clockFloor) : 0;
            const clockFloor = new Date(Math.max(
                Number.isNaN(existingFloor) ? 0 : existingFloor,
                Number.isNaN(serverTime) ? 0 : serverTime,
                Date.now(),
            )).toISOString();

            cursorStore.put({
                scopeKey,
                cursor: bootstrap.cursor,
                settingsRevision: bootstrap.settings_revision,
                leaseExpiresAt: bootstrap.lease_expires_at,
                serverTime: bootstrap.server_time,
                updatedAt: capturedAt,
                bootstrap,
                capturedAt,
                clockFloor,
                bootstrapReady: true,
                precacheReady: false,
                summaryCount: recent.length,
            });

            const metadata = transaction.objectStore(STORES.metadata);
            metadata.put({ key: 'bootstrap_ready', value: true });
            metadata.put({ key: 'precache_ready', value: false });

            await transactionComplete(transaction);
        });
    }

    public async putCursor(cursor: Omit<StoredCursor, 'scopeKey' | 'updatedAt'>): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.cursors, 'readwrite');

            transaction.objectStore(STORES.cursors).put({
                scopeKey,
                ...cursor,
                updatedAt: new Date().toISOString(),
            });

            await transactionComplete(transaction);
        });
    }

    public async getCursor(): Promise<StoredCursor | null> {
        const scopeKey = this.scopeKey;

        return this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.cursors, 'readonly');
            const cursor = await requestResult(
                transaction.objectStore(STORES.cursors).get(scopeKey),
            ) as StoredCursor | undefined;

            await transactionComplete(transaction);

            return cursor ?? null;
        });
    }

    public async getMetadata(key: string): Promise<unknown> {
        return this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.metadata, 'readonly');
            const record = await requestResult(
                transaction.objectStore(STORES.metadata).get(key),
            ) as { value?: unknown } | undefined;

            await transactionComplete(transaction);

            return record?.value ?? null;
        });
    }

    public async saveLastSession(session: CounterSession): Promise<void> {
        await this.putMetadataValue('last_session', session);
    }

    public async getLastSession(): Promise<CounterSession | null> {
        const value = await this.getMetadata('last_session');

        return isCounterSession(value) ? value : null;
    }

    public async clearLastSession(): Promise<void> {
        await this.deleteMetadataValue('last_session');
    }

    public async saveLastScope(userId: number, scope: StoredCounterScope): Promise<void> {
        await this.putMetadataValue(`last_scope:${userId}`, scope);
    }

    public async getLastScope(userId: number): Promise<StoredCounterScope | null> {
        const value = await this.getMetadata(`last_scope:${userId}`);

        if (! value || typeof value !== 'object') {
            return null;
        }

        const scope = value as Partial<StoredCounterScope>;

        return typeof scope.shopSlug === 'string' && typeof scope.branchId === 'string'
            ? { shopSlug: scope.shopSlug, branchId: scope.branchId }
            : null;
    }

    public async clearLastScope(userId: number): Promise<void> {
        await this.deleteMetadataValue(`last_scope:${userId}`);
    }

    private async putMetadataValue(key: string, value: unknown): Promise<void> {
        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.metadata, 'readwrite');

            transaction.objectStore(STORES.metadata).put({ key, value });

            await transactionComplete(transaction);
        });
    }

    private async deleteMetadataValue(key: string): Promise<void> {
        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(STORES.metadata, 'readwrite');

            transaction.objectStore(STORES.metadata).delete(key);

            await transactionComplete(transaction);
        });
    }

    public async clearScope(): Promise<void> {
        const scopeKey = this.scopeKey;

        await this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(
                [STORES.summaries, STORES.drafts, STORES.commands, STORES.receipts, STORES.cursors, STORES.scopes, STORES.metadata],
                'readwrite',
            );

            for (const storeName of SCOPED_STORES) {
                const index = transaction.objectStore(storeName).index('scopeKey');
                const keys = await requestResult(index.getAllKeys(scopeKey));

                for (const key of keys) {
                    transaction.objectStore(storeName).delete(key);
                }
            }

            transaction.objectStore(STORES.cursors).delete(scopeKey);
            transaction.objectStore(STORES.scopes).delete(scopeKey);
            transaction.objectStore(STORES.metadata).delete('active_scope_key');

            await transactionComplete(transaction);
        });

        this.activeScope = null;
    }

    public async estimate(): Promise<StorageEstimate | null> {
        if (typeof navigator === 'undefined' || typeof navigator.storage?.estimate !== 'function') {
            return null;
        }

        try {
            return await navigator.storage.estimate();
        } catch {
            return null;
        }
    }

    public async requestPersistence(): Promise<boolean> {
        if (typeof navigator === 'undefined' || typeof navigator.storage?.persist !== 'function') {
            return false;
        }

        try {
            return await navigator.storage.persist();
        } catch {
            return false;
        }
    }

    private async listByScope<T>(storeName: typeof SCOPED_STORES[number]): Promise<T[]> {
        const scopeKey = this.scopeKey;

        return this.guard(async () => {
            const database = await this.database();
            const transaction = database.transaction(storeName, 'readonly');
            const records = await requestResult(
                transaction.objectStore(storeName).index('scopeKey').getAll(scopeKey),
            ) as T[];

            await transactionComplete(transaction);

            return records;
        });
    }

    private async database(): Promise<IDBDatabase> {
        if (!this.factory) {
            throw new CounterStorageError('UNAVAILABLE', 'This browser does not provide device storage.');
        }

        if (!this.databasePromise) {
            this.databasePromise = new Promise<IDBDatabase>((resolve, reject) => {
                const request = this.factory!.open(this.databaseName, DATABASE_VERSION);

                request.onupgradeneeded = (event) => {
                    const database = request.result;
                    const oldVersion = (event as IDBVersionChangeEvent).oldVersion ?? 0;

                    if (!database.objectStoreNames.contains(STORES.metadata)) {
                        database.createObjectStore(STORES.metadata, { keyPath: 'key' });
                    }

                    if (!database.objectStoreNames.contains(STORES.scopes)) {
                        database.createObjectStore(STORES.scopes, { keyPath: 'key' });
                    }

                    for (const storeName of SCOPED_STORES) {
                        if (!database.objectStoreNames.contains(storeName)) {
                            const store = database.createObjectStore(storeName, { keyPath: 'key' });
                            store.createIndex('scopeKey', 'scopeKey', { unique: false });
                        } else {
                            const store = request.transaction?.objectStore(storeName);

                            if (store && !store.indexNames.contains('scopeKey')) {
                                store.createIndex('scopeKey', 'scopeKey', { unique: false });
                            }
                        }
                    }

                    if (!database.objectStoreNames.contains(STORES.cursors)) {
                        database.createObjectStore(STORES.cursors, { keyPath: 'scopeKey' });
                    }

                    // Version 3: additive catalog cache only. Existing stores
                    // and queued commands are never dropped.
                    if (!database.objectStoreNames.contains(STORES.catalog)) {
                        database.createObjectStore(STORES.catalog, { keyPath: 'key' });
                    }

                    // Version 2: additive indexes only. Existing commands,
                    // receipts, drafts, summaries, and cursors are never dropped.
                    if (request.transaction && database.objectStoreNames.contains(STORES.commands)) {
                        const commands = request.transaction.objectStore(STORES.commands);

                        if (!commands.indexNames.contains('state')) {
                            commands.createIndex('state', 'state', { unique: false });
                        }
                    }

                    if (request.transaction && database.objectStoreNames.contains(STORES.metadata)) {
                        const metadata = request.transaction.objectStore(STORES.metadata);

                        metadata.put({ key: 'schema_migrated_from', value: oldVersion });
                        metadata.put({ key: 'schema_version', value: DATABASE_VERSION });
                    }
                };

                request.onsuccess = () => {
                    const database = request.result;

                    database.onversionchange = () => database.close();
                    resolve(database);
                };
                request.onerror = () => reject(toStorageError(request.error));
                request.onblocked = () => reject(new CounterStorageError(
                    'BLOCKED',
                    'Close other counter tabs before device storage can open.',
                ));
            }).catch((error) => {
                this.databasePromise = null;

                throw error;
            });
        }

        const promise = this.databasePromise;

        if (!promise) {
            throw new CounterStorageError('UNAVAILABLE', 'Device storage could not be opened.');
        }

        return promise;
    }

    private async guard<T>(operation: () => Promise<T>): Promise<T> {
        try {
            return await operation();
        } catch (error) {
            throw toStorageError(error);
        }
    }
}
