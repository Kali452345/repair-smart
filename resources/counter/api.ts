import type { FinanceResponse } from './finance';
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

export interface CustomerMatch { id: string; name: string; phone: string | null }
export interface RepairMatch { device_summary?: string; status_key?: string; id: string; reference: string; customer_id?: string; device_id?: string; customer?: CustomerMatch | null }
export interface IntakeLookup { customers: CustomerMatch[]; repairs: RepairMatch[] }

export interface CatalogQuery {
    q?: string;
    type?: 'phone' | 'laptop';
    offset?: number;
}

export interface CounterApiPort {
    finance?(shop: string, branch: string, repair: string | undefined, body: Record<string, unknown> | undefined, csrf: string): Promise<FinanceResponse>;
    unlock?(shop: string, branch: string, repair: string, csrf: string, operation: 'save' | 'reveal' | 'clear', data?: import('./unlock').UnlockCapture): Promise<{ kind?: string; unlock_value?: string }>;
    lookup(shopSlug: string, branchId: string, term: string): Promise<IntakeLookup>;
    lookupRepairs?(shopSlug: string, branchId: string, term: string): Promise<RepairMatch[]>;
    session(): Promise<CounterSession>;
    catalog(options?: CatalogQuery): Promise<CounterCatalogResponse>;
    bootstrap(shopSlug: string, branchId: string): Promise<CounterBootstrap>;
    repair(shopSlug: string, branchId: string, repairId: string): Promise<CounterRepairDetail>;
    changes(shopSlug: string, branchId: string, after: string): Promise<CounterChangesPage>;
    trackingLink(shopSlug: string, branchId: string, repairId: string): Promise<TrackingLinkResponse>;
    command(shopSlug: string, branchId: string, payload: CounterCommandPayload, csrfToken: string): Promise<CommandReceipt>;
    logout(csrfToken: string): Promise<void>;
}

export class CounterApi implements CounterApiPort {
    public async finance(shop: string, branch: string, repair: string | undefined, body: Record<string, unknown> | undefined, csrf: string): Promise<FinanceResponse> {
        const path = `/api/counter/v1/shops/${encodeURIComponent(shop)}/branches/${encodeURIComponent(branch)}`;
        const route = repair ? `${path}/repairs/${encodeURIComponent(repair)}/finance` : `${path}/finance`;
        return this.request<FinanceResponse>(route, body ? {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(body),
        } : undefined);
    }
    public async lookupRepairs(shopSlug: string, branchId: string, term: string): Promise<RepairMatch[]> {
        const response = await this.request<{results: RepairMatch[]}>(`/api/counter/v1/shops/${encodeURIComponent(shopSlug)}/branches/${encodeURIComponent(branchId)}/lookup?mode=repair&q=${encodeURIComponent(term)}`);
        return response.results;
    }
    public async unlock(shop: string, branch: string, repair: string, csrf: string, operation: 'save' | 'reveal' | 'clear', data?: import('./unlock').UnlockCapture): Promise<{ kind?: string; unlock_value?: string }> {
        return this.request(`/api/counter/v1/shops/${encodeURIComponent(shop)}/branches/${encodeURIComponent(branch)}/repairs/${encodeURIComponent(repair)}/unlock`, {
            method: operation === 'save' ? 'PUT' : operation === 'clear' ? 'DELETE' : 'POST',
            headers: { 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(data ?? {}),
        });
    }
    public async lookup(shopSlug: string, branchId: string, term: string): Promise<IntakeLookup> {
        const base = `/api/counter/v1/shops/${encodeURIComponent(shopSlug)}/branches/${encodeURIComponent(branchId)}/lookup`;
        const query = encodeURIComponent(term);
        const [customers, repairs] = await Promise.all([
            this.request<{ results: CustomerMatch[] }>(`${base}?mode=customer&q=${query}`),
            this.request<{ results: RepairMatch[] }>(`${base}?mode=repair&q=${query}`),
        ]);
        return { customers: customers.results, repairs: repairs.results };
    }

    public async session(): Promise<CounterSession> {
        return this.request<CounterSession>('/api/counter/v1/session');
    }

    public async catalog(options: CatalogQuery = {}): Promise<CounterCatalogResponse> {
        const params = new URLSearchParams({ limit: '50' });
        if (options.q?.trim()) params.set('q', options.q.trim());
        if (options.type) params.set('type', options.type);
        if (options.offset) params.set('offset', String(options.offset));
        return this.request<CounterCatalogResponse>(`/api/counter/v1/catalog?${params}`);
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
