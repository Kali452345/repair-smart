import type { CommandReceipt, CounterBootstrap, CounterCatalogResponse, CounterChangesPage, CounterCommandPayload, CounterRepairDetail, CounterSession, RepairConflict, TrackingLinkResponse } from './types';

export class CounterApiError extends Error {
    public constructor(
        public readonly status: number,
        public readonly code: string,
        message: string,
        public readonly fields: Record<string, string[]> = {},
        public readonly details: Record<string, unknown> = {},
    ) {
        super(message);
    }

    public conflict(): RepairConflict | null {
        const version = this.details.current_version;
        const status = this.details.current_status;

        return typeof version === 'number' && typeof status === 'string'
            ? { current_version: version, current_status: status, attempted_version: version }
            : null;
    }
}

export interface CounterApiPort {
    session(): Promise<CounterSession>;
    catalog(): Promise<CounterCatalogResponse>;
    bootstrap(shopSlug: string, branchId: string): Promise<CounterBootstrap>;
    repair(shopSlug: string, branchId: string, repairId: string): Promise<CounterRepairDetail>;
    changes(shopSlug: string, branchId: string, after: string): Promise<CounterChangesPage>;
    trackingLink(shopSlug: string, branchId: string, repairId: string): Promise<TrackingLinkResponse>;
    command(shopSlug: string, branchId: string, payload: CounterCommandPayload, csrfToken: string): Promise<CommandReceipt>;
    logout(csrfToken: string): Promise<void>;
}

export class CounterApi implements CounterApiPort {
    public async session(): Promise<CounterSession> {
        return this.request<CounterSession>('/api/counter/v1/session');
    }

    public async catalog(): Promise<CounterCatalogResponse> {
        return this.request<CounterCatalogResponse>('/api/counter/v1/catalog?limit=50');
    }

    public async bootstrap(shopSlug: string, branchId: string): Promise<CounterBootstrap> {
        return this.request<CounterBootstrap>(
            `/api/counter/v1/shops/${encodeURIComponent(shopSlug)}/branches/${encodeURIComponent(branchId)}/bootstrap`,
        );
    }

    public async repair(shopSlug: string, branchId: string, repairId: string): Promise<CounterRepairDetail> {
        return this.request<CounterRepairDetail>(
            `/api/counter/v1/shops/${encodeURIComponent(shopSlug)}/branches/${encodeURIComponent(branchId)}/repairs/${encodeURIComponent(repairId)}`,
        );
    }

    public async trackingLink(shopSlug: string, branchId: string, repairId: string): Promise<TrackingLinkResponse> {
        return this.request<TrackingLinkResponse>(
            `/api/counter/v1/shops/${encodeURIComponent(shopSlug)}/branches/${encodeURIComponent(branchId)}/repairs/${encodeURIComponent(repairId)}/tracking-link`,
        );
    }

    public async changes(shopSlug: string, branchId: string, after: string): Promise<CounterChangesPage> {
        return this.request<CounterChangesPage>(
            `/api/counter/v1/shops/${encodeURIComponent(shopSlug)}/branches/${encodeURIComponent(branchId)}/changes?after=${encodeURIComponent(after)}`,
        );
    }

    public async command(
        shopSlug: string,
        branchId: string,
        payload: CounterCommandPayload,
        csrfToken: string,
    ): Promise<CommandReceipt> {
        return this.request<CommandReceipt>(
            `/api/counter/v1/shops/${encodeURIComponent(shopSlug)}/branches/${encodeURIComponent(branchId)}/commands`,
            {
                method: 'POST',
                body: JSON.stringify(payload),
                headers: { 'X-CSRF-TOKEN': csrfToken },
            },
        );
    }

    public async logout(csrfToken: string): Promise<void> {
        await this.request<unknown>('/logout', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken },
        });
    }

    private async request<T>(url: string, init: RequestInit = {}): Promise<T> {
        const response = await fetch(url, {
            credentials: 'same-origin',
            ...init,
            headers: {
                Accept: 'application/json',
                ...(init.body === undefined ? {} : { 'Content-Type': 'application/json' }),
                ...(init.headers ?? {}),
            },
        });

        const payload = await response.json().catch(() => null);

        if (!response.ok) {
            const code = typeof payload?.error?.code === 'string' ? payload.error.code : 'REQUEST_FAILED';
            const message = typeof payload?.error?.message === 'string' ? payload.error.message : 'The request failed.';
            const fields = typeof payload?.error?.fields === 'object' && payload.error.fields !== null
                ? payload.error.fields as Record<string, string[]>
                : {};
            const details = typeof payload?.error?.details === 'object' && payload.error.details !== null
                ? payload.error.details as Record<string, unknown>
                : {};

            throw new CounterApiError(response.status, code, message, fields, details);
        }

        return payload as T;
    }
}
