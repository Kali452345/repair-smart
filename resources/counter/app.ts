import { CounterApi, CounterApiError, type CounterApiPort } from './api';
import { BrowserScopeStorage, firstScope, resolveStoredScope, scopeFor, type ScopeStorage } from './state';
import { createInitialState, type ActiveScope, type CounterState } from './types';
import { renderApp } from './views/app';

export class CounterController {
    private state: CounterState = createInitialState();
    private scopeVersion = 0;

    public constructor(
        private readonly root: HTMLElement,
        private readonly api: CounterApiPort = new CounterApi(),
        private readonly storage: ScopeStorage = new BrowserScopeStorage(),
    ) {}

    public getState(): CounterState {
        return this.state;
    }

    public async start(): Promise<void> {
        this.state = createInitialState();
        this.render();

        try {
            const session = await this.api.session();

            this.state = {
                ...this.state,
                user: session.user,
                csrfToken: session.csrf_token,
                shops: session.shops,
            };

            if (session.shops.length === 0) {
                this.state = { ...this.state, status: 'no_membership' };
                this.render();

                return;
            }

            const scope = resolveStoredScope(session.shops, this.storage.load(session.user.id));

            if (!scope) {
                this.state = { ...this.state, status: 'no_membership' };
                this.render();

                return;
            }

            this.setScope(scope);
            await this.loadBootstrap(scope);
        } catch (error) {
            this.handleError(error);
        }
    }

    public async selectShop(shopSlug: string): Promise<void> {
        const shop = this.state.shops.find((candidate) => candidate.slug === shopSlug);

        if (!shop) {
            return;
        }

        const scope = firstScope([shop]);

        if (!scope) {
            this.state = { ...this.state, status: 'no_membership', scope: null, bootstrap: null };
            this.render();

            return;
        }

        this.setScope(scope);
        await this.loadBootstrap(scope);
    }

    public async selectBranch(branchId: string): Promise<void> {
        if (!this.state.scope) {
            return;
        }

        const scope = scopeFor(this.state.scope.shop, branchId);

        if (!scope) {
            return;
        }

        this.setScope(scope);
        await this.loadBootstrap(scope);
    }

    public async retry(): Promise<void> {
        if (this.state.scope) {
            await this.loadBootstrap(this.state.scope);
        } else {
            await this.start();
        }
    }

    public async signOut(): Promise<void> {
        const userId = this.state.user?.id;
        const csrfToken = this.state.csrfToken;

        try {
            if (csrfToken) {
                await this.api.logout(csrfToken);
            }
        } catch {
            // Clear the local scope even if the server session already expired.
        } finally {
            this.scopeVersion++;

            if (userId !== undefined) {
                this.storage.clear(userId);
            }

            this.state = { ...createInitialState(), status: 'unauthenticated' };
            this.render();
        }
    }

    private setScope(scope: ActiveScope): void {
        this.state = {
            ...this.state,
            status: 'loading',
            scope,
            bootstrap: null,
            error: null,
            queueSearch: '',
            queueStatus: 'all',
            notice: null,
        };

        if (this.state.user) {
            this.storage.save(this.state.user.id, {
                shopSlug: scope.shop.slug,
                branchId: scope.branch.id,
            });
        }

        this.render();
    }

    private async loadBootstrap(scope: ActiveScope): Promise<void> {
        const version = ++this.scopeVersion;

        this.state = { ...this.state, status: 'loading', bootstrap: null, error: null };
        this.render();

        try {
            const bootstrap = await this.api.bootstrap(scope.shop.slug, scope.branch.id);

            if (version !== this.scopeVersion) {
                return;
            }

            this.state = { ...this.state, status: 'ready', bootstrap };
            this.render();
        } catch (error) {
            if (version !== this.scopeVersion) {
                return;
            }

            this.handleError(error);
        }
    }

    private handleError(error: unknown): void {
        if (error instanceof CounterApiError && (error.status === 401 || error.status === 419)) {
            this.state = { ...createInitialState(), status: 'unauthenticated' };
            this.render();

            return;
        }

        this.state = {
            ...this.state,
            status: 'error',
            error: error instanceof CounterApiError && error.status === 403
                ? 'Your shop or branch access changed. Sign in again or choose another scope.'
                : error instanceof CounterApiError && error.status === 404
                    ? 'This shop or branch is no longer available. Sign in again or choose another scope.'
                    : 'The counter could not load this scope. Check the connection and try again.',
        };
        this.render();

        if (error instanceof CounterApiError && (error.status === 403 || error.status === 404)) {
            this.scopeVersion++;
        }
    }

    private render(): void {
        this.root.innerHTML = renderApp(this.state);
        this.root.dataset.state = this.state.status;

        this.root.querySelector<HTMLButtonElement>('[data-counter-signout]')
            ?.addEventListener('click', () => void this.signOut());

        this.root.querySelector<HTMLButtonElement>('[data-counter-retry]')
            ?.addEventListener('click', () => void this.retry());

        this.root.querySelector<HTMLSelectElement>('[data-counter-shop]')
            ?.addEventListener('change', (event) => {
                const value = (event.currentTarget as HTMLSelectElement).value;
                void this.selectShop(value);
            });

        this.root.querySelector<HTMLSelectElement>('[data-counter-branch]')
            ?.addEventListener('change', (event) => {
                const value = (event.currentTarget as HTMLSelectElement).value;
                void this.selectBranch(value);
            });

        this.root.querySelector<HTMLInputElement>('[data-counter-search]')
            ?.addEventListener('input', (event) => {
                this.state = { ...this.state, queueSearch: (event.currentTarget as HTMLInputElement).value };
                this.applyQueueFilter();
            });

        this.root.querySelector<HTMLSelectElement>('[data-counter-filter]')
            ?.addEventListener('change', (event) => {
                this.state = { ...this.state, queueStatus: (event.currentTarget as HTMLSelectElement).value };
                this.applyQueueFilter();
            });

        this.root.querySelector<HTMLButtonElement>('[data-counter-clear-filters]')
            ?.addEventListener('click', () => {
                this.state = { ...this.state, queueSearch: '', queueStatus: 'all' };
                this.render();
            });

        this.root.querySelectorAll<HTMLElement>('[data-counter-new-intake]')
            .forEach((button) => button.addEventListener('click', () => {
                this.showNotice('The intake form arrives in F07-04.');
            }));

        this.root.querySelectorAll<HTMLAnchorElement>('[data-counter-job]')
            .forEach((link) => link.addEventListener('click', (event) => {
                event.preventDefault();
                this.showNotice('The job detail view arrives in F07-05.');
            }));

        if (this.state.notice) {
            this.showNotice(this.state.notice);
        }

        this.applyQueueFilter();
    }

    private applyQueueFilter(): void {
        const rows = Array.from(this.root.querySelectorAll<HTMLElement>('[data-queue-row]'));
        let visible = 0;

        for (const row of rows) {
            const query = this.state.queueSearch.trim().toLowerCase();
            const statusMatches = this.state.queueStatus === 'all' || row.dataset.status === this.state.queueStatus;
            const searchMatches = query === '' || (row.dataset.search ?? '').includes(query);
            const show = statusMatches && searchMatches;

            row.hidden = !show;

            if (show) {
                visible++;
            }
        }

        const count = this.root.querySelector<HTMLElement>('[data-queue-visible-count]');

        if (count) {
            count.textContent = String(visible);
        }

        const emptyFilter = this.root.querySelector<HTMLElement>('[data-empty-filter]');

        if (emptyFilter) {
            emptyFilter.hidden = rows.length === 0 || visible > 0;
        }
    }

    private showNotice(message: string): void {
        this.state = { ...this.state, notice: message };

        const notice = this.root.querySelector<HTMLElement>('[data-counter-notice]');

        if (notice) {
            notice.textContent = message;
            notice.hidden = false;
        }
    }
}
