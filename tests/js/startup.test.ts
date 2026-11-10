// @vitest-environment jsdom

import { beforeEach, describe, expect, it, vi } from 'vitest';
import { CounterController } from '../../resources/counter/app';
import { CounterApiError, type CounterApiPort } from '../../resources/counter/api';
import type { CounterBootstrap, CounterSession } from '../../resources/counter/types';

const session: CounterSession = {
    user: { id: 7, name: 'Multi Shop Desk', is_platform_admin: false },
    csrf_token: 'csrf-token',
    shops: [
        {
            id: 'shop-alpha',
            slug: 'alpha-repairs',
            name: 'Alpha Repairs',
            role: 'front_desk',
            branches: [
                { id: 'branch-alpha-main', name: 'Alpha Main' },
                { id: 'branch-alpha-annex', name: 'Alpha Annex' },
            ],
        },
        {
            id: 'shop-beta',
            slug: 'beta-repairs',
            name: 'Beta Repairs',
            role: 'front_desk',
            branches: [{ id: 'branch-beta-main', name: 'Beta Main' }],
        },
    ],
};

class FakeApi implements CounterApiPort {
    public logoutCalls = 0;
    public bootstrapCalls: Array<{ shopSlug: string; branchId: string }> = [];
    public sessionImpl: () => Promise<CounterSession> = async () => session;
    public bootstrapImpl: (shopSlug: string, branchId: string) => Promise<CounterBootstrap> = async (shopSlug, branchId) => bootstrapFor(shopSlug, branchId);

    public async session(): Promise<CounterSession> {
        return this.sessionImpl();
    }

    public async bootstrap(shopSlug: string, branchId: string): Promise<CounterBootstrap> {
        this.bootstrapCalls.push({ shopSlug, branchId });

        return this.bootstrapImpl(shopSlug, branchId);
    }

    public async logout(): Promise<void> {
        this.logoutCalls++;
    }
}

function bootstrapFor(shopSlug: string, branchId: string): CounterBootstrap {
    const shop = session.shops.find((candidate) => candidate.slug === shopSlug);
    const branch = shop?.branches.find((candidate) => candidate.id === branchId);

    if (!shop || !branch) {
        throw new CounterApiError(404, 'NOT_FOUND', 'Missing fixture scope.');
    }

    return {
        shop: { id: shop.id, slug: shop.slug, name: shop.name },
        branch: { id: branch.id, name: branch.name },
        settings_revision: 1,
        cursor: '2',
        recent: [{}, {}],
        server_time: '2026-11-10T12:00:00+00:00',
        lease_expires_at: '2026-11-11T12:00:00+00:00',
    };
}

function makeController(api = new FakeApi()): { controller: CounterController; root: HTMLElement } {
    const root = document.createElement('div');
    document.body.append(root);

    return { controller: new CounterController(root, api), root };
}

beforeEach(() => {
    sessionStorage.clear();
    document.body.innerHTML = '';
    vi.restoreAllMocks();
});

describe('counter startup', () => {
    it('shows the sign-in state for an unauthenticated session', async () => {
        const api = new FakeApi();
        api.sessionImpl = async () => {
            throw new CounterApiError(401, 'UNAUTHENTICATED', 'Sign in.');
        };
        const { controller, root } = makeController(api);

        await controller.start();

        expect(controller.getState().status).toBe('unauthenticated');
        expect(root.textContent).toContain('Sign in to the counter');
        expect(root.querySelector('[data-counter-signout]')).toBeNull();
    });

    it('loads the first scope and renders the persistent header', async () => {
        const { controller, root } = makeController();

        await controller.start();

        const state = controller.getState();

        expect(state.status).toBe('ready');
        expect(state.scope?.shop.slug).toBe('alpha-repairs');
        expect(state.scope?.branch.name).toBe('Alpha Main');
        expect(state.bootstrap?.branch.name).toBe('Alpha Main');
        expect(root.querySelector('[data-counter-scope]')?.textContent).toContain('Alpha Repairs');
        expect(root.querySelector('[data-counter-scope]')?.textContent).toContain('Alpha Main');
        expect(root.textContent).toContain('Counter ready');
        expect(root.querySelectorAll('[data-counter-shop] option')).toHaveLength(2);
        expect(root.querySelectorAll('[data-counter-branch] option')).toHaveLength(2);
    });

    it('shows no-membership when there are no authorized shops', async () => {
        const api = new FakeApi();
        api.sessionImpl = async () => ({ ...session, shops: [] });
        const { controller, root } = makeController(api);

        await controller.start();

        expect(controller.getState().status).toBe('no_membership');
        expect(root.textContent).toContain('No shop access');
    });

    it('clears the previous bootstrap before loading a switched shop', async () => {
        const api = new FakeApi();
        let resolveBeta: (value: CounterBootstrap) => void = () => {};
        const betaPromise = new Promise<CounterBootstrap>((resolve) => {
            resolveBeta = resolve;
        });

        api.bootstrapImpl = async (shopSlug, branchId) => {
            if (shopSlug === 'beta-repairs') {
                return betaPromise;
            }

            return bootstrapFor(shopSlug, branchId);
        };

        const { controller, root } = makeController(api);
        await controller.start();

        const switching = controller.selectShop('beta-repairs');

        expect(controller.getState().scope?.shop.slug).toBe('beta-repairs');
        expect(controller.getState().bootstrap).toBeNull();
        expect(root.querySelector('[data-counter-scope]')?.textContent).toContain('Beta Repairs');

        resolveBeta(bootstrapFor('beta-repairs', 'branch-beta-main'));
        await switching;

        expect(controller.getState().status).toBe('ready');
        expect(controller.getState().bootstrap?.branch.name).toBe('Beta Main');
        expect(api.bootstrapCalls.at(-1)).toEqual({ shopSlug: 'beta-repairs', branchId: 'branch-beta-main' });
    });

    it('loads only the selected branch and saves the scope', async () => {
        const { controller, root } = makeController();
        await controller.start();

        await controller.selectBranch('branch-alpha-annex');

        expect(controller.getState().scope?.branch.name).toBe('Alpha Annex');
        expect(controller.getState().bootstrap?.branch.name).toBe('Alpha Annex');
        expect(root.querySelector('[data-counter-scope]')?.textContent).toContain('Alpha Annex');
        expect(JSON.parse(sessionStorage.getItem('repair-smart.counter.scope.7') ?? '{}')).toEqual({
            shopSlug: 'alpha-repairs',
            branchId: 'branch-alpha-annex',
        });
    });

    it('falls back to the first scope when stored scope is invalid', async () => {
        sessionStorage.setItem('repair-smart.counter.scope.7', JSON.stringify({
            shopSlug: 'missing-shop',
            branchId: 'missing-branch',
        }));

        const { controller } = makeController();
        await controller.start();

        expect(controller.getState().scope?.shop.slug).toBe('alpha-repairs');
        expect(controller.getState().scope?.branch.id).toBe('branch-alpha-main');
    });

    it('shows a retry state after bootstrap failure and recovers', async () => {
        const api = new FakeApi();
        api.bootstrapImpl = async () => {
            throw new CounterApiError(500, 'SERVER_ERROR', 'Synthetic bootstrap failure.');
        };
        const { controller, root } = makeController(api);

        await controller.start();

        expect(controller.getState().status).toBe('error');
        expect(controller.getState().bootstrap).toBeNull();
        expect(root.textContent).toContain('Counter could not start');

        api.bootstrapImpl = async (shopSlug, branchId) => bootstrapFor(shopSlug, branchId);
        await controller.retry();

        expect(controller.getState().status).toBe('ready');
        expect(root.textContent).toContain('Counter ready');
    });

    it('signs out, clears the stored scope, and returns to sign-in', async () => {
        const api = new FakeApi();
        const { controller, root } = makeController(api);
        await controller.start();

        await controller.signOut();

        expect(api.logoutCalls).toBe(1);
        expect(controller.getState().status).toBe('unauthenticated');
        expect(controller.getState().scope).toBeNull();
        expect(sessionStorage.getItem('repair-smart.counter.scope.7')).toBeNull();
        expect(root.textContent).toContain('Sign in to the counter');
    });

    it('escapes shop labels before rendering', async () => {
        const api = new FakeApi();
        api.sessionImpl = async () => ({
            ...session,
            shops: [{
                id: 'shop-xss',
                slug: 'xss-shop',
                name: '<script>alert(1)</script>',
                role: 'owner',
                branches: [{ id: 'branch-xss', name: 'Main' }],
            }],
        });
        api.bootstrapImpl = async () => ({
            shop: { id: 'shop-xss', slug: 'xss-shop', name: '<script>alert(1)</script>' },
            branch: { id: 'branch-xss', name: 'Main' },
            settings_revision: 1,
            cursor: '0',
            recent: [],
            server_time: '2026-11-10T12:00:00+00:00',
            lease_expires_at: '2026-11-11T12:00:00+00:00',
        });
        const { controller, root } = makeController(api);

        await controller.start();

        expect(controller.getState().status).toBe('ready');
        expect(root.querySelector('script')).toBeNull();
        expect(root.textContent).toContain('<script>alert(1)</script>');
    });

    it('reacts to shop selector changes', async () => {
        const { controller, root } = makeController();
        await controller.start();

        const select = root.querySelector<HTMLSelectElement>('[data-counter-shop]');
        expect(select).not.toBeNull();
        select!.value = 'beta-repairs';
        select!.dispatchEvent(new Event('change'));

        await vi.waitFor(() => {
            expect(controller.getState().scope?.shop.slug).toBe('beta-repairs');
            expect(controller.getState().status).toBe('ready');
        });
    });
});
