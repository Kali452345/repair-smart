import type { CounterState, QueueView, RepairSummary, RepairStatusChoice } from '../types';
import { icon } from '../icons';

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

export function matchesView(status: string, view: QueueView): boolean {
    return view === 'all' || (view === 'collected') === (status === 'collected');
}

export function matchesQueue(repair: RepairSummary, query: string, status: string, statuses: RepairStatusChoice[], view: QueueView = 'all'): boolean {
    if (!matchesView(repair.status, view)) {
        return false;
    }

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

    const singleScope = state.shops.length === 1 && state.scope.shop.branches.length === 1;

    return `
        <div class="scope-selector${singleScope ? ' scope-selector--single' : ''}">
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

    const deviceIcon = /laptop|notebook|macbook|elitebook/i.test(repair.device_summary) ? 'laptop' : 'phone';
    const trailingIcon = icon(repair.pending ? 'clock' : 'arrow', `repair-open${repair.pending ? ' is-pending' : ''}`);
    return `
        <a href="#repair-${escapeHtml(repair.repair_id)}" data-counter-job="${escapeHtml(repair.repair_id)}" data-queue-row
            data-status="${escapeHtml(repair.status)}" data-pending="${repair.pending ? '1' : '0'}" data-search="${escapeHtml(search)}" class="repair-row${repair.status === 'collected' ? ' is-collected' : ''}">
            <span class="device-glyph">${icon(deviceIcon)}</span>
            <div class="repair-row-device"><p class="repair-reference">${escapeHtml(repair.reference)}</p><p class="repair-device-name">${escapeHtml(repair.device_summary)}</p>
                ${repair.pending ? '<p class="repair-pending">Pending sync · local reference</p>' : ''}</div>
            <span class="repair-status status-${escapeHtml(repair.status)} ${repair.pending ? 'status-pending' : ''}"><span aria-hidden="true"></span>${escapeHtml(label)}</span>
            <span class="repair-updated"><span>${repair.pending ? 'Saved on this device' : repair.status === 'collected' ? 'Collected' : 'Updated'}</span><time>${escapeHtml(formatUpdated(repair.updated_at))}</time></span>
            ${trailingIcon}
        </a>`;
}

function queueTab(view: QueueView, label: string, count: number, current: QueueView): string {
    return `<button type="button" data-queue-view="${view}" aria-pressed="${view === current ? 'true' : 'false'}"><span>${label}</span><b>${count}</b></button>`;
}

export function emptyFilterCopy(view: QueueView, filtered: boolean, collectedCount: number): { title: string; text: string } {
    if (!filtered && view === 'collected') {
        return { title: 'No collected devices yet.', text: 'Devices you hand over stay here as a record. Use Check existing repair to find older ones.' };
    }

    if (!filtered && view === 'active' && collectedCount > 0) {
        return { title: 'No active repairs right now.', text: `${collectedCount} collected ${collectedCount === 1 ? 'device is' : 'devices are'} kept under the Collected tab.` };
    }

    return { title: 'No repairs match this search or status filter.', text: 'Clear the filters to see every job cached for this branch.' };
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

    return `<p data-auth-paused role="status" class="mt-4 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-950">Your session expired. Queued work is locked on this device. <a href="/login?return_to=/counter" class="font-semibold underline underline-offset-2">Sign in as the same staff user</a> to resume it.</p>`;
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

    return `<p data-offline-banner role="status" class="mt-4 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-950">Offline working set from ${escapeHtml(synced)}.${state.scope?.shop.role === 'technician' ? '' : ' New intakes are saved on this device.'} Reconnect to load repair details and sync your work.</p>`;
}

export function renderQueue(state: CounterState): string {
    const bootstrap = state.bootstrap;
    if (!bootstrap) return '';
    const statuses = bootstrap.statuses;
    const activeRepairs = bootstrap.recent.filter((repair) => repair.status !== 'collected');
    const collectedCount = bootstrap.recent.length - activeRepairs.length;
    const view = state.queueView;
    const viewTotal = view === 'all' ? bootstrap.recent.length : view === 'collected' ? collectedCount : activeRepairs.length;
    const ready = bootstrap.recent.filter((repair) => repair.status === 'ready' && !repair.pending).length;
    const pending = bootstrap.recent.filter((repair) => repair.pending).length;
    const offlineWritable = !state.authPaused && state.storageStatus === 'ready' && state.lease === 'valid';
    const connection = state.authPaused ? 'Sign-in needed' : state.offline ? 'Working offline' : 'Connected';
    return `<div class="queue-workspace">
        <div class="page-heading">
            <div><p class="page-eyebrow"><span class="live-dot ${state.offline || state.authPaused ? 'is-offline' : ''}"></span>${connection}<span class="eyebrow-separator">/</span>YOUR DAILY WORKSPACE</p>
                <h1>Repair queue</h1><p class="page-description">A clear view of every next step.</p></div>
            <div class="queue-actions">${state.scope?.shop.role !== 'technician' ? `<button type="button" data-counter-new-intake ${state.offline && !offlineWritable ? 'disabled' : ''} class="primary-action">${icon('plus')}New intake</button><button type="button" data-counter-check-repair class="secondary-action">Check existing repair</button>` : ''}<button type="button" data-counter-technician class="secondary-action">Technician desk</button></div>
        </div>
        <section class="queue-overview" aria-label="Repairs on this device">
            <div class="overview-card"><span class="metric-icon">${icon('grid')}</span><p>Active repairs</p><strong>${activeRepairs.length.toString().padStart(2, '0')}</strong><span class="metric-caption">Not yet collected</span></div>
            <div class="overview-card overview-ready"><span class="metric-icon">${icon('check')}</span><p>Ready for collection</p><strong>${ready.toString().padStart(2, '0')}</strong><span class="metric-caption">Ready repairs in this working set</span></div>
            <div class="overview-card"><span class="metric-icon">${icon('clock')}</span><p>Waiting to sync</p><strong>${pending.toString().padStart(2, '0')}</strong><span class="metric-caption">Repairs with local changes</span></div>
        </section>
        ${state.scope?.shop.role === 'technician' ? '' : '<section class="branch-finance" data-branch-finance aria-label="Branch payments"></section>'}
        ${shopBranchSelector(state)}
        ${offlineBanner(state)}${authPauseBanner(state)}${issuesSection(state)}
        <p data-counter-notice tabindex="-1" role="status" aria-live="polite" hidden class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900"></p>
        ${bootstrap.recent.length === 0 ? `
            <div data-empty-branch class="queue-empty"><span class="empty-symbol">${icon('phone')}</span><h2>No repairs in this branch yet.</h2><p>${state.scope?.shop.role === 'technician' ? 'Use Technician desk to search by repair reference, or switch branch if needed.' : 'Start a new intake to create the first job.'}</p></div>
        ` : `
            <section class="queue-panel" aria-label="Branch repair list">
                <div class="queue-panel-heading"><div><h2>Your repairs <span data-queue-view-total-badge>${viewTotal}</span></h2><p><span data-queue-visible-count>${viewTotal}</span> of <span data-queue-view-total>${viewTotal}</span> <span data-queue-view-noun>${view === 'collected' ? 'collected' : view === 'all' ? 'repairs' : 'active jobs'}</span> in this branch.</p></div><span class="list-view-label">${icon('grid')}Working set</span></div>
                <div class="queue-tabs" role="group" aria-label="Repair list">
                    ${queueTab('active', 'Active', activeRepairs.length, view)}${queueTab('collected', 'Collected', collectedCount, view)}${queueTab('all', 'All', bootstrap.recent.length, view)}
                </div>
                <div class="queue-filters">
                    <label>Search this branch<input type="search" data-counter-search value="${escapeHtml(state.queueSearch)}" placeholder="Search jobs" autocomplete="off"></label>
                    <label data-queue-status-field ${view === 'collected' ? 'hidden' : ''}>Status<select data-counter-filter><option value="all" ${state.queueStatus === 'all' ? 'selected' : ''}>All statuses</option>${statuses.filter((status) => status.key !== 'collected').map((status) => `<option value="${escapeHtml(status.key)}" ${state.queueStatus === status.key ? 'selected' : ''}>${escapeHtml(status.staff_label)}</option>`).join('')}</select></label>
                </div>
                <div class="queue-column-labels" aria-hidden="true"><span>DEVICE / REFERENCE</span><span>STATUS</span><span>LAST UPDATE</span></div>
                <div data-queue-list>${bootstrap.recent.map((repair) => row(repair, statuses)).join('')}</div>
                <p class="queue-history-hint">Looking for an older handover? Use <strong>Check existing repair</strong> to search every repair in this branch, including collected ones.</p>
                <div data-empty-filter hidden class="queue-empty"><h2 data-empty-title>No repairs match this search or status filter.</h2><p data-empty-text>Clear the filters to see every job cached for this branch.</p><button type="button" data-counter-clear-filters class="secondary-action">Clear filters</button></div>
            </section>
        `}
        <div class="queue-footer"><div>${storageStatus(state)}</div><div class="queue-recovery-actions">${syncButton(state)}${discardButton(state)}</div></div>
    </div>`;
}
