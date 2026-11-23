import type { CounterState, RepairDetail, RepairStatusChoice } from '../types';
import { repairUnlockHtml } from '../repair-unlock';
import { renderRepairHandoff } from './handoff';
import { icon } from '../icons';

function escapeHtml(value: string): string {
    return value
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function statusLabel(key: string, statuses: RepairStatusChoice[]): string {
    return statuses.find((status) => status.key === key)?.staff_label ?? key;
}

function formatTime(value: string | null): string {
    if (!value) {
        return '—';
    }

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

function transitionClasses(key: string): string {
    if (key === 'ready') {
        return 'border-lime-500 bg-[#d9f18c] text-[#163423] hover:bg-[#cce977]';
    }

    if (key === 'collected') {
        return 'border-stone-900 bg-stone-900 text-white hover:bg-stone-700';
    }

    if (key === 'unrepairable' || key === 'cancelled') {
        return 'border-red-300 bg-white text-red-900 hover:bg-red-50';
    }

    return 'border-stone-300 bg-white text-stone-800 hover:bg-stone-100';
}

function shell(state: CounterState, body: string): string {
    const notice = state.notice
        ? `<p data-detail-notice role="status" aria-live="polite" class="mt-4 rounded-md border border-teal-200 bg-teal-50 px-3 py-2 text-sm text-teal-900">${escapeHtml(state.notice)}</p>`
        : '<p data-detail-notice role="status" aria-live="polite" class="mt-4 rounded-md border border-teal-200 bg-teal-50 px-3 py-2 text-sm text-teal-900" hidden></p>';

    return `
        <div class="detail-workspace" data-detail-id="${escapeHtml(state.detail?.id ?? '')}" data-job-view="overview">
            <div class="job-detail-heading flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">Job detail</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight">${escapeHtml(state.detail?.reference ?? 'Repair')}</h1>
                </div>
                <button type="button" data-detail-back class="inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">${state.scope?.shop.role === 'technician' ? 'Technician desk' : 'Back to queue'}</button>
            </div>

            ${notice}
            ${body}
        </div>
    `;
}

export function renderDetail(state: CounterState): string {
    if (state.detailLoading) {
        return shell(state, `
            <div role="status" aria-live="polite" class="mt-6 rounded-lg border border-stone-200 bg-white p-5">
                <p class="font-medium text-stone-800">Loading the repair…</p>
                <p class="mt-1 text-sm text-stone-600">Fetching the current status and allowed transitions.</p>
            </div>
        `);
    }

    if (!state.detail) {
        return shell(state, `
            <div data-detail-error class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                ${escapeHtml(state.detailError ?? 'The repair could not be loaded. Return to the queue and try again.')}
            </div>
            <button type="button" data-detail-retry class="secondary-action mt-3">Try again</button>
        `);
    }

    const repair = state.detail;
    const technician = state.scope?.shop.role === 'technician';
    const statuses = state.bootstrap?.statuses ?? [];
    const currentLabel = repair.status_label || statusLabel(repair.status_key, statuses);
    const latest = repair.latest_event;
    const transitions = repair.allowed_transitions.map((key) => {
        const label = statusLabel(key, statuses);
        const busy = state.detailSubmitting && state.pendingStatus === key;

        return `
        <button
            type="button"
            data-counter-transition="${escapeHtml(key)}"
            ${state.detailSubmitting ? 'disabled' : ''}
            ${busy ? 'aria-busy="true"' : ''}
            class="inline-flex min-h-11 items-center justify-center rounded-md border px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 disabled:cursor-not-allowed disabled:opacity-50 ${transitionClasses(key)}"
        >
            ${escapeHtml(busy ? `${label}…` : label)}
        </button>
    `;
    }).join('');
    const hasLongComplaint = Boolean(repair.complaint && (repair.complaint.length > 90 || repair.complaint.includes('\n')));
    const showsCollected = repair.allowed_transitions.includes('collected');
    const conflict = state.conflict;
    const conflictPanel = conflict
        ? `
            <div data-detail-conflict class="mt-5 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950" role="alert">
                <p class="font-semibold">This repair changed while you were looking at it.</p>
                <p class="mt-2">
                    You tried <span class="font-medium">${escapeHtml(statusLabel(state.pendingStatus ?? '', statuses))}</span>
                    from version ${conflict.attempted_version}. The server now has
                    <span class="font-medium">${escapeHtml(statusLabel(conflict.current_status, statuses))}</span>
                    at version ${conflict.current_version}.
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button type="button" data-detail-reload class="inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Reload latest</button>
                    <button type="button" data-detail-use-server class="inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-4 text-sm font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Use server state</button>
                </div>
            </div>
        `
        : '';
    const detailError = state.detailError
        ? `<div data-detail-error class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">${escapeHtml(state.detailError)}</div>`
        : '';

    return shell(state, `
        <nav class="job-section-nav" aria-label="Job detail sections">
            <button type="button" data-job-section="overview" aria-pressed="true">Overview</button>
            ${technician ? '' : '<button type="button" data-job-section="quote" aria-pressed="false">Quote</button><button type="button" data-job-section="payment" aria-pressed="false">Payments</button>'}
            <button type="button" data-job-section="work" aria-pressed="false"><span class="job-section-long">Device &amp; notes</span><span class="job-section-short">Notes</span></button>
            <button type="button" data-job-section="history" aria-pressed="false">History</button>
        </nav>

        ${conflictPanel}
        ${detailError}

        <div data-job-content="overview">
            <section class="job-summary">
                <h2>${escapeHtml(repair.device_summary)}</h2>
                ${!technician && repair.customer ? `<p>${escapeHtml(repair.customer.name ?? 'Customer')}${repair.customer.phone ? ` · ${escapeHtml(repair.customer.phone)}` : ''}</p>` : ''}
                <div class="job-status-row"><span>Current status</span><strong>${escapeHtml(currentLabel)}</strong><span class="job-version">Version ${repair.version}</span></div>
                <p class="job-complaint">${escapeHtml(repair.complaint ?? 'No complaint recorded.')}</p>
                ${repair.status_key === 'collected' ? `<p class="job-collected-note" data-collected-note>${icon('check')}<span><strong>Handed over to the customer${latest?.at ? ` · ${escapeHtml(formatTime(latest.at))}` : ''}.</strong> This job is closed and kept as a record. History and payments stay readable.</span></p>` : ''}
                ${transitions ? `<h3>Change status</h3><div class="job-status-actions">${transitions}</div>${showsCollected ? '<p class="text-xs text-stone-600">Marking as Collected closes quote changes and hides saved unlock details.</p>' : ''}` : (repair.status_key === 'collected' ? '' : '<p>No further status changes are available.</p>')}
                ${hasLongComplaint ? `<details class="mt-2 text-sm text-stone-700"><summary class="inline-flex min-h-11 cursor-pointer items-center font-medium text-teal-800 hover:underline">Read full complaint</summary><p class="mt-1 whitespace-pre-wrap text-stone-800">${escapeHtml(repair.complaint ?? '')}</p></details>` : ''}
            </section>
            ${technician ? '' : `<button type="button" class="job-quote-summary" data-job-section="quote"><strong>Customer quote</strong><span data-job-quote-summary>Loading…</span></button>`}
            <button type="button" class="job-quote-summary" data-job-section="work"><strong>Label &amp; device notes</strong><span>${escapeHtml(repair.unlock?.kind ? 'Print label, notes & unlock' : 'Print label & arrival notes')}</span></button>
            ${technician ? '' : renderTrackingPanel(state)}
        </div>
        ${technician ? '' : '<div data-job-content="finance" hidden><section id="repair-finance" data-repair-finance class="repair-finance"></section></div>'}
        <div data-job-content="work" hidden>
            <section class="job-summary">
                <h2>Device &amp; notes</h2>
                <p>${escapeHtml([repair.device.type, repair.device.make, repair.device.model].filter(Boolean).join(' · '))}</p>
                ${repair.device.model_code ? `<p>Model code <strong>${escapeHtml(repair.device.model_code)}</strong></p>` : ''}
                <p class="job-complaint">${escapeHtml(repair.complaint ?? 'No complaint recorded.')}</p>
                ${repair.condition_note ? `<h3>Condition on arrival</h3><p class="job-complaint">${escapeHtml(repair.condition_note)}</p>` : ''}
            </section>
            ${renderRepairHandoff(state, repair)}
            ${repairUnlockHtml(repair.unlock?.kind, repair.status_key === 'collected', technician, state.offline || state.authPaused)}
        </div>
        <div data-job-content="history" hidden>
            <section class="job-summary">
                <h2>Repair history</h2>
                ${latest ? `<p>Latest public event · ${escapeHtml(latest.label)} · ${escapeHtml(formatTime(latest.at))}</p>` : ''}
                ${repair.history?.length ? `<ol data-repair-history class="job-history">${repair.history.map((event) => `<li><strong>${escapeHtml(event.label)}</strong><time>${escapeHtml(formatTime(event.at))}</time></li>`).join('')}</ol>` : '<p>There are no status changes yet.</p>'}
            </section>
        </div>

    `);
}

export function renderTrackingPanel(state: CounterState): string {
    return `<section id="repair-customer-link" tabindex="-1" data-detail-share class="job-link-card${!state.shareLoading && !state.shareUrl && !state.shareFeedback && !state.offline && !state.authPaused ? ' job-link-compact' : ''}">
            <h2 tabindex="-1" data-detail-share-heading>Customer tracking link</h2>

            ${state.shareLoading
                ? '<p class="mt-4 text-sm text-stone-600" role="status" aria-live="polite">Preparing the tracking link…</p>'
                : state.shareUrl
                    ? `
                        <label class="mt-4 block text-sm font-medium text-stone-700">
                            Current link
                            <input data-detail-share-url type="text" readonly value="${escapeHtml(state.shareUrl)}" class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-stone-50 px-3 font-mono text-xs text-stone-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
                        </label>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a class="secondary-action" href="${escapeHtml(state.shareUrl)}" target="_blank" rel="noopener noreferrer">Open tracking page</a>
                            <button type="button" data-detail-copy class="inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-4 text-sm font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Copy link</button>
                            ${state.canShare ? '<button type="button" data-detail-share-link class="inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Share…</button>' : ''}
                        </div>
                    `
                    : state.offline || state.authPaused ? '<p class="text-sm text-stone-600">Reconnect and sign in to generate a link.</p>'
                    : '<button type="button" data-detail-get-link class="inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Get tracking link</button>'
            }

            <p data-detail-share-feedback class="mt-3 text-sm ${state.shareFeedback?.startsWith('Tracking link copied') || state.shareFeedback?.startsWith('Tracking link shared') ? 'text-teal-800' : 'text-amber-800'}" role="status" aria-live="polite" ${state.shareFeedback ? '' : 'hidden'}>${escapeHtml(state.shareFeedback ?? '')}</p>
        </section>`;
}
