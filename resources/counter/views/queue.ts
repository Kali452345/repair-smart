import type { CounterState, RepairSummary, RepairStatusChoice } from '../types';

function escapeHtml(value: string): string {
    return value
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

export function statusLabel(status: string, statuses: RepairStatusChoice[]): string {
    return statuses.find((candidate) => candidate.key === status)?.staff_label ?? status;
}

export function matchesQueue(repair: RepairSummary, query: string, status: string, statuses: RepairStatusChoice[]): boolean {
    if (status !== 'all' && repair.status !== status) {
        return false;
    }

    const normalized = query.trim().toLowerCase();

    if (normalized === '') {
        return true;
    }

    return [
        repair.reference,
        repair.device_summary,
        statusLabel(repair.status, statuses),
        repair.status,
    ].some((value) => value.toLowerCase().includes(normalized));
}

function shopBranchSelector(state: CounterState): string {
    if (!state.scope) {
        return '';
    }

    const shops = state.shops
        .map((shop) => `<option value="${escapeHtml(shop.slug)}" ${shop.slug === state.scope?.shop.slug ? 'selected' : ''}>${escapeHtml(shop.name)}</option>`)
        .join('');
    const branches = state.scope.shop.branches
        .map((branch) => `<option value="${escapeHtml(branch.id)}" ${branch.id === state.scope?.branch.id ? 'selected' : ''}>${escapeHtml(branch.name)}</option>`)
        .join('');

    return `
        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-medium text-stone-700">
                Shop
                <select data-counter-shop class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900">${shops}</select>
            </label>
            <label class="text-sm font-medium text-stone-700">
                Branch
                <select data-counter-branch class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900">${branches}</select>
            </label>
        </div>
    `;
}

function formatUpdated(value: string): string {
    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat(undefined, {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
}

function row(repair: RepairSummary, statuses: RepairStatusChoice[]): string {
    const label = statusLabel(repair.status, statuses);
    const search = `${repair.reference} ${repair.device_summary} ${label} ${repair.status}`.toLowerCase();

    return `
        <a
            href="#repair-${escapeHtml(repair.repair_id)}"
            data-counter-job="${escapeHtml(repair.repair_id)}"
            data-queue-row
            data-status="${escapeHtml(repair.status)}"
            data-pending="${repair.pending ? '1' : '0'}"
            data-search="${escapeHtml(search)}"
            class="block min-h-11 min-w-0 break-words rounded-lg border border-stone-200 bg-white p-4 shadow-sm transition hover:border-stone-300 hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
        >
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-semibold text-stone-900">${escapeHtml(repair.reference)}</p>
                    <p class="mt-1 text-sm text-stone-600">${escapeHtml(repair.device_summary)}</p>
                    ${repair.pending ? '<p class="mt-1 text-xs font-medium text-amber-800">Pending sync · local reference</p>' : ''}
                </div>
                <span class="max-w-full break-words rounded-full ${repair.pending ? 'bg-amber-100 text-amber-900' : 'bg-teal-50 text-teal-800'} px-2.5 py-1 text-right text-xs font-medium">${escapeHtml(label)}</span>
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-stone-600">
                <span>Version ${repair.version}</span>
                <span>Updated ${escapeHtml(formatUpdated(repair.updated_at))}</span>
            </div>
        </a>
    `;
}

function issuesSection(state: CounterState): string {
    if (state.issues.length === 0) {
        return '';
    }

    const statuses = state.bootstrap?.statuses ?? [];
    const cards = state.issues.map((issue) => {
        const details = issue.error?.details ?? {};
        const currentVersion = typeof details.current_version === 'number' ? details.current_version : null;
        const currentStatus = typeof details.current_status === 'string' ? details.current_status : null;
        const intent = issue.type === 'intake'
            ? 'New intake'
            : statusLabel(
                issue.payload.type === 'set_status' ? issue.payload.data.status : 'unknown',
                statuses,
            );
        const code = issue.error?.code ?? (issue.state === 'conflict' ? 'VERSION_CONFLICT' : 'VALIDATION_FAILED');
        const server = currentVersion !== null && currentStatus !== null
            ? `<p class="mt-2 text-sm text-stone-700">Server: <span class="font-medium">${escapeHtml(statusLabel(currentStatus, statuses))}</span> at version ${currentVersion}.</p>`
            : '';
        const buttons = issue.state === 'conflict'
            ? `<button type="button" data-issue-use="${escapeHtml(issue.opId)}" class="inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-4 text-sm font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Use server state</button>
               <button type="button" data-issue-replace="${escapeHtml(issue.opId)}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Retry latest</button>`
            : issue.type === 'intake'
                ? `<button type="button" data-issue-replace="${escapeHtml(issue.opId)}" class="inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-4 text-sm font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Correct intake</button>`
                : `<button type="button" data-issue-replace="${escapeHtml(issue.opId)}" class="inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-4 text-sm font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Retry latest</button>`;

        return `
            <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950" data-sync-issue="${escapeHtml(issue.opId)}">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold">${escapeHtml(intent)} needs attention</p>
                        <p class="mt-1 text-xs uppercase tracking-wide text-amber-800">${escapeHtml(code)}</p>
                    </div>
                    <span class="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-amber-900">Attempt ${issue.attempts + 1}</span>
                </div>
                ${server}
                <p class="mt-2 text-sm">${escapeHtml(issue.error?.message ?? 'This change could not be accepted.')}</p>
                <div class="mt-3 flex flex-wrap gap-2">${buttons}</div>
            </div>
        `;
    }).join('');

    return `
        <section data-sync-issues class="mt-5 space-y-3">
            <h2 class="text-sm font-semibold uppercase tracking-[0.14em] text-amber-800">Needs attention</h2>
            ${cards}
        </section>
    `;
}

function authPauseBanner(state: CounterState): string {
    if (!state.authPaused) {
        return '';
    }

    return `<p data-auth-paused role="status" class="mt-4 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-950">Your session expired. Queued work is locked on this device. <a href="/login" class="font-semibold underline underline-offset-2">Sign in as the same staff user</a> to resume it.</p>`;
}

function discardButton(state: CounterState): string {
    if (!state.offline && !state.authPaused && state.issues.length === 0) {
        return '';
    }

    return '<button type="button" data-discard-work class="mt-4 inline-flex min-h-11 items-center justify-center rounded-md border border-red-300 bg-white px-4 text-sm font-semibold text-red-800 hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-600">Discard local work</button>';
}

function syncButton(state: CounterState): string {
    if (state.authPaused) {
        return '';
    }
    const pending = state.bootstrap?.recent.some((repair) => repair.pending) ?? false;

    if (!state.offline && !pending) {
        return '';
    }

    return '<button type="button" data-counter-sync class="mt-4 inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Sync now</button>';
}

function storageStatus(state: CounterState): string {
    if (state.storageStatus === 'ready') {
        return '<p data-storage-status class="mt-4 text-xs text-stone-600">Device storage ready for this branch.</p>';
    }

    if (state.storageStatus === 'error') {
        return `<div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            <p data-storage-status role="status">${escapeHtml(state.storageMessage ?? 'Device storage is unavailable. Online work continues, but drafts will not be saved.')}</p>
            <button type="button" data-storage-retry class="mt-3 inline-flex min-h-11 items-center justify-center rounded-md border border-amber-300 bg-white px-4 text-sm font-semibold text-amber-900 hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-600">Retry storage</button>
        </div>`;
    }

    return '<p data-storage-status class="mt-4 text-xs text-stone-600">Preparing device storage…</p>';
}

function offlineBanner(state: CounterState): string {
    if (!state.offline) {
        return '';
    }

    const synced = state.lastSyncedAt
        ? new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }).format(new Date(state.lastSyncedAt))
        : 'earlier';

    return `<p data-offline-banner role="status" class="mt-4 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-950">Offline working set from ${escapeHtml(synced)}. New intakes can be saved on this device; status changes need a connection.</p>`;
}

export function renderQueue(state: CounterState): string {
    const bootstrap = state.bootstrap;

    if (!bootstrap) {
        return '';
    }

    const statuses = bootstrap.statuses;
    const statusOptions = statuses
        .map((status) => `<option value="${escapeHtml(status.key)}" ${state.queueStatus === status.key ? 'selected' : ''}>${escapeHtml(status.staff_label)}</option>`)
        .join('');
    const controls = `
        <div class="mt-6 grid gap-3 sm:grid-cols-2">
            <label class="text-sm font-medium text-stone-700">
                Search this branch
                <input
                    type="search"
                    data-counter-search
                    value="${escapeHtml(state.queueSearch)}"
                    placeholder="Reference, device, status"
                    autocomplete="off"
                    class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900 placeholder:text-stone-400 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"
                >
            </label>
            <label class="text-sm font-medium text-stone-700">
                Status
                <select data-counter-filter class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base text-stone-900">
                    <option value="all" ${state.queueStatus === 'all' ? 'selected' : ''}>All statuses</option>
                    ${statusOptions}
                </select>
            </label>
        </div>
    `;
    const offlineWritable = !state.authPaused && state.storageStatus === 'ready' && state.lease === 'valid';
    const newIntake = `
        <button type="button" data-counter-new-intake ${state.offline && !offlineWritable ? 'disabled' : ''} class="inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
            New intake
        </button>
    `;

    if (bootstrap.recent.length === 0) {
        return `
            <div class="mx-auto w-full max-w-2xl px-5 py-10 sm:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">Connected</p>
                        <h1 class="mt-2 text-3xl font-semibold tracking-tight">Repair queue</h1>
                        <p class="mt-2 text-sm text-stone-600">No repairs are cached in this branch yet.</p>
                    </div>
                    ${newIntake}
                </div>
                ${shopBranchSelector(state)}
                ${issuesSection(state)}
                <div data-empty-branch class="mt-8 rounded-lg border border-dashed border-stone-300 bg-white px-5 py-8 text-center">
                    <p class="font-medium text-stone-800">No repairs in this branch yet.</p>
                    <p class="mt-2 text-sm text-stone-600">Start a new intake to create the first job.</p>
                    <p class="mt-2 text-xs text-stone-600">An empty branch and a filtered-empty queue are different states.</p>
                </div>
                <p data-counter-notice role="status" aria-live="polite" hidden class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900"></p>
                ${offlineBanner(state)}
                ${offlineBanner(state)}
            ${authPauseBanner(state)}
            ${syncButton(state)}
            ${discardButton(state)}
            ${storageStatus(state)}
            </div>
        `;
    }

    return `
        <div class="mx-auto w-full max-w-2xl px-5 py-10 sm:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">Connected</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight">Repair queue</h1>
                    <p class="mt-2 text-sm text-stone-600"><span data-queue-visible-count>${bootstrap.recent.length}</span> of ${bootstrap.recent.length} jobs in this branch.</p>
                </div>
                ${newIntake}
            </div>

            ${shopBranchSelector(state)}
            ${controls}
            ${issuesSection(state)}

            <p data-counter-notice role="status" aria-live="polite" hidden class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900"></p>

            <div data-queue-list class="mt-5 space-y-3">
                ${bootstrap.recent.map((repair) => row(repair, statuses)).join('')}
            </div>

            <div data-empty-filter hidden class="mt-5 rounded-lg border border-dashed border-stone-300 bg-white px-5 py-8 text-center">
                <p class="font-medium text-stone-800">No repairs match this search or status filter.</p>
                <p class="mt-2 text-sm text-stone-600">Clear the filters to see every job cached for this branch.</p>
                <button type="button" data-counter-clear-filters class="mt-4 inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Clear filters</button>
            </div>

            ${offlineBanner(state)}
            ${authPauseBanner(state)}
            ${syncButton(state)}
            ${discardButton(state)}
            ${storageStatus(state)}
            <p class="mt-2 text-xs leading-5 text-stone-600">Cursor ${escapeHtml(bootstrap.cursor)}. Data stays scoped to the selected shop and branch.</p>
        </div>
    `;
}
