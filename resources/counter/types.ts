export interface SessionUser {
    id: number;
    name: string;
    is_platform_admin: boolean;
}

export interface BranchChoice {
    id: string;
    name: string;
}

export interface ShopChoice {
    id: string;
    slug: string;
    name: string;
    role: 'owner' | 'front_desk';
    branches: BranchChoice[];
}

export interface CounterSession {
    user: SessionUser;
    csrf_token: string;
    shops: ShopChoice[];
}

export interface CounterBootstrap {
    shop: { id: string; slug: string; name: string };
    branch: { id: string; name: string };
    settings_revision: number;
    cursor: string;
    recent: unknown[];
    server_time: string;
    lease_expires_at: string;
}

export interface ActiveScope {
    shop: ShopChoice;
    branch: BranchChoice;
}

export type CounterStatus = 'loading' | 'unauthenticated' | 'no_membership' | 'ready' | 'error';

export interface CounterState {
    status: CounterStatus;
    user: SessionUser | null;
    csrfToken: string | null;
    shops: ShopChoice[];
    scope: ActiveScope | null;
    bootstrap: CounterBootstrap | null;
    error: string | null;
}

export function createInitialState(): CounterState {
    return {
        status: 'loading',
        user: null,
        csrfToken: null,
        shops: [],
        scope: null,
        bootstrap: null,
        error: null,
    };
}
