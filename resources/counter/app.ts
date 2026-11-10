import { CounterApi, CounterApiError, type CounterApiPort } from './api';
import { BrowserScopeStorage, firstScope, resolveStoredScope, scopeFor, type ScopeStorage } from './state';
import { createInitialState, type ActiveScope, type CounterState, type IntakeCommandPayload } from './types';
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
        const scope = this.state.scope;

        if (scope) {
            await this.loadBootstrap(scope);
        } else {
            await this.start();
        }
    }

    public openIntake(): void {
        if (!this.state.scope) {
            return;
        }

        this.state = {
            ...this.state,
            screen: 'intake',
            notice: null,
            intakeSubmitting: false,
        };
        this.render();
    }

    public backToQueue(): void {
        this.state = {
            ...this.state,
            screen: 'queue',
            notice: null,
            intakeSubmitting: false,
        };
        this.render();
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
            screen: 'queue',
            intakeSubmitting: false,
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
            .forEach((button) => button.addEventListener('click', () => this.openIntake()));

        this.root.querySelector<HTMLButtonElement>('[data-intake-back]')
            ?.addEventListener('click', () => this.backToQueue());

        this.bindIntakeForm();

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

    private bindIntakeForm(): void {
        const form = this.root.querySelector<HTMLFormElement>('[data-intake-form]');

        if (!form) {
            return;
        }

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            void this.submitIntake(form);
        });

        this.root.querySelectorAll<HTMLInputElement>('[data-customer-mode], [data-device-mode]')
            .forEach((input) => input.addEventListener('change', () => this.toggleIntakeModes()));
    }

    private toggleIntakeModes(): void {
        const customerMode = this.root.querySelector<HTMLInputElement>('[data-customer-mode]:checked')?.value ?? 'new';
        const deviceMode = this.root.querySelector<HTMLInputElement>('[data-device-mode]:checked')?.value ?? 'new';
        const customerNew = this.root.querySelector<HTMLElement>('[data-customer-new]');
        const customerExisting = this.root.querySelector<HTMLElement>('[data-customer-existing]');
        const deviceNew = this.root.querySelector<HTMLElement>('[data-device-new]');
        const deviceExisting = this.root.querySelector<HTMLElement>('[data-device-existing]');

        if (customerNew) customerNew.hidden = customerMode !== 'new';
        if (customerExisting) customerExisting.hidden = customerMode !== 'existing';
        if (deviceNew) deviceNew.hidden = deviceMode !== 'new';
        if (deviceExisting) deviceExisting.hidden = deviceMode !== 'existing';
    }

    private async submitIntake(form: HTMLFormElement): Promise<void> {
        const scope = this.state.scope;
        const csrfToken = this.state.csrfToken;

        if (this.state.intakeSubmitting || !scope || !csrfToken) {
            return;
        }

        this.clearIntakeErrors();

        const data = new FormData(form);
        const value = (name: string): string => String(data.get(name) ?? '').trim();
        const customerMode = String(data.get('customer_mode') ?? 'new');
        const deviceMode = String(data.get('device_mode') ?? 'new');
        const errors: Record<string, string[]> = {};
        const customerName = value('customer_name');
        const customerPhone = value('customer_phone');
        const customerId = value('customer_id');
        const deviceType = value('device_type');
        const deviceBrand = value('device_brand');
        const deviceModel = value('device_model');
        const deviceId = value('device_id');
        const complaint = value('complaint');
        const conditionNote = value('condition_note');
        const smsOptIn = data.get('sms_opt_in') === 'on';

        if (customerMode === 'new') {
            if (customerName === '') errors.customer_name = ['Enter the customer name.'];
            if (customerName.length > 80) errors.customer_name = ['Customer names are limited to 80 characters.'];
            if (customerPhone.length > 32) errors.customer_phone = ['Phone numbers are limited to 32 characters.'];

            if (smsOptIn && customerPhone === '') {
                errors.customer_phone = ['Enter a valid phone before enabling SMS.'];
            }
        } else {
            if (customerId === '') errors.customer_id = ['Enter the authorized customer ID.'];
            if (deviceMode === 'existing' && customerId === '') errors.customer_id = ['Existing devices require an existing customer.'];
        }

        if (deviceMode === 'new') {
            if (deviceType === '') errors.device_type = ['Enter the device type.'];
            if (deviceBrand === '') errors.device_brand = ['Enter the device brand.'];
            if (deviceModel === '') errors.device_model = ['Enter the device model.'];

            if (deviceType.length > 40) errors.device_type = ['Device types are limited to 40 characters.'];
            if (deviceBrand.length > 40) errors.device_brand = ['Device brands are limited to 40 characters.'];
            if (deviceModel.length > 40) errors.device_model = ['Device models are limited to 40 characters.'];
        } else if (deviceId === '') {
            errors.device_id = ['Enter the authorized device ID.'];
        }

        if (complaint === '') errors.complaint = ['Describe the fault.'];
        if (complaint.length > 500) errors.complaint = ['Complaints are limited to 500 characters.'];
        if (conditionNote.length > 250) errors.condition_note = ['Condition notes are limited to 250 characters.'];

        if (Object.keys(errors).length > 0) {
            this.showIntakeErrors(errors);

            return;
        }

        const payload: IntakeCommandPayload = {
            op_id: newId(),
            type: 'intake',
            repair_id: newId(),
            expected_version: null,
            data: {
                customer: customerMode === 'existing'
                    ? { id: customerId }
                    : { name: customerName, phone: customerPhone === '' ? null : customerPhone },
                device: deviceMode === 'existing'
                    ? { id: deviceId }
                    : {
                        type: deviceType,
                        brand: deviceBrand,
                        model: deviceModel,
                        lock_state: String(data.get('device_lock_state') ?? 'unknown'),
                    },
                complaint,
                condition_note: conditionNote === '' ? null : conditionNote,
                sms_opt_in: smsOptIn,
            },
        };

        const submit = form.querySelector<HTMLButtonElement>('[data-intake-submit]');

        if (submit) {
            submit.disabled = true;
            submit.textContent = 'Saving…';
        }

        this.state = { ...this.state, intakeSubmitting: true };

        try {
            const receipt = await this.api.command(
                scope.shop.slug,
                scope.branch.id,
                payload,
                csrfToken,
            );

            this.state = {
                ...this.state,
                intakeSubmitting: false,
                screen: 'queue',
                notice: `Repair ${receipt.reference} saved.`,
            };

            await this.loadBootstrap(scope);
        } catch (error) {
            this.state = { ...this.state, intakeSubmitting: false };

            if (submit) {
                submit.disabled = false;
                submit.textContent = 'Save repair';
            }

            if (error instanceof CounterApiError && (error.status === 401 || error.status === 419)) {
                this.handleError(error);

                return;
            }

            if (error instanceof CounterApiError && error.status === 422) {
                this.showIntakeErrors(this.mapServerErrors(error.fields));

                return;
            }

            this.showIntakeGeneralError(
                error instanceof CounterApiError && (error.status === 403 || error.status === 404)
                    ? 'Your access changed or this repair scope is unavailable. Refresh and try again.'
                    : 'The repair could not be saved. Check the connection and try again.',
            );
        }
    }

    /**
     * @param {Record<string, string[]>} fields
     * @returns {Record<string, string[]>}
     */
    private mapServerErrors(fields: Record<string, string[]>): Record<string, string[]> {
        const map: Record<string, string> = {
            'customer.name': 'customer_name',
            'customer.phone': 'customer_phone',
            phone: 'customer_phone',
            'customer.id': 'customer_id',
            device: 'device_type',
            'device.id': 'device_id',
            'device.device_type': 'device_type',
            'device.make': 'device_brand',
            'device.model': 'device_model',
            'data.customer.name': 'customer_name',
            'data.customer.phone': 'customer_phone',
            'data.customer.id': 'customer_id',
            'data.device.type': 'device_type',
            'data.device.brand': 'device_brand',
            'data.device.model': 'device_model',
            'data.device.id': 'device_id',
            complaint: 'complaint',
            condition_note: 'condition_note',
            sms_opt_in: 'sms_opt_in',
        };
        const mapped: Record<string, string[]> = {};

        for (const [field, messages] of Object.entries(fields)) {
            const target = map[field];

            if (target) {
                mapped[target] = messages;
            } else {
                mapped._general = [...(mapped._general ?? []), ...messages];
            }
        }

        return mapped;
    }

    private showIntakeErrors(errors: Record<string, string[]>): void {
        this.clearIntakeErrors();
        let first: HTMLElement | null = null;

        for (const [field, messages] of Object.entries(errors)) {
            if (field === '_general') {
                this.showIntakeGeneralError(messages[0] ?? 'The request contains invalid input.');

                continue;
            }

            const error = this.root.querySelector<HTMLElement>(`[data-error-for="${field}"]`);
            const input = this.root.querySelector<HTMLElement>(`[data-intake-field="${field}"]`);

            if (error) {
                error.textContent = messages[0] ?? 'Invalid value.';
                error.hidden = false;
            }

            if (input) {
                input.setAttribute('aria-invalid', 'true');

                if (!first) {
                    first = input;
                }
            }
        }

        first?.focus();
    }

    private clearIntakeErrors(): void {
        this.root.querySelectorAll<HTMLElement>('[data-error-for]').forEach((error) => {
            error.textContent = '';
            error.hidden = true;
        });

        this.root.querySelectorAll<HTMLElement>('[data-intake-field]').forEach((input) => {
            input.removeAttribute('aria-invalid');
        });

        this.showIntakeGeneralError(null);
    }

    private showIntakeGeneralError(message: string | null): void {
        const general = this.root.querySelector<HTMLElement>('[data-intake-general-error]');

        if (!general) {
            return;
        }

        general.textContent = message ?? '';
        general.hidden = message === null;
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


function newId(): string {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }

    return '00000000-0000-4000-8000-000000000000';
}
