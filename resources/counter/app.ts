import { CounterApi, CounterApiError, type CatalogQuery, type CounterApiPort } from './api';
import { BrowserScopeStorage, firstScope, resolveStoredScope, scopeFor, type ScopeStorage } from './state';
import { blockingCommand, commandCanSend, predictedExpectedVersion, unresolvedCommand } from './commands';
import { CounterStorageError, CounterStore, leaseState, scopeKeyFor, type CounterStorageScope, type CounterStorePort, type IntakeDraftPayload, type StoredCommand } from './storage';
import { SyncRunner, type SyncRunnerOptions, type SyncRunnerPort, type SyncResult } from './sync';
import { createInitialState, type ActiveScope, type CounterBootstrap, type CounterCatalogEntry, type CounterSession, type CounterState, type IntakeCommandPayload, type QueueView, type StatusCommandPayload } from './types';
import { catalogConnectivityHint, catalogPageHtml, catalogResultsHtml, selectedCatalogHtml, catalogModelCodes, modelCodeOptions } from './catalog';
import { renderTrackingPanel } from './views/detail';
import { emptyFilterCopy, matchesView } from './views/queue';
import { attachFinancePanel } from './finance';
import { renderApp } from './views/app';
import { bindCustomerLookup, bindRepairVisit } from './customer-lookup';
import { bindIntakeWizard, closeCatalog, showIntakeStep } from './intake-wizard';
import { bindUnlockEditor, readUnlockEditor, snapshotUnlockEditor } from './unlock';
import { bindRepairUnlock } from './repair-unlock';
import { bindRepairHandoff } from './views/handoff';

type SyncFactory = (options: SyncRunnerOptions) => SyncRunnerPort;

export class CounterController {
    private state: CounterState;
    private scopeVersion = 0;
    private detailVersion = 0;
    private detailRepairId: string | null = null;
    private returnScreen: 'queue' | 'technician' = 'queue';
    private catalogRequestVersion = 0;
    private readonly canShare = typeof navigator !== 'undefined' && typeof navigator.share === 'function';
    private draftTimer: ReturnType<typeof setTimeout> | null = null;
    private syncInFlight = false;
    private syncListenersAttached = false;
    private menuListenersAttached = false;
    private financeTimer: number | undefined;
    private readonly refreshFinance = (): void => {
        if (document.hidden || !navigator.onLine) return;
        this.root.querySelector('[data-finance-key]')?.dispatchEvent(new Event('counter-finance-refresh'));
    };
    private readonly boundOnlineSync = (): void => { this.refreshFinance(); void this.syncNow(false, true); };
    private readonly boundFocusSync = (): void => { this.refreshFinance(); void this.syncNow(false); };
    private readonly boundCatalogConnectivity = (): void => { this.renderCatalogResults(); };
    private readonly boundMenuOutsideClose = (event: Event): void => {
        const menu = this.root.querySelector<HTMLDetailsElement>('[data-workspace-menu][open]');
        if (!menu || !(event.target instanceof Node) || menu.contains(event.target)) return;
        menu.open = false;
    };

    public constructor(
        private readonly root: HTMLElement,
        private readonly api: CounterApiPort = new CounterApi(),
        private readonly storage: ScopeStorage = new BrowserScopeStorage(),
        private readonly store: CounterStorePort = new CounterStore(),
        private readonly syncFactory: SyncFactory = (options) => new SyncRunner(options),
    ) {
        this.state = { ...createInitialState(), canShare: this.canShare };
    }

    public getState(): CounterState {
        return this.state;
    }

    public async start(): Promise<void> {
        this.catalogRequestVersion++;
        this.state = { ...createInitialState(), canShare: this.canShare };
        this.render();

        let session: CounterSession | null = null;

        try {
            session = await this.api.session();
        } catch (error) {
            if (this.isOfflineError(error)) {
                const saved = await this.store.getLastSession().catch(() => null);

                if (saved) {
                    await this.startWithSession(saved);

                    return;
                }
            }

            if (error instanceof CounterApiError && (error.status === 401 || error.status === 419)) {
                await this.store.clearLastSession().catch(() => {});
            }

            this.handleError(error);

            return;
        }

        if (!session) {
            return;
        }

        try {
            await this.store.saveLastSession(session);
        } catch {
            // The online counter still works when the session cannot be cached.
        }

        await this.startWithSession(session);
    }

    private async startWithSession(session: CounterSession): Promise<void> {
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

        const persisted = await this.store.getLastScope(session.user.id).catch(() => null);
        const stored = this.storage.load(session.user.id) ?? persisted;
        const scope = resolveStoredScope(session.shops, stored);

        if (!scope) {
            this.state = { ...this.state, status: 'no_membership' };
            this.render();

            return;
        }

        await this.setScope(scope);
        await this.loadBootstrap(scope);
    }

    public hasTransientUnlock(): boolean {
        return Boolean(snapshotUnlockEditor(this.root)?.value);
    }

    private isOfflineError(error: unknown): boolean {
        return error instanceof TypeError
            || (error instanceof CounterApiError && (error.status === 0 || error.status >= 500));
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

        await this.setScope(scope);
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

        await this.setScope(scope);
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
        if (this.state.scope.shop.role === 'technician') return;

        const offlineWritable = !this.state.authPaused
            && this.state.storageStatus === 'ready'
            && this.state.lease === 'valid';

        if (this.state.offline && !offlineWritable) {
            this.showNotice('Offline storage is not ready. Reconnect before creating a new repair.');

            return;
        }

        this.state = {
            ...this.state,
            screen: 'intake',
            notice: null,
            intakeSubmitting: false,
            draftStatus: 'idle',
            intakePrefill: null,
            intakeCatalogQuery: '',
            intakeCatalogId: null,
            intakeCatalogEntry: null,
        };
        this.render();
        void this.loadCatalog();
        const form = this.root.querySelector<HTMLFormElement>('[data-intake-form]');
        if (form) void this.restoreIntakeDraft(form);
    }

    public openTechnicianDesk(): void {
        const form = this.root.querySelector<HTMLFormElement>('[data-intake-form]');
        if (form) { this.cancelDraftSave(); void this.saveDraft(form); }
        this.state = { ...this.state, screen: 'technician', shareUrl: null, notice: null };
        this.render();
        this.root.querySelector<HTMLElement>('[data-visit-search]')?.focus();
    }

    public openRepairVisit(): void {
        const form = this.root.querySelector<HTMLFormElement>('[data-intake-form]');
        if (form) { this.cancelDraftSave(); void this.saveDraft(form); }
        this.state = { ...this.state, screen: 'visit', shareUrl: null };
        this.render();
        this.root.querySelector<HTMLElement>('[data-visit-search]')?.focus();
    }

    public backToQueue(): void {
        const intake = this.root.querySelector<HTMLFormElement>('[data-intake-form]');
        if (intake) void this.saveDraft(intake);
        this.cancelDraftSave();
        this.detailVersion++;
        this.state = {
            ...this.state,
            screen: 'queue',
            notice: null,
            intakeSubmitting: false,
            detail: null,
            detailLoading: false,
            detailSubmitting: false,
            detailError: null,
            conflict: null,
            pendingStatus: null,
            shareUrl: null,
            shareLoading: false,
            shareFeedback: null,
            draftStatus: 'idle',
            intakePrefill: null,
            intakeCatalogQuery: '',
            intakeCatalogId: null,
            intakeCatalogEntry: null,
        };
        this.render();
        void this.refreshIssues();
    }

    public async openDetail(repairId: string, notice: string | null = null): Promise<void> {
        const scope = this.state.scope;

        if (!scope) {
            return;
        }

        if (this.state.screen === 'technician' || this.state.screen === 'queue' || this.state.screen === 'visit') {
            this.returnScreen = this.state.screen === 'technician' ? 'technician' : 'queue';
        }
        this.detailRepairId = repairId;
        this.cancelDraftSave();

        this.state = {
            ...this.state,
            screen: 'detail',
            notice,
            detail: null,
            detailLoading: true,
            detailSubmitting: false,
            detailError: null,
            conflict: null,
            pendingStatus: null,
            shareUrl: null,
            shareLoading: false,
            shareFeedback: null,
        };
        this.render();

        await this.loadDetail(scope, repairId, false);
    }

    public async reloadDetail(): Promise<void> {
        const scope = this.state.scope;
        const detail = this.state.detail;

        if (!scope || !detail) {
            return;
        }

        await this.loadDetail(scope, detail.id, false);
    }

    public async retryDetail(): Promise<void> {
        const repairId = this.state.detail?.id ?? this.detailRepairId;
        if (this.state.screen !== 'detail' || !repairId) return;

        await this.openDetail(repairId);
    }

    private async refreshIssues(): Promise<void> {
        if (this.state.storageStatus !== 'ready') {
            return;
        }

        try {
            const commands = await this.store.listCommands();
            const issues = commands.filter((command) => command.state === 'conflict' || command.state === 'rejected');

            // Idle background checks must not replace focused queue controls.
            if (issues.length === 0 && this.state.issues.length === 0) return;

            this.state = { ...this.state, issues };

            if (this.state.screen === 'queue') {
                this.render();
            }
        } catch {
            // Issue discovery is best-effort; sync still surfaces its result.
        }
    }

    public async resolveIssueUseServer(opId: string): Promise<void> {
        const scope = this.state.scope;
        const issue = this.state.issues.find((command) => command.opId === opId);

        if (!scope || !issue) {
            return;
        }

        try {
            await this.store.resolveCommand(opId, 'use_server');
            await this.refreshIssues();
            await this.refreshBootstrap(scope);

            if (this.state.screen === 'detail' && this.state.detail) {
                await this.loadDetail(scope, this.state.detail.id, false);
            }

            this.state = {
                ...this.state,
                conflict: null,
                pendingStatus: null,
                notice: 'Server state accepted. Dependent queued changes were closed for review.',
            };
            this.render();
        } catch {
            this.showNotice('The conflict could not be resolved. Try again.');
        }
    }

    public async resolveIssueReplace(opId: string): Promise<void> {
        const scope = this.state.scope;
        const issue = this.state.issues.find((command) => command.opId === opId);

        if (!scope || !issue) {
            return;
        }

        try {
            await this.store.resolveCommand(opId, 'replace');
            await this.refreshIssues();

            if (issue.type === 'intake') {
                await this.store.deleteSummary(issue.repairId);
                this.state = {
                    ...this.state,
                    screen: 'intake',
                    notice: null,
                    intakeSubmitting: false,
                    intakePrefill: this.intakePrefill(issue),
                };
                this.render();
                this.applyIntakePrefill();

                return;
            }

            await this.openDetail(
                issue.repairId,
                'Previous attempt closed. Choose a currently allowed status to create a new operation.',
            );
        } catch {
            this.showNotice('The queued change could not be reopened. Try again.');
        }
    }

    public async resolveDetailConflictUseServer(): Promise<void> {
        const detail = this.state.detail;
        const issue = this.state.issues.find((command) => command.repairId === detail?.id && command.state === 'conflict');

        if (issue) {
            await this.resolveIssueUseServer(issue.opId);

            return;
        }

        await this.reloadDetail();
    }

    private intakePrefill(command: StoredCommand): IntakeDraftPayload | null {
        if (command.payload.type !== 'intake') {
            return null;
        }

        const customer = command.payload.data.customer;
        const device = command.payload.data.device;
        const existingCustomer = 'id' in customer;
        const existingDevice = 'id' in device;

        return {
            customerMode: existingCustomer ? 'existing' : 'new',
            customerName: existingCustomer ? '' : customer.name,
            customerPhone: existingCustomer ? '' : (customer.phone ?? ''),
            customerId: existingCustomer ? customer.id : '',
            deviceMode: existingDevice ? 'existing' : 'new',
            deviceType: existingDevice ? '' : device.type,
            deviceBrand: existingDevice ? '' : device.brand,
            deviceModel: existingDevice ? '' : device.model,
            deviceModelCode: existingDevice ? '' : (device.model_code ?? ''),
            deviceLockState: existingDevice ? 'unknown' : device.lock_state,
            deviceId: existingDevice ? device.id : '',
            deviceCatalogId: existingDevice ? '' : (device.catalog_device_id ?? ''),
            complaint: command.payload.data.complaint,
            conditionNote: command.payload.data.condition_note ?? '',
            smsOptIn: command.payload.data.sms_opt_in,
        };
    }

    private applyIntakePrefill(): void {
        const prefill = this.state.intakePrefill;
        const form = this.root.querySelector<HTMLFormElement>('[data-intake-form]');

        if (!prefill || !form) {
            return;
        }

        const setValue = (name: string, value: string): void => {
            const field = form.querySelector<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>(`[name="${name}"]`);

            if (field) {
                field.value = value;
            }
        };

        setValue('customer_name', prefill.customerName);
        setValue('customer_phone', prefill.customerPhone);
        setValue('customer_id', prefill.customerId);
        setValue('device_type', prefill.deviceType);
        setValue('device_brand', prefill.deviceBrand);
        setValue('device_model', prefill.deviceModel);
        setValue('device_model_code', prefill.deviceModelCode ?? '');
        setValue('device_lock_state', prefill.deviceLockState);
        setValue('device_id', prefill.deviceId);
        setValue('catalog_device_id', prefill.deviceCatalogId ?? '');
        setValue('complaint', prefill.complaint);
        setValue('condition_note', prefill.conditionNote);
        this.state = { ...this.state, intakeCatalogId: prefill.deviceCatalogId || null, intakeCatalogEntry: this.state.intakeCatalogEntry?.id === prefill.deviceCatalogId ? this.state.intakeCatalogEntry : null };

        const sms = form.querySelector<HTMLInputElement>('[name="sms_opt_in"]');

        if (sms) {
            sms.checked = prefill.smsOptIn;
        }

        const customerMode = form.querySelector<HTMLInputElement>(`[data-customer-mode][value="${prefill.customerMode}"]`);
        const deviceMode = form.querySelector<HTMLInputElement>(`[data-device-mode][value="${prefill.deviceMode}"]`);

        if (customerMode) {
            customerMode.checked = true;
        }

        if (deviceMode) {
            deviceMode.checked = true;
        }

        this.toggleIntakeModes();
        showIntakeStep(form, prefill.wizardStep ?? 0, false);
    }

    private async loadCatalog(force = false, options: CatalogQuery = {}): Promise<void> {
        if (!this.state.scope || !this.state.user || (this.state.catalogStatus === 'loading' && !force)) {
            return;
        }

        const ttlMs = 24 * 60 * 60 * 1000;
        const userId = this.state.user.id;
        const requestVersion = ++this.catalogRequestVersion;
        this.state = { ...this.state, catalogStatus: 'loading', catalogError: null };
        this.renderCatalogResults();
        // Catalog facts are global. A response may fill the cache after leaving
        // intake, but must not restore state after sign-out or an identity change.
        // An explicit search can supersede a slow initial/default request.
        // Only the latest requested page may replace results or the saved page.
        const isCurrent = (): boolean => this.state.user?.id === userId
            && this.catalogRequestVersion === requestVersion;
        let cached: { entries: CounterCatalogEntry[]; fetchedAt: string } | null = null;

        if (this.state.storageStatus === 'ready') {
            try {
                cached = await this.store.getCatalog();
            } catch {
                cached = null;
            }
        }

        if (!isCurrent()) return;

        if (!force && cached && Date.now() - Date.parse(cached.fetchedAt) < ttlMs) {
            this.state = { ...this.state, catalog: cached.entries, catalogStatus: 'ready', catalogError: null, catalogTotal: null, catalogHasMore: false };
            this.renderCatalogResults();

            return;
        }

        if (this.state.offline) {
            this.state = {
                ...this.state,
                catalog: cached?.entries ?? this.state.catalog,
                catalogStatus: cached ? 'ready' : 'error',
                catalogError: cached ? null : 'The device list is unavailable offline. Type the device manually.',
                catalogTotal: null,
                catalogHasMore: false,
            };
            this.renderCatalogResults();

            return;
        }

        this.state = { ...this.state, catalogStatus: 'loading', catalogError: null };
        this.renderCatalogResults();

        try {
            const response = await this.api.catalog(options);
            if (!isCurrent()) return;
            const entries = response.data;

            this.state = {
                ...this.state, catalog: entries, catalogStatus: 'ready', catalogError: null,
                catalogRemoteQuery: options.q ?? '', catalogRemoteType: options.type ?? null,
                catalogOffset: response.meta.offset ?? 0, catalogTotal: response.meta.total ?? null,
                catalogHasMore: response.meta.has_more ?? false,
            };

            if (this.state.storageStatus === 'ready') {
                void this.store.putCatalog(entries).catch(() => undefined);
            }
        } catch {
            if (!isCurrent()) return;
            this.state = {
                ...this.state,
                catalog: cached?.entries ?? this.state.catalog,
                catalogStatus: cached ? 'ready' : 'error',
                catalogError: cached ? 'Could not refresh. Showing the saved device list.' : 'The device list is unavailable. Type the device manually.',
                catalogTotal: null,
                catalogHasMore: false,
            };
        }

        this.renderCatalogResults();
    }

    private renderCatalogResults(): void {
        const hint = this.root.querySelector<HTMLElement>('[data-catalog-network]');
        if (hint && hint.textContent !== catalogConnectivityHint()) hint.textContent = catalogConnectivityHint();
        const refresh = this.root.querySelector<HTMLButtonElement>('[data-catalog-refresh]');

        if (refresh) {
            refresh.disabled = this.state.offline || this.state.catalogStatus === 'loading';
            refresh.textContent = this.state.catalogStatus === 'loading' ? 'Searching…' : 'Search all';
        }

        this.root.querySelectorAll<HTMLButtonElement>('[data-catalog-brand]').forEach((button) => {
            const brand = button.dataset.catalogBrand ?? '';
            const pressed = brand === 'Laptops'
                ? this.state.catalogRemoteType === 'laptop' && this.state.intakeCatalogQuery.trim() === ''
                : this.state.catalogRemoteType === null && this.state.intakeCatalogQuery.trim().toLowerCase() === brand.toLowerCase();
            button.setAttribute('aria-pressed', String(pressed));
            button.disabled = this.state.offline || this.state.catalogStatus === 'loading';
        });
        const page = this.root.querySelector<HTMLElement>('[data-catalog-page]');
        if (page) page.innerHTML = catalogPageHtml(this.state);

        const results = this.root.querySelector<HTMLElement>('[data-catalog-results]');

        if (results) {
            results.innerHTML = catalogResultsHtml(
                this.state.catalog,
                this.state.intakeCatalogQuery,
                this.state.catalogStatus,
                this.state.catalogError,
            );
        }

        const selected = this.root.querySelector<HTMLElement>('[data-catalog-selected]');

        if (selected) {
            selected.innerHTML = selectedCatalogHtml(
                this.state.intakeCatalogEntry ?? this.state.catalog.find((entry) => entry.id === this.state.intakeCatalogId) ?? null,
            );
        }
        const options = this.root.querySelector<HTMLElement>('[data-model-code-options]');
        if (options) options.innerHTML = modelCodeOptions(this.state.intakeCatalogEntry ?? this.state.catalog.find(entry => entry.id === this.state.intakeCatalogId) ?? null);
    }

    private selectCatalogEntry(id: string): void {
        const entry = this.state.catalog.find((candidate) => candidate.id === id);
        const form = this.root.querySelector<HTMLFormElement>('[data-intake-form]');

        if (!entry || !form) {
            return;
        }

        const setValue = (name: string, value: string): void => {
            const field = form.querySelector<HTMLInputElement>(`[name="${name}"]`);

            if (field) {
                field.value = value;
            }
        };

        setValue('device_type', entry.device_type);
        setValue('device_brand', entry.make);
        setValue('device_model', entry.model);
        const codes = catalogModelCodes(entry);
        const query = this.state.intakeCatalogQuery.trim().toLowerCase();
        const exactCode = codes.find(code => code.toLowerCase() === query || `${entry.make} ${code}`.toLowerCase() === query);
        setValue('device_model_code', exactCode ?? (codes.length === 1 ? codes[0] : ''));
        setValue('catalog_device_id', entry.id);

        this.state = {
            ...this.state,
            intakeCatalogId: entry.id,
            intakeCatalogEntry: entry,
            intakeCatalogQuery: [entry.make, entry.model, entry.variant].filter(Boolean).join(' '),
        };

        const search = this.root.querySelector<HTMLInputElement>('[data-catalog-search]');

        if (search) {
            search.value = this.state.intakeCatalogQuery;
        }

        this.renderCatalogResults();
        const newDevice = form.querySelector<HTMLInputElement>('[data-device-mode][value="new"]');
        if (newDevice) newDevice.checked = true;
        this.toggleIntakeModes();
        this.scheduleDraftSave(form);
        closeCatalog(form);
    }

    private clearCatalogSelection(): void {
        const form = this.root.querySelector<HTMLFormElement>('[data-intake-form]');
        const hidden = form?.querySelector<HTMLInputElement>('[name="catalog_device_id"]');

        if (hidden) {
            hidden.value = '';
        }

        this.state = { ...this.state, intakeCatalogId: null, intakeCatalogEntry: null };
        this.renderCatalogResults();
        if (form) this.scheduleDraftSave(form);
    }

    public async prepareForUpdate(): Promise<void> {
        if (this.hasTransientUnlock()) throw new Error('Save or clear the unlock details before updating the app.');
        this.cancelDraftSave();

        const form = this.root.querySelector<HTMLFormElement>('[data-intake-form]');

        if (form) {
            if (this.state.storageStatus !== 'ready') {
                throw new CounterStorageError('UNAVAILABLE', 'Device storage is not ready for the update.');
            }

            await this.store.putDraft('intake', readIntakeDraft(form));
            this.setDraftStatus('saved');
        }

        this.state = { ...this.state, syncPaused: true };

        const deadline = Date.now() + 10_000;

        while (this.syncInFlight && Date.now() < deadline) {
            await new Promise((resolve) => setTimeout(resolve, 50));
        }

        if (this.syncInFlight) {
            throw new Error('Wait for the current sync to finish and retry the update.');
        }
    }

    public resumeAfterUpdateFailure(): void {
        this.state = { ...this.state, syncPaused: false };
        void this.syncNow(false, true);
    }

    public isBusyForUpdate(): { busy: boolean; busyReason: string | null } {
        if (this.hasTransientUnlock()) return { busy: true, busyReason: 'unlock details are being entered' };
        // An anonymous tab has no scoped storage, draft, or queued work yet.
        if (! this.state.scope) {
            return { busy: false, busyReason: null };
        }

        if (this.state.syncPaused) {
            return { busy: true, busyReason: 'an update is already in progress' };
        }

        if (this.syncInFlight) {
            return { busy: true, busyReason: 'a sync is in progress' };
        }

        if (this.draftTimer !== null || this.state.draftStatus === 'saving') {
            return { busy: true, busyReason: 'a draft is still saving' };
        }

        if (this.state.storageStatus !== 'ready') {
            return { busy: true, busyReason: 'device storage is not ready' };
        }

        return { busy: false, busyReason: null };
    }

    public async syncNow(manual = true, retryWhileOffline = false): Promise<void> {
        const scope = this.state.scope;
        const csrfToken = this.state.csrfToken;
        const userId = this.state.user?.id;

        if (this.state.syncPaused) {
            if (manual) {
                this.showNotice('Sync is paused while the update is prepared.');
            }

            return;
        }

        if (!scope || !csrfToken || !userId || this.state.storageStatus !== 'ready' || this.state.lease !== 'valid' || this.syncInFlight) {
            if (manual) {
                this.showNotice('Sync needs an authorized scope with ready device storage.');
            }

            return;
        }

        if (this.state.offline && !manual && !retryWhileOffline) {
            return;
        }

        const syncScopeVersion = this.scopeVersion;
        const currentScope = (): boolean => this.scopeVersion === syncScopeVersion && this.state.scope === scope;
        this.syncInFlight = true;

        try {
            const runner = this.syncFactory({
                store: this.store,
                api: this.api,
                shopSlug: scope.shop.slug,
                branchId: scope.branch.id,
                scopeKey: scopeKeyFor({
                    userId,
                    shopId: scope.shop.id,
                    shopSlug: scope.shop.slug,
                    branchId: scope.branch.id,
                    branchName: scope.branch.name,
                }),
                csrfToken,
                ownerId: newId(),
            });
            const result = await runner.run();

            if (!currentScope()) return;

            if (result.status === 'auth_expired') {
                this.pauseForReauth();

                return;
            }

            const wasOffline = this.state.offline;
            const onlineRecovered = result.status === 'completed' && (result.accepted > 0 || result.pages > 0);
            if (result.accepted > 0 || (wasOffline && onlineRecovered)) {
                this.state = { ...this.state, offline: false, lease: 'valid' };
                await this.refreshBootstrap(scope);
                if (!currentScope()) return;

                if (this.state.screen === 'detail' && this.state.detail) {
                    await this.loadDetail(scope, this.state.detail.id, false);
                }
            }

            await this.refreshIssues();
            if (!currentScope()) return;

            let detailConflictFound = false;
            if (this.state.screen === 'detail' && this.state.detail && !this.state.conflict) {
                const detailConflict = this.state.issues.find(
                    (issue) => issue.repairId === this.state.detail?.id && issue.state === 'conflict',
                );
                const details = detailConflict?.error?.details ?? {};
                if (detailConflict && typeof details.current_version === 'number' && typeof details.current_status === 'string') {
                    detailConflictFound = true;
                    this.state = {
                        ...this.state,
                        conflict: {
                            current_version: details.current_version,
                            current_status: details.current_status,
                            attempted_version: detailConflict.payload.type === 'set_status'
                                ? detailConflict.payload.expected_version
                                : this.state.detail.version,
                        },
                        pendingStatus: detailConflict.payload.type === 'set_status'
                            ? detailConflict.payload.data.status
                            : this.state.pendingStatus,
                    };
                }
            }

            if (manual || result.accepted > 0 || result.conflicts > 0 || result.rejected > 0 || result.reset || result.status === 'retrying' || result.status === 'lease_lost') {
                const message = this.syncMessage(result);
                if (!manual && ['intake', 'visit', 'technician'].includes(this.state.screen)) {
                    this.showNotice(message);
                } else {
                    this.state = { ...this.state, notice: message };
                    this.render();
                }
            } else if ((wasOffline && !this.state.offline) || detailConflictFound) {
                this.render();
                if (!this.state.offline) this.refreshFinance();
            }
        } catch {
            if (manual && currentScope()) {
                this.showNotice('Queued work could not be synced. It remains on this device.');
            }
        } finally {
            this.syncInFlight = false;
            if (!currentScope()) void this.syncNow(false);
        }
    }

    private pauseForReauth(): void {
        this.state = {
            ...this.state,
            authPaused: true,
            offline: true,
            notice: 'Your session expired. Queued work is locked on this device. Sign in as the same staff user to resume it.',
        };
        this.render();
    }

    public async discardPendingWork(): Promise<void> {
        if (!this.state.scope || this.state.storageStatus !== 'ready') {
            return;
        }

        if (typeof window !== 'undefined' && !window.confirm('Discard all pending local work for this branch? This cannot be undone.')) {
            return;
        }

        try {
            await this.store.discardPendingWork();
            await this.refreshIssues();
            await this.refreshBootstrap(this.state.scope);
            this.state = {
                ...this.state,
                notice: 'Pending local work was discarded for this branch.',
            };
            this.render();
        } catch {
            this.showNotice('Pending local work could not be discarded. Try again.');
        }
    }

    private syncMessage(result: SyncResult): string {
        if (result.reset) {
            return 'The local working set was refreshed. Drafts and queued work were retained.';
        }

        if (result.accepted > 0) {
            return `Synced ${result.accepted} queued ${result.accepted === 1 ? 'operation' : 'operations'}.`;
        }

        if (result.status === 'locked') {
            return 'Another counter tab is syncing queued work.';
        }

        if (result.status === 'lease_lost') {
            return 'The sync lease changed. Try again from this tab.';
        }

        if (result.status === 'retrying') {
            return 'The connection failed. Queued work is preserved and will retry later.';
        }

        if (result.conflicts > 0) {
            return `${result.conflicts} queued ${result.conflicts === 1 ? 'change needs' : 'changes need'} review.`;
        }

        if (result.rejected > 0) {
            return `${result.rejected} queued ${result.rejected === 1 ? 'change was' : 'changes were'} rejected.`;
        }

        return 'Nothing to sync.';
    }

    private attachSyncTriggers(): void {
        if (this.syncListenersAttached || typeof window === 'undefined') {
            return;
        }

        this.syncListenersAttached = true;
        window.addEventListener('online', this.boundOnlineSync);
        window.addEventListener('online', this.boundCatalogConnectivity);
        window.addEventListener('offline', this.boundCatalogConnectivity);
        window.addEventListener('focus', this.boundFocusSync);
        if (this.api.finance) {
            document.addEventListener('visibilitychange', this.refreshFinance);
            this.financeTimer = window.setInterval(this.refreshFinance, 15_000);
        }
    }

    private detachSyncTriggers(): void {
        if (!this.syncListenersAttached || typeof window === 'undefined') {
            return;
        }

        window.removeEventListener('online', this.boundOnlineSync);
        window.removeEventListener('online', this.boundCatalogConnectivity);
        window.removeEventListener('offline', this.boundCatalogConnectivity);
        window.removeEventListener('focus', this.boundFocusSync);
        document.removeEventListener('visibilitychange', this.refreshFinance);
        window.clearInterval(this.financeTimer);
        this.syncListenersAttached = false;
    }

    public async signOut(): Promise<void> {
        if (this.hasTransientUnlock() && typeof window !== 'undefined' && typeof window.confirm === 'function'
            && !window.confirm('Entered unlock details will be cleared on sign-out. Continue?')) {
            return;
        }
        const button = this.root.querySelector<HTMLButtonElement>('[data-counter-signout]');
        if (button?.disabled) return;
        if (button) button.disabled = true;
        const draft = this.root.querySelector<HTMLFormElement>('[data-intake-form]');
        this.cancelDraftSave();
        if (draft) await this.saveDraft(draft);

        const userId = this.state.user?.id;
        const csrfToken = this.state.csrfToken;
        try {
            if (csrfToken) {
                try {
                    await this.api.logout(csrfToken);
                } catch (error) {
                    if (!(error instanceof CounterApiError) || error.status !== 419) throw error;
                    const session = await this.api.session();
                    await this.api.logout(session.csrf_token);
                }
            }
        } catch (error) {
            if (!(error instanceof CounterApiError) || error.status !== 401) {
                if (button) button.disabled = false;
                const feedback = this.root.querySelector<HTMLElement>('[data-signout-feedback]');
                if (feedback) {
                    feedback.hidden = false;
                    feedback.textContent = 'Sign-out could not be confirmed. Reconnect and try Sign out again.';
                }
                return;
            }
        }

        this.detachSyncTriggers();
        this.scopeVersion++;
        this.catalogRequestVersion++;
        try {
            await this.store.clearLastSession();
            if (userId !== undefined) await this.store.clearLastScope(userId);
        } catch {
            // The server session has already been closed.
        }

        try {
            await this.store.closeScope();
        } catch {
            // Still remove the active workspace from memory.
        }

        if (userId !== undefined) this.storage.clear(userId);
        this.state = { ...createInitialState(), status: 'unauthenticated', canShare: this.canShare };
        this.render();
    }

    private async setScope(scope: ActiveScope): Promise<void> {
        this.cancelDraftSave();

        this.state = {
            ...this.state,
            status: 'loading',
            scope,
            bootstrap: null,
            error: null,
            queueSearch: '',
            queueStatus: 'all',
            queueView: 'active',
            notice: null,
            screen: scope.shop.role === 'technician' || this.state.screen === 'technician' ? 'technician' : 'queue',
            intakeSubmitting: false,
            detail: null,
            detailLoading: false,
            detailSubmitting: false,
            detailError: null,
            conflict: null,
            pendingStatus: null,
            shareUrl: null,
            shareLoading: false,
            shareFeedback: null,
            storageStatus: 'initializing',
            storageMessage: null,
            draftStatus: 'idle',
            offline: false,
            lease: 'missing',
            lastSyncedAt: null,
            issues: [],
            intakePrefill: null,
            authPaused: false,
            syncPaused: false,
        };
        this.detailVersion++;

        if (this.state.user) {
            this.storage.save(this.state.user.id, {
                shopSlug: scope.shop.slug,
                branchId: scope.branch.id,
            });
            void this.store.saveLastScope(this.state.user.id, {
                shopSlug: scope.shop.slug,
                branchId: scope.branch.id,
            }).catch(() => {});
        }

        this.render();
        await this.openStorageScope(scope);
    }

    private async openStorageScope(scope: ActiveScope): Promise<void> {
        const userId = this.state.user?.id;

        if (!userId) {
            return;
        }

        const storageScope: CounterStorageScope = {
            userId,
            shopId: scope.shop.id,
            shopSlug: scope.shop.slug,
            branchId: scope.branch.id,
            branchName: scope.branch.name,
        };

        try {
            const switched = await this.store.prepareIdentity(userId);
            await this.store.openScope(storageScope);
            this.state = {
                ...this.state,
                storageStatus: 'ready',
                storageMessage: null,
                notice: switched
                    ? 'Synchronized local data was cleared for the new sign-in. Pending work remains locked to its original user until they sign in again.'
                    : this.state.notice,
                authPaused: false,
            };
        } catch (error) {
            this.state = {
                ...this.state,
                storageStatus: 'error',
                storageMessage: this.storageErrorMessage(error),
            };
        }

        this.render();
    }

    private storageErrorMessage(error: unknown): string {
        if (! (error instanceof CounterStorageError)) {
            return 'Device storage is unavailable. Existing unsynced work on this device may be lost; do not clear browser data if you need to recover it. The online counter remains usable.';
        }

        if (error.code === 'SCHEMA_OUTDATED') {
            return error.message;
        }

        if (error.code === 'BLOCKED') {
            return 'Close other counter tabs and retry. Existing local work is still on this device.';
        }

        if (error.code === 'QUOTA_EXCEEDED') {
            return 'Device storage is full. Existing local work is preserved; free space and retry.';
        }

        if (error.code === 'UNAVAILABLE' || error.code === 'FAILED') {
            return `${error.message} Existing unsynced work on this device may be lost; do not clear browser data if you need to recover it. The online counter remains usable.`;
        }

        return error.message;
    }

    public async retryStorage(): Promise<void> {
        const scope = this.state.scope;

        if (!scope || !this.state.user) {
            return;
        }

        this.state = {
            ...this.state,
            storageStatus: 'initializing',
            storageMessage: null,
            notice: 'Retrying device storage…',
        };
        this.render();

        await this.openStorageScope(scope);

        if (this.state.storageStatus === 'ready') {
            await this.refreshIssues();
        }
    }

    private async loadBootstrap(scope: ActiveScope): Promise<void> {
        const version = ++this.scopeVersion;

        this.state = {
            ...this.state,
            status: 'loading',
            bootstrap: null,
            error: null,
            offline: false,
            lease: 'missing',
            lastSyncedAt: null,
        };
        this.render();

        try {
            const bootstrap = await this.api.bootstrap(scope.shop.slug, scope.branch.id);

            if (version !== this.scopeVersion) {
                return;
            }

            let storageStatus = this.state.storageStatus;
            let storageMessage = this.state.storageMessage;

            if (storageStatus === 'ready') {
                try {
                    await this.store.saveBootstrap(bootstrap);
                } catch (error) {
                    storageStatus = 'error';
                    storageMessage = error instanceof CounterStorageError
                        ? error.message
                        : 'The working set could not be saved on this device.';
                }
            }

            const mergedBootstrap = await this.mergePendingSummaries(bootstrap);

            this.state = {
                ...this.state,
                status: 'ready',
                bootstrap: mergedBootstrap,
                error: null,
                offline: false,
                lease: 'valid',
                lastSyncedAt: bootstrap.server_time,
                storageStatus,
                storageMessage,
            };
            this.render();
            if (this.state.screen === 'technician') {
                this.root.querySelector<HTMLElement>('[data-visit-search]')?.focus();
            }
            this.attachSyncTriggers();
            void this.refreshIssues();
            void this.syncNow(false);
        } catch (error) {
            if (version !== this.scopeVersion) {
                return;
            }

            if (error instanceof CounterApiError && (error.status === 401 || error.status === 419)) {
                this.handleError(error);

                return;
            }

            if (error instanceof CounterApiError && (error.status === 403 || error.status === 404)) {
                this.handleError(error);

                return;
            }

            const snapshot = this.state.storageStatus === 'ready'
                ? await this.store.getCursor().catch(() => null)
                : null;

            if (version !== this.scopeVersion) {
                return;
            }

            const lease = leaseState(snapshot);

            if (snapshot && lease === 'valid') {
                const mergedBootstrap = await this.mergePendingSummaries(snapshot.bootstrap);

                if (version !== this.scopeVersion) {
                    return;
                }

                this.state = {
                    ...this.state,
                    status: 'ready',
                    bootstrap: mergedBootstrap,
                    error: null,
                    offline: true,
                    lease: 'valid',
                    lastSyncedAt: snapshot.capturedAt,
                };
                this.render();
                this.attachSyncTriggers();
                void this.refreshIssues();

                return;
            }

            if (lease === 'expired' || lease === 'clock_rollback') {
                this.state = {
                    ...this.state,
                    status: 'error',
                    offline: false,
                    lease,
                    error: lease === 'expired'
                        ? 'Offline access expired. Reconnect to verify this branch before continuing.'
                        : 'The device clock changed. Reconnect to verify offline access.',
                };
                this.render();

                return;
            }

            this.handleError(error);
        }
    }

    private handleError(error: unknown): void {
        if (error instanceof CounterApiError && (error.status === 401 || error.status === 419)) {
            this.state = { ...createInitialState(), status: 'unauthenticated', canShare: this.canShare };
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
        const existing = this.root.querySelector<HTMLFormElement>('[data-intake-form]');
        const scopeStamp = `${this.state.user?.id}|${this.state.scope?.shop.id}|${this.state.scope?.branch.id}`;
        const preserve = this.state.screen === 'intake' && existing?.dataset.scopeStamp === scopeStamp;
        const unlockState = preserve && existing ? snapshotUnlockEditor(existing) : undefined;
        if (preserve && existing) this.state = { ...this.state, intakePrefill: readIntakeDraft(existing) };
        const priorFinance = this.root.querySelector<HTMLElement>('[data-finance-key]');
        const priorDetail = this.root.querySelector<HTMLElement>('[data-detail-id]');
        const detailView = priorDetail?.dataset.detailId === this.state.detail?.id ? priorDetail?.dataset.jobView : undefined;
        const quoteSummary = priorDetail?.querySelector('[data-job-quote-summary]')?.textContent;
        const quoteState = priorDetail?.querySelector<HTMLElement>('.job-quote-summary')?.dataset.feedbackState;
        const detailScroll = detailView ? this.root.querySelector('.workspace-main')?.scrollTop : undefined;
        const activeElement = document.activeElement;
        const focusedQueueSelector = this.state.screen === 'queue' && activeElement instanceof HTMLElement && this.root.contains(activeElement)
            ? activeElement.matches('[data-counter-search]') ? '[data-counter-search]'
                : activeElement.matches('[data-counter-filter]') ? '[data-counter-filter]' : null
            : null;
        const searchSelection = focusedQueueSelector === '[data-counter-search]' && activeElement instanceof HTMLInputElement
            ? { start: activeElement.selectionStart, end: activeElement.selectionEnd }
            : null;
        document.body.dataset.counterScreen = this.state.screen;
        this.root.innerHTML = renderApp(this.state);
        if (!this.menuListenersAttached && typeof document !== 'undefined') {
            this.menuListenersAttached = true;
            document.addEventListener('pointerdown', this.boundMenuOutsideClose);
            document.addEventListener('focusin', this.boundMenuOutsideClose);
        }
        const newFinance = this.root.querySelector<HTMLElement>('[data-repair-finance], [data-branch-finance]');
        const financeId = newFinance?.hasAttribute('data-repair-finance') ? this.state.detail?.id : '';
        const financeKey = `${this.state.user?.id}/${this.state.scope?.shop.slug}/${this.state.scope?.branch.id}/${financeId}/${this.state.offline || this.state.authPaused}`;
        if (newFinance && priorFinance?.dataset.financeKey === financeKey) newFinance.replaceWith(priorFinance);
        this.root.dataset.state = this.state.status;

        this.root.querySelector<HTMLButtonElement>('[data-counter-signout]')
            ?.addEventListener('click', () => void this.signOut());

        this.root.querySelector<HTMLDetailsElement>('[data-workspace-menu]')
            ?.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') return;
                const menu = event.currentTarget as HTMLDetailsElement;
                menu.open = false;
                menu.querySelector<HTMLElement>('summary')?.focus();
            });
        this.root.querySelector<HTMLDetailsElement>('[data-workspace-menu]')
            ?.addEventListener('toggle', (event) => {
                const menu = event.currentTarget as HTMLDetailsElement;
                if (!menu.open || !menu.isConnected) return;
                const form = this.root.querySelector<HTMLFormElement>('[data-intake-form]');
                if (form) { this.cancelDraftSave(); void this.saveDraft(form); }
            });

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
                this.state = { ...this.state, queueSearch: '', queueStatus: 'all', queueView: 'active' };
                const search = this.root.querySelector<HTMLInputElement>('[data-counter-search]');
                const filter = this.root.querySelector<HTMLSelectElement>('[data-counter-filter]');
                if (search) search.value = '';
                if (filter) filter.value = 'all';
                this.applyQueueFilter();
                search?.focus();
            });

        this.root.querySelectorAll<HTMLElement>('[data-counter-new-intake]')
            .forEach((button) => button.addEventListener('click', () => this.openIntake()));

        this.root.querySelector<HTMLButtonElement>('[data-intake-back]')
            ?.addEventListener('click', () => this.backToQueue());

        this.bindIntakeForm(unlockState);
        this.applyIntakePrefill();
        bindRepairHandoff(this.root);
        this.root.querySelectorAll<HTMLElement>('[data-counter-technician]').forEach(button => button.addEventListener('click', () => this.openTechnicianDesk()));
        const detailScope = this.state.scope;
        const detailId = this.state.detail?.id;
        if (detailScope && detailId && this.state.csrfToken) bindRepairUnlock(this.root, {
            request: (operation, data) => {
                if (this.state.offline || this.state.authPaused) {
                    return Promise.reject(new Error('Reconnect and sign in to view or update unlock details.'));
                }
                if (!this.api.unlock) return Promise.reject(new Error('Reconnect to manage unlock details.'));
                return this.api.unlock(detailScope.shop.slug, detailScope.branch.id, detailId, this.state.csrfToken!, operation, data);
            },
            isCurrent: () => this.state.scope === detailScope && this.state.screen === 'detail' && this.state.detail?.id === detailId,
            changed: () => this.reloadDetail(),
        });
        this.root.querySelectorAll<HTMLButtonElement>('[data-queue-view]').forEach((tab) => tab.addEventListener('click', () => {
            this.state = { ...this.state, queueView: tab.dataset.queueView as QueueView };
            this.applyQueueFilter();
        }));

        this.root.querySelectorAll<HTMLElement>('[data-counter-check-repair]').forEach((button) => button.addEventListener('click', () => this.openRepairVisit()));
        const visitScope = this.state.scope;
        const visitRoot = this.root.querySelector<HTMLElement>('[data-visit-lookup]');
        if (visitScope && visitRoot) bindRepairVisit(visitRoot, {
            lookup: async (term) => this.api.lookupRepairs
                ? { customers: [], repairs: await this.api.lookupRepairs(visitScope.shop.slug, visitScope.branch.id, term) }
                : this.api.lookup(visitScope.shop.slug, visitScope.branch.id, term),
            open: (id) => { void this.openDetail(id); },
            isCurrent: () => this.state.scope === visitScope && ['visit', 'technician'].includes(this.state.screen) && visitRoot.isConnected,
            offline: () => this.state.offline || this.state.authPaused,
            statusLabel: key => this.statusLabel(key),
        });

        this.root.querySelectorAll<HTMLAnchorElement>('[data-counter-job]')
            .forEach((link) => link.addEventListener('click', (event) => {
                event.preventDefault();

                if (link.dataset.pending === '1') {
                    this.showNotice('This repair is saved on this device. Its detail and tracking link appear after it syncs.');
                    this.root.querySelector<HTMLElement>('[data-counter-notice]')?.scrollIntoView?.({ block: 'nearest' });

                    return;
                }

                void this.openDetail(link.dataset.counterJob ?? '');
            }));

        this.root.querySelector<HTMLButtonElement>('[data-detail-back]')
            ?.addEventListener('click', () => (this.state.scope?.shop.role === 'technician' && this.returnScreen !== 'queue')
                ? this.openTechnicianDesk()
                : this.backToQueue());

        this.root.querySelector<HTMLButtonElement>('[data-detail-retry]')
            ?.addEventListener('click', () => void this.retryDetail());

        this.root.querySelector<HTMLButtonElement>('[data-detail-reload]')
            ?.addEventListener('click', () => void this.reloadDetail());

        this.root.querySelector<HTMLButtonElement>('[data-detail-use-server]')
            ?.addEventListener('click', () => void this.resolveDetailConflictUseServer());

        this.root.querySelectorAll<HTMLButtonElement>('[data-counter-transition]')
            .forEach((button) => button.addEventListener('click', () => {
                void this.submitStatus(button.dataset.counterTransition ?? '');
            }));

        this.root.querySelectorAll<HTMLButtonElement>('[data-issue-use]')
            .forEach((button) => button.addEventListener('click', () => {
                void this.resolveIssueUseServer(button.dataset.issueUse ?? '');
            }));

        this.root.querySelectorAll<HTMLButtonElement>('[data-issue-replace]')
            .forEach((button) => button.addEventListener('click', () => {
                void this.resolveIssueReplace(button.dataset.issueReplace ?? '');
            }));

        this.root.querySelector<HTMLButtonElement>('[data-discard-work]')
            ?.addEventListener('click', () => void this.discardPendingWork());

        this.root.querySelector<HTMLButtonElement>('[data-storage-retry]')
            ?.addEventListener('click', () => void this.retryStorage());

        this.root.querySelector<HTMLButtonElement>('[data-counter-sync]')
            ?.addEventListener('click', () => void this.syncNow(true));

        this.bindTrackingPanel();
        this.bindFinancePanel();
        this.bindJobSections(detailView);
        if (detailView && newFinance && priorFinance?.isConnected && quoteSummary) this.setJobQuoteSummary(quoteSummary, quoteState);
        const workspace = this.root.querySelector('.workspace-main');
        if (workspace && detailScroll !== undefined) workspace.scrollTop = detailScroll;

        if (this.state.notice) {
            this.showNotice(this.state.notice);
        }

        this.applyQueueFilter();
        if (focusedQueueSelector) {
            const restored = this.root.querySelector<HTMLElement>(focusedQueueSelector);
            restored?.focus({ preventScroll: true });
            if (searchSelection && restored instanceof HTMLInputElement && searchSelection.start !== null && searchSelection.end !== null) {
                restored.setSelectionRange(searchSelection.start, searchSelection.end);
            }
        }
    }

    private bindJobSections(previous?: string): void {
        const detail = this.root.querySelector<HTMLElement>('[data-detail-id]');
        if (!detail) return;
        const selectors = detail.querySelectorAll<HTMLButtonElement>('[data-job-section]');
        const display = (view: string): void => {
            detail.dataset.jobView = view;
            const section = view === 'quote' || view === 'payment' ? 'finance' : view;
            detail.querySelectorAll<HTMLElement>('[data-job-content]').forEach(content => {
                content.hidden = content.dataset.jobContent !== section;
            });
            selectors.forEach(button => {
                if (button.hasAttribute('aria-pressed')) button.setAttribute('aria-pressed', String(button.dataset.jobSection === view));
            });
        };
        if (previous && [...selectors].some(button => button.dataset.jobSection === previous)) display(previous);
        selectors.forEach(button => button.addEventListener('click', () => {
            const view = button.dataset.jobSection;
            if (!view || view === detail.dataset.jobView) return;
            display(view);
            this.root.querySelector('.workspace-main')?.scrollTo({ top: 0 });
            [...selectors].find(control => control.dataset.jobSection === view && control.hasAttribute('aria-pressed'))?.focus({ preventScroll: true });
            if (view === 'quote' || view === 'payment') this.refreshFinance();
        }));
    }

    private setJobQuoteSummary(label: string, state?: string): void {
        const summary = this.root.querySelector<HTMLElement>('[data-job-quote-summary]');
        if (!summary) return;
        summary.textContent = label;
        const button = summary.closest<HTMLButtonElement>('button');
        if (button) button.dataset.feedbackState = state ?? '';
    }

    private bindTrackingPanel(): void {
        this.root.querySelector<HTMLButtonElement>('[data-detail-get-link]')
            ?.addEventListener('click', () => void this.getTrackingLink());

        this.root.querySelector<HTMLButtonElement>('[data-detail-copy]')
            ?.addEventListener('click', () => void this.copyTrackingLink());

        this.root.querySelector<HTMLButtonElement>('[data-detail-share-link]')
            ?.addEventListener('click', () => void this.shareTrackingLink());

        this.root.querySelector<HTMLInputElement>('[data-detail-share-url]')
            ?.addEventListener('focus', (event) => (event.currentTarget as HTMLInputElement).select());

    }

    private refreshTrackingPanel(): void {
        const panel = this.root.querySelector<HTMLElement>('[data-detail-share]');
        if (!panel) return;
        const focused = panel.contains(document.activeElement);
        const viewport = this.root.querySelector<HTMLElement>('.workspace-main');
        const before = viewport?.scrollTop;
        const oldHeight = panel.getBoundingClientRect().height;
        // Keep the panel tall enough to hold the current viewport while loading.
        const template = document.createElement('template');
        template.innerHTML = renderTrackingPanel(this.state).trim();
        const replacement = template.content.firstElementChild as HTMLElement;
        if (this.state.shareLoading) replacement.style.minHeight = `${oldHeight}px`;
        panel.replaceWith(replacement);
        this.bindTrackingPanel();
        if (before !== undefined && viewport) viewport.scrollTop = before;
        if (focused) {
            const control = replacement.querySelector<HTMLElement>('[data-detail-copy], [data-detail-get-link]')
                ?? replacement.querySelector<HTMLElement>('[data-detail-share-heading]');
            control?.focus({ preventScroll: true });
        }
    }

    private bindFinancePanel(): void {
        const mount = this.root.querySelector<HTMLElement>('[data-repair-finance], [data-branch-finance]');
        const { scope, detail, csrfToken, offline, authPaused } = this.state;
        if (!mount || !scope || scope.shop.role === 'technician' || !this.api.finance) return;
        const repairId = mount.hasAttribute('data-repair-finance') ? detail?.id : undefined;
        if (mount.hasAttribute('data-repair-finance') && !repairId) return;
        const key = `${this.state.user?.id}/${scope.shop.slug}/${scope.branch.id}/${repairId ?? ''}/${offline || authPaused}`;
        if (mount.dataset.financeKey === key) return;
        mount.dataset.financeKey = key;
        attachFinancePanel(mount, {
            repairId,
            offline: offline || authPaused,
            onQuoteState: (label, state) => this.setJobQuoteSummary(label, state),
            onOpenRepair: (id) => { void this.openDetail(id); },
            request: (body) => this.api.finance!(scope.shop.slug, scope.branch.id, repairId, body, csrfToken ?? ''),
            onPublished: () => {
                if (this.state.detail?.id !== repairId) return;
                this.state = { ...this.state, shareUrl: null, shareFeedback: null };
                this.refreshTrackingPanel();
            },
        });
    }

    public async getTrackingLink(): Promise<void> {
        const scope = this.state.scope;
        const detail = this.state.detail;

        if (!scope || !detail || this.state.shareLoading) {
            return;
        }

        const isCurrent = () => this.state.detail === detail && this.state.scope === scope;
        this.state = { ...this.state, shareLoading: true, shareFeedback: null };
        this.refreshTrackingPanel();

        try {
            const link = await this.api.trackingLink(scope.shop.slug, scope.branch.id, detail.id);

            if (!isCurrent()) return;
            this.state = { ...this.state, shareLoading: false, shareUrl: link.url };
            this.refreshTrackingPanel();

            await this.copyTrackingLink();
        } catch (error) {
            if (!isCurrent()) return;
            if (error instanceof CounterApiError && (error.status === 401 || error.status === 419)) {
                this.handleError(error);

                return;
            }

            this.state = {
                ...this.state,
                shareLoading: false,
                shareUrl: null,
                shareFeedback: error instanceof CounterApiError && (error.status === 403 || error.status === 404)
                    ? 'The tracking link is not available in the current branch scope.'
                    : 'The tracking link could not be prepared. Check the connection and try again.',
            };
            this.refreshTrackingPanel();
        }
    }

    public async copyTrackingLink(): Promise<void> {
        const url = this.state.shareUrl;

        if (!url) {
            return;
        }

        try {
            if (typeof navigator === 'undefined' || typeof navigator.clipboard?.writeText !== 'function') {
                throw new Error('Clipboard is unavailable.');
            }

            await navigator.clipboard.writeText(url);
            if (this.state.shareUrl !== url) return;

            this.state = {
                ...this.state,
                shareFeedback: 'Tracking link copied. It is shown only on this screen.',
            };
        } catch {
            if (this.state.shareUrl !== url) return;
            this.state = {
                ...this.state,
                shareFeedback: 'Clipboard permission was declined. Select the link below and copy it manually.',
            };
        }

        this.refreshTrackingPanel();
    }

    public async shareTrackingLink(): Promise<void> {
        const url = this.state.shareUrl;
        const reference = this.state.detail?.reference ?? 'repair';

        if (!url) {
            return;
        }

        try {
            if (typeof navigator === 'undefined' || typeof navigator.share !== 'function') {
                throw new Error('Sharing is unavailable.');
            }

            await navigator.share({
                title: `Repair ${reference}`,
                text: 'Track the repair progress.',
                url,
            });

            if (this.state.shareUrl !== url) return;
            this.state = { ...this.state, shareFeedback: 'Tracking link shared.' };
        } catch (error) {
            if (this.state.shareUrl !== url || (error instanceof DOMException && error.name === 'AbortError')) {
                return;
            }

            this.state = {
                ...this.state,
                shareFeedback: 'Native sharing is unavailable. Select the link below and copy it manually.',
            };
        }

        this.refreshTrackingPanel();
    }

    private async mergePendingSummaries(bootstrap: CounterBootstrap): Promise<CounterBootstrap> {
        if (this.state.storageStatus !== 'ready') {
            return bootstrap;
        }

        try {
            const local = await this.store.listSummaries();
            const pending = local
                .filter((summary) => summary.pending)
                .map((summary) => ({
                    repair_id: summary.repairId,
                    reference: summary.reference,
                    device_summary: summary.deviceSummary,
                    status: summary.status,
                    version: summary.version,
                    updated_at: summary.updatedAt,
                    pending: true,
                    local_reference: summary.localReference,
                }));
            const pendingIds = new Set(pending.map((summary) => summary.repair_id));
            const server = bootstrap.recent.filter((summary) => !pendingIds.has(summary.repair_id));

            return pending.length > 0
                ? { ...bootstrap, recent: [...pending, ...server] }
                : bootstrap;
        } catch {
            return bootstrap;
        }
    }

    private async loadDetail(scope: ActiveScope, repairId: string, showLoading: boolean): Promise<void> {
        const version = ++this.detailVersion;

        if (showLoading) {
            this.state = { ...this.state, detailLoading: true, detailError: null };
            this.render();
        }

        try {
            const response = await this.api.repair(scope.shop.slug, scope.branch.id, repairId);

            if (version !== this.detailVersion) {
                return;
            }

            this.state = {
                ...this.state,
                detail: response.repair,
                detailLoading: false,
                detailError: null,
                conflict: null,
                pendingStatus: null,
            };
            this.render();
        } catch (error) {
            if (version !== this.detailVersion) {
                return;
            }

            if (error instanceof CounterApiError && (error.status === 401 || error.status === 419)) {
                this.handleError(error);

                return;
            }

            this.state = {
                ...this.state,
                detailLoading: false,
                detailError: error instanceof CounterApiError && (error.status === 403 || error.status === 404)
                    ? 'This repair is not available in the selected shop and branch. Return to the queue or check the current scope.'
                    : 'The repair could not be loaded. Check the connection and try again.',
            };
            this.render();
        }
    }

    private async submitStatus(status: string): Promise<void> {
        const scope = this.state.scope;
        const csrfToken = this.state.csrfToken;
        const detail = this.state.detail;

        if (!scope || !csrfToken || !detail || this.state.detailSubmitting) {
            return;
        }

        if (status === 'collected' && typeof window !== 'undefined' && typeof window.confirm === 'function'
            && !window.confirm('Mark this repair as collected? Quote changes will close and saved unlock details will be hidden.')) {
            return;
        }

        if (this.state.authPaused) {
            this.state = {
                ...this.state,
                detailError: 'Sign in again as the same staff user before changing this repair.',
            };
            this.render();

            return;
        }

        if (this.state.storageStatus === 'ready' && this.state.lease === 'valid') {
            await this.submitStatusDurably(scope, csrfToken, detail, status);

            return;
        }

        if (this.state.offline) {
            this.state = {
                ...this.state,
                detailError: 'Device storage is not ready for offline status changes. Reconnect and try again.',
            };
            this.render();

            return;
        }

        await this.submitStatusDirect(scope, csrfToken, detail, status);
    }

    private async submitStatusDurably(
        scope: ActiveScope,
        csrfToken: string,
        detail: NonNullable<CounterState['detail']>,
        status: string,
    ): Promise<void> {
        this.state = {
            ...this.state,
            detailSubmitting: true,
            pendingStatus: status,
            detailError: null,
            conflict: null,
            notice: null,
        };
        this.render();

        try {
            const commands = await this.store.listCommands();
            const unresolved = unresolvedCommand(commands, detail.id);

            if (unresolved) {
                this.state = {
                    ...this.state,
                    detailSubmitting: false,
                    detailError: 'An earlier status command for this repair needs resolution before another can be queued.',
                };
                this.render();

                return;
            }

            const predecessor = blockingCommand(commands, detail.id);
            const expectedVersion = predictedExpectedVersion(commands, detail.id, detail.version);
            const payload: StatusCommandPayload = {
                op_id: newId(),
                type: 'set_status',
                repair_id: detail.id,
                expected_version: expectedVersion,
                data: { status },
            };
            const command = {
                opId: payload.op_id,
                repairId: detail.id,
                type: 'set_status' as const,
                payload,
                state: 'pending' as const,
                baseVersion: detail.version,
                dependsOn: predecessor?.opId ?? null,
                expectedVersion,
                attempts: 0,
                nextAttemptAt: null,
                claimFence: null,
                error: null,
            };

            await this.store.putCommand(command);

            const allCommands = [...commands, {
                ...command,
                key: `local|${command.opId}`,
                scopeKey: 'local',
                createdAt: new Date().toISOString(),
            }];
            const queued = allCommands[allCommands.length - 1];
            const label = this.statusLabel(status);

            if (this.state.offline || !commandCanSend(queued, allCommands)) {
                await this.markPendingSummary(detail, status, expectedVersion + 1);
                this.state = {
                    ...this.state,
                    detailSubmitting: false,
                    pendingStatus: null,
                    queueView: status === 'collected' ? 'collected' : this.state.queueView,
                    notice: `Repair ${detail.reference}: ${label} queued on this device. It will sync when connected.`,
                };
                this.render();

                return;
            }

            await this.sendQueuedStatus(scope, csrfToken, detail, queued);
        } catch (error) {
            this.state = {
                ...this.state,
                detailSubmitting: false,
                detailError: error instanceof CounterStorageError
                    ? error.message
                    : 'The status command could not be queued on this device.',
            };
            this.render();
        }
    }

    private async sendQueuedStatus(
        scope: ActiveScope,
        csrfToken: string,
        detail: NonNullable<CounterState['detail']>,
        command: StoredCommand,
    ): Promise<void> {
        try {
            await this.store.updateCommandState(command.opId, 'syncing');
            const receipt = await this.api.command(scope.shop.slug, scope.branch.id, command.payload, csrfToken);

            try {
                await this.store.putReceipt({
                    opId: command.opId,
                    repairId: command.repairId,
                    version: receipt.version,
                    reference: receipt.reference,
                    acceptedAt: receipt.accepted_at,
                });
                await this.store.updateCommandState(command.opId, 'accepted');
                await this.store.putSummary({
                    repairId: detail.id,
                    reference: receipt.reference,
                    deviceSummary: detail.device_summary,
                    status: command.payload.type === 'set_status' ? command.payload.data.status : detail.status_key,
                    version: receipt.version,
                    updatedAt: new Date().toISOString(),
                    pending: false,
                    localReference: null,
                });
            } catch (storageError) {
                this.state = {
                    ...this.state,
                    detailSubmitting: false,
                    pendingStatus: null,
                    storageStatus: 'error',
                    storageMessage: storageError instanceof CounterStorageError
                        ? storageError.message
                        : 'The accepted status could not be saved on this device.',
                    notice: `Repair ${receipt.reference} was accepted by the server, but the local queue could not be updated.`,
                };
            }

            const label = this.statusLabel(command.payload.type === 'set_status' ? command.payload.data.status : detail.status_key);

            const collectedNow = command.payload.type === 'set_status' && command.payload.data.status === 'collected';

            this.state = {
                ...this.state,
                detailSubmitting: false,
                pendingStatus: null,
                // A collected device moves to the Collected tab instead of vanishing.
                queueView: collectedNow ? 'collected' : this.state.queueView,
                notice: this.state.notice ?? (collectedNow
                    ? `Repair ${receipt.reference} is collected. It stays under Collected in the queue as a record.`
                    : `Repair ${receipt.reference} is now ${label}.`),
            };

            await this.loadDetail(scope, detail.id, false);
            await this.refreshBootstrap(scope);
        } catch (error) {
            if (error instanceof CounterApiError && (error.status === 401 || error.status === 419)) {
                await this.store.updateCommandState(command.opId, 'pending').catch(() => {});
                this.handleError(error);

                return;
            }

            if (error instanceof CounterApiError && error.code === 'VERSION_CONFLICT') {
                await this.store.updateCommandState(command.opId, 'conflict', undefined, undefined, {
                    code: error.code,
                    message: error.message,
                    fields: error.fields,
                    details: error.details,
                }).catch(() => {});
                const conflict = error.conflict();

                this.state = {
                    ...this.state,
                    detailSubmitting: false,
                    conflict: conflict ? {
                        ...conflict,
                        attempted_version: command.payload.type === 'set_status'
                            ? command.payload.expected_version
                            : detail.version,
                    } : null,
                    detailError: null,
                };
                this.render();
                void this.refreshIssues();

                return;
            }

            if (error instanceof CounterApiError && error.status === 422) {
                await this.store.updateCommandState(command.opId, 'rejected', undefined, undefined, {
                    code: error.code,
                    message: error.message,
                    fields: error.fields,
                    details: error.details,
                }).catch(() => {});
                this.state = {
                    ...this.state,
                    detailSubmitting: false,
                    conflict: null,
                    detailError: 'The server rejected this transition. Reload the repair and choose a currently allowed status.',
                };
                this.render();
                void this.refreshIssues();

                return;
            }

            if (error instanceof CounterApiError && (error.status === 403 || error.status === 404)) {
                await this.store.updateCommandState(command.opId, 'rejected', undefined, undefined, {
                    code: error.code,
                    message: error.message,
                    fields: error.fields,
                    details: error.details,
                }).catch(() => {});
                this.state = {
                    ...this.state,
                    detailSubmitting: false,
                    conflict: null,
                    detailError: 'Your access changed or this repair is no longer in the selected branch. The change was not applied.',
                };
                this.render();

                return;
            }

            await this.store.updateCommandState(command.opId, 'pending').catch(() => {});
            await this.markPendingSummary(
                detail,
                command.payload.type === 'set_status' ? command.payload.data.status : detail.status_key,
                (command.expectedVersion ?? detail.version) + 1,
            ).catch(() => {});

            this.state = {
                ...this.state,
                detailSubmitting: false,
                pendingStatus: null,
                offline: true,
                notice: `Repair ${detail.reference}: status queued on this device. It will sync when connected.`,
            };
            this.render();
        }
    }

    private async markPendingSummary(
        detail: NonNullable<CounterState['detail']>,
        status: string,
        version: number,
    ): Promise<void> {
        await this.store.putSummary({
            repairId: detail.id,
            reference: detail.reference,
            deviceSummary: detail.device_summary,
            status,
            version,
            updatedAt: new Date().toISOString(),
            pending: true,
            localReference: null,
        });
    }

    private statusLabel(status: string): string {
        const statuses = this.state.bootstrap?.statuses ?? [];

        return statuses.find((candidate) => candidate.key === status)?.staff_label ?? status;
    }

    private async submitStatusDirect(
        scope: ActiveScope,
        csrfToken: string,
        detail: NonNullable<CounterState['detail']>,
        status: string,
    ): Promise<void> {
        this.state = {
            ...this.state,
            detailSubmitting: true,
            pendingStatus: status,
            detailError: null,
            conflict: null,
            notice: null,
        };
        this.render();

        const payload: StatusCommandPayload = {
            op_id: newId(),
            type: 'set_status',
            repair_id: detail.id,
            expected_version: detail.version,
            data: { status },
        };

        try {
            const receipt = await this.api.command(scope.shop.slug, scope.branch.id, payload, csrfToken);
            const label = this.statusLabel(status);

            this.state = {
                ...this.state,
                detailSubmitting: false,
                pendingStatus: null,
                queueView: status === 'collected' ? 'collected' : this.state.queueView,
                notice: status === 'collected'
                    ? `Repair ${receipt.reference} is collected. It stays under Collected in the queue as a record.`
                    : `Repair ${receipt.reference} is now ${label}.`,
            };

            await this.loadDetail(scope, detail.id, false);
            await this.refreshBootstrap(scope);
        } catch (error) {
            if (error instanceof CounterApiError && (error.status === 401 || error.status === 419)) {
                this.handleError(error);

                return;
            }

            this.state = { ...this.state, detailSubmitting: false };

            if (error instanceof CounterApiError && error.code === 'VERSION_CONFLICT') {
                const conflict = error.conflict();

                this.state = {
                    ...this.state,
                    conflict: conflict ? { ...conflict, attempted_version: payload.expected_version } : null,
                    detailError: null,
                };
                this.render();

                return;
            }

            if (error instanceof CounterApiError && error.status === 422) {
                this.state = {
                    ...this.state,
                    conflict: null,
                    detailError: 'The server rejected this transition. Reload the repair and choose a currently allowed status.',
                };
                this.render();

                return;
            }

            this.state = {
                ...this.state,
                conflict: null,
                detailError: error instanceof CounterApiError && (error.status === 403 || error.status === 404)
                    ? 'Your access changed or this repair is no longer in the selected branch. The change was not applied.'
                    : 'The status change could not be saved. Check the connection and try again.',
            };
            this.render();
        }
    }

    private async refreshBootstrap(scope: ActiveScope): Promise<void> {
        try {
            const bootstrap = await this.api.bootstrap(scope.shop.slug, scope.branch.id);

            if (this.state.scope?.shop.slug !== scope.shop.slug || this.state.scope.branch.id !== scope.branch.id) {
                return;
            }

            this.state = { ...this.state, bootstrap };

            if (this.state.screen === 'queue') {
                this.render();
            }
        } catch {
            // Leave the last known working set in place; the next sync refreshes it.
        }
    }

    private cancelDraftSave(): void {
        if (this.draftTimer) {
            clearTimeout(this.draftTimer);
            this.draftTimer = null;
        }
    }

    private scheduleDraftSave(form: HTMLFormElement): void {
        form.dataset.dirty = 'true';
        if (!this.state.scope || !this.state.user || this.state.storageStatus !== 'ready') {
            return;
        }

        if (this.draftTimer) {
            clearTimeout(this.draftTimer);
        }

        this.setDraftStatus('saving');

        this.draftTimer = setTimeout(() => {
            this.draftTimer = null;
            void this.saveDraft(form);
        }, 300);
    }

    private async saveDraft(form: HTMLFormElement): Promise<void> {
        if (!this.state.scope || !this.state.user || this.state.storageStatus !== 'ready') {
            return;
        }

        try {
            await this.store.putDraft('intake', readIntakeDraft(form));
            this.setDraftStatus('saved');
        } catch (error) {
            const message = error instanceof CounterStorageError
                ? error.message
                : 'The draft could not be saved on this device. Your entries are still here.';

            this.state = {
                ...this.state,
                storageStatus: 'error',
                storageMessage: message,
                draftStatus: 'error',
            };
            this.updateStorageErrorDom(message);
            this.setDraftStatus('error');
        }
    }

    private async restoreIntakeDraft(form: HTMLFormElement): Promise<void> {
        const scope = this.state.scope;
        if (this.state.storageStatus !== 'ready' || !this.store.getDraft) return;
        try {
            const draft = await this.store.getDraft('intake');
            if (!draft || this.state.scope !== scope || this.state.screen !== 'intake' || !form.isConnected || form.dataset.dirty === 'true') return;
            this.state = { ...this.state, intakePrefill: draft.payload };
            this.applyIntakePrefill();
            this.setDraftStatus('saved');
            const label = form.querySelector<HTMLElement>('[data-draft-status]');
            if (label) label.textContent = 'Saved intake restored.';
        } catch { /* The live form remains usable when draft storage cannot be read. */ }
    }

    private setDraftStatus(status: CounterState['draftStatus']): void {
        this.state = { ...this.state, draftStatus: status };

        const label = this.root.querySelector<HTMLElement>('[data-draft-status]');
        const discard = this.root.querySelector<HTMLButtonElement>('[data-intake-discard]');

        if (discard) {
            discard.hidden = status !== 'saved' && this.root.querySelector<HTMLFormElement>('[data-intake-form]')?.dataset.dirty !== 'true';
        }

        if (label) {
            label.textContent = status === 'saved'
                ? 'Draft saved on this device.'
                : status === 'saving'
                    ? 'Saving draft…'
                    : status === 'error'
                        ? 'Draft could not be saved. Your entries are still here.'
                        : 'Entries are kept in this tab until you save the repair.';
        }
    }

    private async discardIntakeDraft(): Promise<void> {
        this.cancelDraftSave();
        if (this.state.storageStatus === 'ready') {
            await this.store.deleteDraft('intake').catch(() => {});
        }
        this.state = {
            ...this.state,
            draftStatus: 'idle',
            intakePrefill: null,
            intakeCatalogQuery: '',
            intakeCatalogId: null,
            intakeCatalogEntry: null,
        };
        this.render();
        this.root.querySelector<HTMLElement>('[data-intake-step-panel="0"] h2')?.focus();
    }

    private updateStorageErrorDom(message: string): void {
        const error = this.root.querySelector<HTMLElement>('[data-storage-error]');

        if (error) {
            error.textContent = message;
            error.hidden = false;
        }
    }

    private bindIntakeForm(unlockState?: ReturnType<typeof snapshotUnlockEditor>): void {
        const form = this.root.querySelector<HTMLFormElement>('[data-intake-form]');

        if (!form) {
            return;
        }

        form.dataset.scopeStamp = `${this.state.user?.id}|${this.state.scope?.shop.id}|${this.state.scope?.branch.id}`;
        bindUnlockEditor(form, unlockState);
        bindIntakeWizard(form, () => this.scheduleDraftSave(form));

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            void this.submitIntake(form);
        });

        const lookupScope = this.state.scope;
        if (lookupScope) bindCustomerLookup(form, {
            lookup: (term) => this.api.lookup(lookupScope.shop.slug, lookupScope.branch.id, term),
            isCurrent: () => this.state.scope === lookupScope && this.state.screen === 'intake' && form.isConnected,
            selected: () => { this.toggleIntakeModes(); this.scheduleDraftSave(form); },
            offline: () => this.state.offline || this.state.authPaused,
        });

        const schedule = (): void => this.scheduleDraftSave(form);

        form.addEventListener('input', schedule);
        form.addEventListener('change', schedule);

        form.querySelector<HTMLButtonElement>('[data-intake-discard]')
            ?.addEventListener('click', () => { void this.discardIntakeDraft(); });

        form.querySelector<HTMLButtonElement>('[data-catalog-open]')?.addEventListener('click', () => {
            const query = form.querySelector<HTMLInputElement>('[data-device-search]')?.value.trim().slice(0, 80) ?? '';
            this.state = { ...this.state, intakeCatalogQuery: query };
            const search = form.querySelector<HTMLInputElement>('[data-catalog-search]');
            if (search) search.value = query;
            if (!query && this.state.catalogRemoteQuery === '' && this.state.catalogRemoteType === null && this.state.catalogStatus === 'ready') {
                this.renderCatalogResults();
            } else if (this.state.offline) {
                this.renderCatalogResults();
            } else {
                void this.loadCatalog(Boolean(query || this.state.catalogRemoteQuery || this.state.catalogRemoteType), query ? { q: query } : {});
            }
        });
        form.querySelector<HTMLInputElement>('[data-device-search]')?.addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.isComposing) {
                event.preventDefault();
                form.querySelector<HTMLButtonElement>('[data-catalog-open]')?.click();
            }
        });

        this.root.querySelectorAll<HTMLInputElement>('[data-customer-mode], [data-device-mode]')
            .forEach((input) => input.addEventListener('change', () => this.toggleIntakeModes()));

        form.querySelector<HTMLInputElement>('[data-catalog-search]')
            ?.addEventListener('input', (event) => {
                this.state = {
                    ...this.state,
                    intakeCatalogQuery: (event.currentTarget as HTMLInputElement).value,
                };
                this.renderCatalogResults();
            });

        form.querySelector<HTMLButtonElement>('[data-catalog-refresh]')
            ?.addEventListener('click', () => { void this.loadCatalog(true, { q: this.state.intakeCatalogQuery.trim().slice(0, 80) }); });

        form.querySelector<HTMLInputElement>('[data-catalog-search]')
            ?.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' && !event.isComposing) {
                    event.preventDefault();
                    void this.loadCatalog(true, { q: this.state.intakeCatalogQuery.trim().slice(0, 80) });
                }
            });

        form.querySelector<HTMLElement>('[data-catalog-results]')
            ?.addEventListener('click', (event) => {
                const button = (event.target as Element).closest<HTMLButtonElement>('[data-catalog-select]');

                if (button) {
                    this.selectCatalogEntry(button.dataset.catalogSelect ?? '');
                }
            });

        form.addEventListener('click', (event) => {
            const brand = (event.target as Element).closest<HTMLButtonElement>('[data-catalog-brand]')?.dataset.catalogBrand;
            if (brand) {
                const query = brand === 'Laptops' ? '' : brand;
                this.state = {
                    ...this.state,
                    intakeCatalogQuery: query,
                    catalogRemoteType: brand === 'Laptops' ? 'laptop' : null,
                };
                const search = form.querySelector<HTMLInputElement>('[data-catalog-search]');
                if (search) search.value = query;
                void this.loadCatalog(true, brand === 'Laptops' ? { type: 'laptop' } : { q: query });
            }

            const next = (event.target as Element).closest('[data-catalog-next]');
            const previous = (event.target as Element).closest('[data-catalog-prev]');
            if (next || previous) {
                void this.loadCatalog(true, {
                    q: this.state.catalogRemoteQuery,
                    ...(this.state.catalogRemoteType ? { type: this.state.catalogRemoteType } : {}),
                    offset: Math.max(0, this.state.catalogOffset + (next ? 50 : -50)),
                });
            }

            if ((event.target as Element).closest('[data-catalog-clear]')) {
                this.clearCatalogSelection();
            }
        });

        ['device_type', 'device_brand', 'device_model'].forEach((name) => {
            form.querySelector<HTMLInputElement>(`[name="${name}"]`)
                ?.addEventListener('input', () => {
                    if (this.state.intakeCatalogId !== null) {
                        this.clearCatalogSelection();
                    }
                });
        });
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

        if (deviceMode === 'existing' && this.state.intakeCatalogId !== null) {
            this.clearCatalogSelection();
        }
    }

    private async submitIntake(form: HTMLFormElement): Promise<void> {
        const scope = this.state.scope;
        const csrfToken = this.state.csrfToken;

        if (this.state.intakeSubmitting || !scope || !csrfToken) {
            return;
        }

        this.cancelDraftSave();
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
        const deviceModelCode = value('device_model_code');
        const deviceId = value('device_id');
        const catalogDeviceId = value('catalog_device_id');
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
            if (deviceModelCode.length > 64) errors.device_model_code = ['Model codes are limited to 64 characters.'];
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

        let unlock: ReturnType<typeof readUnlockEditor>;
        try { unlock = readUnlockEditor(form); } catch (error) {
            showIntakeStep(form, 3);
            const target = form.querySelector<HTMLElement>('[data-unlock-error]');
            if (target) { target.hidden = false; target.textContent = (error as Error).message; }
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
                        ...(deviceModelCode === '' ? {} : { model_code: deviceModelCode }),
                        lock_state: String(data.get('device_lock_state') ?? 'unknown'),
                        ...(catalogDeviceId === '' ? {} : { catalog_device_id: catalogDeviceId }),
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

        if (this.state.offline) {
            await this.saveOfflineIntake(payload, scope, form, submit);

            return;
        }

        try {
            const receipt = await this.api.command(
                scope.shop.slug,
                scope.branch.id,
                payload,
                csrfToken,
            );

            this.state = { ...this.state, intakeSubmitting: false, intakePrefill: null };

            if (this.state.storageStatus === 'ready') {
                try {
                    await this.store.putCommand({
                        opId: payload.op_id,
                        repairId: payload.repair_id,
                        type: 'intake',
                        payload,
                        state: 'accepted',
                        baseVersion: 0,
                        dependsOn: null,
                        expectedVersion: null,
                        attempts: 0,
                        nextAttemptAt: null,
                        claimFence: null,
                error: null,
                    });
                    await this.store.putReceipt({
                        opId: payload.op_id,
                        repairId: payload.repair_id,
                        version: receipt.version,
                        reference: receipt.reference,
                        acceptedAt: receipt.accepted_at,
                    });
                    await this.store.deleteDraft('intake');
                } catch (error) {
                    this.state = {
                        ...this.state,
                        storageStatus: 'error',
                        storageMessage: error instanceof CounterStorageError
                            ? error.message
                            : 'The accepted intake could not be saved on this device.',
                    };
                }
            }

            let unlockNotice = '';
            if (unlock) {
                try {
                    if (!this.api.unlock) throw new Error('Unavailable');
                    await this.api.unlock(scope.shop.slug, scope.branch.id, receipt.repair_id, csrfToken, 'save', unlock);
                } catch { unlockNotice = ' Unlock details could not be confirmed. Check or add them from this repair when connected.'; }
            }
            await this.openDetail(
                receipt.repair_id,
                `Repair ${receipt.reference} saved. Share the tracking link when needed.${unlockNotice}`,
            );
            await this.refreshBootstrap(scope);
        } catch (error) {
            this.state = { ...this.state, intakeSubmitting: false };

            if (this.isRetryableCommandError(error) && await this.saveOfflineIntake(payload, scope, form, submit)) {
                return;
            }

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

    private isRetryableCommandError(error: unknown): boolean {
        if (!(error instanceof CounterApiError)) {
            return true;
        }

        return error.status === 0 || error.status >= 500;
    }

    private async saveOfflineIntake(
        payload: IntakeCommandPayload,
        scope: ActiveScope,
        form: HTMLFormElement,
        submit: HTMLButtonElement | null,
    ): Promise<boolean> {
        if (this.state.storageStatus !== 'ready' || this.state.lease !== 'valid' || !this.state.bootstrap) {
            if (submit) {
                submit.disabled = false;
                submit.textContent = 'Save repair';
            }

            this.showIntakeGeneralError('Device storage is not ready for offline intake. Reconnect and try again.');

            return false;
        }

        const localReference = `LOCAL-${payload.repair_id.replaceAll('-', '').slice(0, 6).toUpperCase()}`;
        const device = payload.data.device;
        const deviceSummary = 'type' in device
            ? [device.brand, device.model].filter(Boolean).join(' ') || 'Device'
            : 'Device';
        const summary = {
            repairId: payload.repair_id,
            reference: localReference,
            deviceSummary,
            status: 'received',
            version: 1,
            updatedAt: new Date().toISOString(),
            localReference,
        };

        try {
            await this.store.saveOfflineIntake({
                opId: payload.op_id,
                repairId: payload.repair_id,
                type: 'intake',
                payload,
                state: 'pending',
                baseVersion: 0,
                dependsOn: null,
                expectedVersion: null,
                attempts: 0,
                nextAttemptAt: null,
                claimFence: null,
                error: null,
            }, summary);

            const pendingSummary = {
                repair_id: summary.repairId,
                reference: summary.reference,
                device_summary: summary.deviceSummary,
                status: summary.status,
                version: summary.version,
                updated_at: summary.updatedAt,
                pending: true,
                local_reference: summary.localReference,
            };

            this.state = {
                ...this.state,
                intakeSubmitting: false,
                screen: 'queue',
                offline: true,
                notice: `Repair ${localReference} saved on this device. It will sync when connected.${form.querySelector<HTMLSelectElement>('[data-unlock-kind]')?.value && form.querySelector<HTMLSelectElement>('[data-unlock-kind]')?.value !== 'none' ? ' Unlock details were not stored offline; add them after sync.' : ''}`,
                bootstrap: {
                    ...this.state.bootstrap,
                    recent: [pendingSummary, ...this.state.bootstrap.recent.filter((item) => item.repair_id !== summary.repairId)],
                },
                draftStatus: 'idle',
            };
            this.render();

            return true;
        } catch (error) {
            if (submit) {
                submit.disabled = false;
                submit.textContent = 'Save repair';
            }

            const message = error instanceof CounterStorageError
                ? error.message
                : 'The offline repair could not be saved on this device. Your entries are still here.';

            this.state = {
                ...this.state,
                intakeSubmitting: false,
                storageStatus: 'error',
                storageMessage: message,
                draftStatus: 'error',
            };
            this.updateStorageErrorDom(message);
            this.setDraftStatus('error');

            return false;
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
            'device.model_code': 'device_model_code',
            'data.customer.name': 'customer_name',
            'data.customer.phone': 'customer_phone',
            'data.customer.id': 'customer_id',
            'data.device.type': 'device_type',
            'data.device.brand': 'device_brand',
            'data.device.model': 'device_model',
            'data.device.model_code': 'device_model_code',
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

        if (first) {
            const panel = first.closest<HTMLElement>('[data-intake-step-panel]');
            const form = first.closest<HTMLFormElement>('[data-intake-form]');
            if (panel && form) showIntakeStep(form, Number(panel.dataset.intakeStepPanel), false);
            if (first.getAttribute('type') === 'hidden') {
                const target = first.getAttribute('name') === 'device_id'
                    ? this.root.querySelector<HTMLElement>('[data-device-mode][value="new"]')
                    : this.root.querySelector<HTMLElement>('[data-customer-search]');
                target?.focus();
            } else if (first.closest('[hidden]')) {
                panel?.querySelector<HTMLElement>('h2')?.focus();
            } else {
                first.focus();
            }
        }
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
        const view = this.state.queueView;
        const query = this.state.queueSearch.trim().toLowerCase();
        const status = view === 'collected' ? 'all' : this.state.queueStatus;
        let visible = 0;
        let inView = 0;
        let collected = 0;

        for (const row of rows) {
            const isCollected = row.dataset.status === 'collected';
            if (isCollected) collected++;
            const viewMatches = matchesView(row.dataset.status ?? '', view);
            const statusMatches = status === 'all' || row.dataset.status === status;
            const searchMatches = query === '' || (row.dataset.search ?? '').includes(query);
            const show = viewMatches && statusMatches && searchMatches;

            if (viewMatches) inView++;
            row.hidden = !show;

            if (show) {
                visible++;
            }
        }

        const setText = (selector: string, value: string): void => {
            const element = this.root.querySelector<HTMLElement>(selector);
            if (element) element.textContent = value;
        };
        setText('[data-queue-visible-count]', String(visible));
        setText('[data-queue-view-total]', String(inView));
        setText('[data-queue-view-total-badge]', String(inView));
        setText('[data-queue-view-noun]', view === 'collected' ? 'collected' : view === 'all' ? 'repairs' : 'active jobs');

        this.root.querySelectorAll<HTMLElement>('[data-queue-view]').forEach((tab) => {
            tab.setAttribute('aria-pressed', tab.dataset.queueView === view ? 'true' : 'false');
        });
        const statusField = this.root.querySelector<HTMLElement>('[data-queue-status-field]');
        if (statusField) statusField.hidden = view === 'collected';

        const emptyFilter = this.root.querySelector<HTMLElement>('[data-empty-filter]');

        if (emptyFilter) {
            const copy = emptyFilterCopy(view, query !== '' || status !== 'all', collected);
            setText('[data-empty-title]', copy.title);
            setText('[data-empty-text]', copy.text);
            emptyFilter.hidden = rows.length === 0 || visible > 0;
        }
    }

    private showNotice(message: string): void {
        this.state = { ...this.state, notice: message };

        const notice = this.root.querySelector<HTMLElement>('[data-counter-notice], [data-detail-notice]');

        if (notice) {
            notice.textContent = message;
            notice.hidden = false;
        }
    }
}


function readIntakeDraft(form: HTMLFormElement): IntakeDraftPayload {
    const data = new FormData(form);
    const value = (name: string): string => String(data.get(name) ?? '').trim();

    return {
        wizardStep: Number(form.dataset.intakeStep ?? 0),
        customerMode: String(data.get('customer_mode') ?? 'new') === 'existing' ? 'existing' : 'new',
        customerName: value('customer_name'),
        customerPhone: value('customer_phone'),
        customerId: value('customer_id'),
        deviceMode: String(data.get('device_mode') ?? 'new') === 'existing' ? 'existing' : 'new',
        deviceType: value('device_type'),
        deviceBrand: value('device_brand'),
        deviceModel: value('device_model'),
        deviceModelCode: value('device_model_code'),
        deviceLockState: value('device_lock_state') || 'unknown',
        deviceId: value('device_id'),
        deviceCatalogId: value('catalog_device_id'),
        complaint: value('complaint'),
        conditionNote: value('condition_note'),
        smsOptIn: data.get('sms_opt_in') === 'on',
    };
}

function newId(): string {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }

    const bytes = new Uint8Array(16);

    if (typeof crypto !== 'undefined' && typeof crypto.getRandomValues === 'function') {
        crypto.getRandomValues(bytes);
    } else {
        for (let index = 0; index < bytes.length; index++) {
            bytes[index] = Math.floor(Math.random() * 256);
        }
    }

    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}
