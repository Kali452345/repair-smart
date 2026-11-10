import type { CounterBootstrap, CounterSession } from './types';

export class CounterApiError extends Error {
    public constructor(
        public readonly status: number,
        public readonly code: string,
        message: string,
    ) {
        super(message);
    }
}

export interface CounterApiPort {
    session(): Promise<CounterSession>;
    bootstrap(shopSlug: string, branchId: string): Promise<CounterBootstrap>;
    logout(csrfToken: string): Promise<void>;
}

export class CounterApi implements CounterApiPort {
    public async session(): Promise<CounterSession> {
        return this.request<CounterSession>('/api/counter/v1/session');
    }

    public async bootstrap(shopSlug: string, branchId: string): Promise<CounterBootstrap> {
        return this.request<CounterBootstrap>(
            `/api/counter/v1/shops/${encodeURIComponent(shopSlug)}/branches/${encodeURIComponent(branchId)}/bootstrap`,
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

            throw new CounterApiError(response.status, code, message);
        }

        return payload as T;
    }
}
