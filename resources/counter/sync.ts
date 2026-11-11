import type { CounterApiPort } from './api';
import { CounterApiError } from './api';
import { readyCommands, retryDelayMs } from './commands';
import {
    SyncLeaseLostError,
    type CounterStorePort,
    type StoredCommand,
    type SyncClaim,
} from './storage';

export interface SyncRunnerOptions {
    store: CounterStorePort;
    api: CounterApiPort;
    shopSlug: string;
    branchId: string;
    scopeKey: string;
    csrfToken: string;
    ownerId: string;
    now?: () => number;
    limit?: number;
}

export interface SyncRunnerPort {
    run(): Promise<SyncResult>;
}

export type SyncStatus = 'completed' | 'locked' | 'lease_lost' | 'auth_expired' | 'retrying';

export interface SyncResult {
    status: SyncStatus;
    accepted: number;
    conflicts: number;
    rejected: number;
    retried: number;
    pages: number;
    reset: boolean;
}

export class SyncRunner implements SyncRunnerPort {
    private readonly now: () => number;
    private readonly limit: number;

    public constructor(private readonly options: SyncRunnerOptions) {
        this.now = options.now ?? (() => Date.now());
        this.limit = options.limit ?? 20;
    }

    public async run(): Promise<SyncResult> {
        const locks = typeof navigator !== 'undefined'
            ? (navigator as Navigator & { locks?: LockManager }).locks
            : undefined;

        if (locks) {
            return locks.request(`repair-smart-sync:${this.options.scopeKey}`, { mode: 'exclusive' }, () => this.runWithLease());
        }

        return this.runWithLease();
    }

    private async runWithLease(): Promise<SyncResult> {
        let claim = await this.options.store.claimSyncLock(this.options.ownerId);

        if (!claim) {
            return this.result('locked');
        }

        const result = this.result('completed');

        try {
            const existing = await this.options.store.listCommands();

            for (const command of existing) {
                if (command.state === 'syncing') {
                    await this.options.store.updateCommandState(command.opId, 'pending', claim).catch(() => {});
                }
            }

            for (let processed = 0; processed < this.limit; processed++) {
                if (!(await this.options.store.isSyncLockCurrent(claim))) {
                    return { ...result, status: 'lease_lost' };
                }

                const commands = await this.options.store.listCommands();
                const ready = readyCommands(commands, this.now());

                if (ready.length === 0) {
                    break;
                }

                const command = ready[0];

                try {
                    await this.options.store.updateCommandState(command.opId, 'syncing', claim);
                    const receipt = await this.options.api.command(
                        this.options.shopSlug,
                        this.options.branchId,
                        command.payload,
                        this.options.csrfToken,
                    );

                    await this.options.store.completeCommand(
                        command.opId,
                        claim,
                        {
                            opId: command.opId,
                            repairId: command.repairId,
                            version: receipt.version,
                            reference: receipt.reference,
                            acceptedAt: receipt.accepted_at,
                        },
                        await this.acceptedSummary(command, receipt),
                    );
                    result.accepted++;
                } catch (error) {
                    if (error instanceof SyncLeaseLostError) {
                        return { ...result, status: 'lease_lost' };
                    }

                    if (error instanceof CounterApiError && (error.status === 401 || error.status === 419)) {
                        await this.options.store.updateCommandState(command.opId, 'pending', claim).catch(() => {});

                        return { ...result, status: 'auth_expired' };
                    }

                    if (error instanceof CounterApiError && error.code === 'VERSION_CONFLICT') {
                        await this.options.store.updateCommandState(command.opId, 'conflict', claim, undefined, {
                            code: error.code,
                            message: error.message,
                            fields: error.fields,
                            details: error.details,
                        }).catch(() => {});
                        result.conflicts++;

                        continue;
                    }

                    if (error instanceof CounterApiError && (error.status === 422 || error.status === 403 || error.status === 404)) {
                        await this.options.store.updateCommandState(command.opId, 'rejected', claim, undefined, {
                            code: error.code,
                            message: error.message,
                            fields: error.fields,
                            details: error.details,
                        }).catch(() => {});
                        result.rejected++;

                        continue;
                    }

                    const attempts = (command.attempts ?? 0) + 1;
                    const nextAttemptAt = new Date(this.now() + retryDelayMs(attempts)).toISOString();

                    await this.options.store.updateCommandState(command.opId, 'pending', claim, {
                        attempts,
                        nextAttemptAt,
                    }).catch(() => {});
                    result.retried++;

                    return { ...result, status: 'retrying' };
                }
            }

            if (!(await this.options.store.isSyncLockCurrent(claim))) {
                return { ...result, status: 'lease_lost' };
            }

            const cursor = await this.options.store.getCursor();
            let after = cursor?.cursor ?? '0';
            let pages = 0;

            try {
                while (pages < 100) {
                    const page = await this.options.api.changes(
                        this.options.shopSlug,
                        this.options.branchId,
                        after,
                    );

                    await this.options.store.applyChanges(page);
                    pages++;

                    if (!page.has_more) {
                        break;
                    }

                    after = page.next_cursor;
                }

                result.pages = pages;
            } catch (error) {
                if (error instanceof CounterApiError && error.code === 'RESET_REQUIRED') {
                    const bootstrap = await this.options.api.bootstrap(this.options.shopSlug, this.options.branchId);
                    await this.options.store.saveBootstrap(bootstrap);
                    result.reset = true;
                } else if (error instanceof CounterApiError && (error.status === 401 || error.status === 419)) {
                    return { ...result, status: 'auth_expired' };
                } else {
                    result.retried++;

                    return { ...result, status: 'retrying' };
                }
            }

            return result;
        } finally {
            if (claim) {
                await this.options.store.releaseSyncLock(claim).catch(() => {});
            }
        }
    }

    private async acceptedSummary(
        command: StoredCommand,
        receipt: { repair_id: string; reference: string; version: number; accepted_at: string },
    ): Promise<{
        repairId: string;
        reference: string;
        deviceSummary: string;
        status: string;
        version: number;
        updatedAt: string;
        pending: boolean;
        localReference: null;
    }> {
        const summaries = await this.options.store.listSummaries();
        const existing = summaries.find((summary) => summary.repairId === command.repairId);
        const status = command.payload.type === 'set_status' ? command.payload.data.status : 'received';
        let deviceSummary = existing?.deviceSummary ?? 'Device';

        if (command.payload.type === 'intake' && 'type' in command.payload.data.device && !existing) {
            deviceSummary = [command.payload.data.device.brand, command.payload.data.device.model]
                .filter(Boolean)
                .join(' ') || 'Device';
        }

        return {
            repairId: command.repairId,
            reference: receipt.reference,
            deviceSummary,
            status,
            version: receipt.version,
            updatedAt: new Date(this.now()).toISOString(),
            pending: false,
            localReference: null,
        };
    }

    private result(status: SyncStatus): SyncResult {
        return { status, accepted: 0, conflicts: 0, rejected: 0, retried: 0, pages: 0, reset: false };
    }
}
