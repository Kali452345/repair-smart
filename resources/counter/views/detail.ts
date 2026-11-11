import type { CounterState, RepairDetail, RepairStatusChoice } from '../types';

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

function shell(state: CounterState, body: string): string {
    const notice = state.notice
        ? `<p data-detail-notice role="status" aria-live="polite" class="mt-4 rounded-md border border-teal-200 bg-teal-50 px-3 py-2 text-sm text-teal-900">${escapeHtml(state.notice)}</p>`
        : '<p data-detail-notice role="status" aria-live="polite" class="mt-4 rounded-md border border-teal-200 bg-teal-50 px-3 py-2 text-sm text-teal-900" hidden></p>';

    return `
        <div class="mx-auto w-full max-w-2xl px-5 py-8 sm:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">Job detail</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight">${escapeHtml(state.detail?.reference ?? 'Repair')}</h1>
                </div>
                <button type="button" data-detail-back class="inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Back to queue</button>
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
            <p class="mt-4 text-sm text-stone-600">Return to the queue to choose another job or refresh the branch scope.</p>
        `);
    }

    const repair = state.detail;
    const statuses = state.bootstrap?.statuses ?? [];
    const currentLabel = repair.status_label || statusLabel(repair.status_key, statuses);
    const latest = repair.latest_event;
    const transitions = repair.allowed_transitions.map((key) => `
        <button
            type="button"
            data-counter-transition="${escapeHtml(key)}"
            ${state.detailSubmitting ? 'disabled' : ''}
            class="inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 disabled:cursor-not-allowed disabled:opacity-50"
        >
            ${escapeHtml(statusLabel(key, statuses))}
        </button>
    `).join('');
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
    const locked = state.detailSubmitting;

    return shell(state, `
        <section class="mt-6 rounded-lg border border-stone-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-stone-500">Current status</p>
                    <p class="mt-1 break-words text-2xl font-semibold tracking-tight">${escapeHtml(currentLabel)}</p>
                    <p class="mt-2 text-sm text-stone-600">Version ${repair.version}</p>
                </div>
                <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-medium text-teal-800">Staff view</span>
            </div>

            <dl class="mt-5 grid gap-4 border-t border-stone-200 pt-5 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-stone-500">Device</dt>
                    <dd class="mt-1 font-medium text-stone-900">${escapeHtml(repair.device_summary)}</dd>
                    <dd class="mt-1 text-stone-600">${escapeHtml([repair.device.type, repair.device.make, repair.device.model].filter(Boolean).join(' · '))}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">Customer</dt>
                    <dd class="mt-1 font-medium text-stone-900">${escapeHtml(repair.customer.name ?? '—')}</dd>
                    <dd class="mt-1 text-stone-600">${escapeHtml(repair.customer.phone ?? 'No phone')}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-stone-500">Complaint</dt>
                    <dd class="mt-1 whitespace-pre-line text-stone-900">${escapeHtml(repair.complaint ?? '—')}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-stone-500">Latest public event</dt>
                    <dd class="mt-1 text-stone-900">${latest ? `${escapeHtml(latest.label)} · ${escapeHtml(formatTime(latest.at))}` : 'No public event yet'}</dd>
                </div>
            </dl>
        </section>

        ${conflictPanel}
        ${detailError}

        <section class="mt-5 rounded-lg border border-stone-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Change status</h2>
            <p class="mt-1 text-sm text-stone-600">Choose one of the server-approved next statuses for version ${repair.version}.</p>

            <div class="mt-4 flex flex-wrap gap-3">
                ${transitions !== '' ? transitions : '<p class="text-sm text-stone-500">This status has no further transitions.</p>'}
            </div>

            <p class="mt-4 text-xs leading-5 text-stone-500">
                The customer’s public timeline shows the new public label after the server accepts the change.
            </p>
        </section>

        <section data-detail-share class="mt-5 rounded-lg border border-stone-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Customer tracking link</h2>
            <p class="mt-1 text-sm text-stone-600">Get the current public link only when you need to share it. The link is kept in memory on this screen and is not saved by the counter.</p>

            ${state.shareLoading
                ? '<p class="mt-4 text-sm text-stone-600" role="status" aria-live="polite">Preparing the tracking link…</p>'
                : state.shareUrl
                    ? `
                        <label class="mt-4 block text-sm font-medium text-stone-700">
                            Current link
                            <input data-detail-share-url type="text" readonly value="${escapeHtml(state.shareUrl)}" class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-stone-50 px-3 font-mono text-xs text-stone-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
                        </label>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <button type="button" data-detail-copy class="inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-4 text-sm font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Copy link</button>
                            ${state.canShare ? '<button type="button" data-detail-share-link class="inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Share…</button>' : ''}
                        </div>
                    `
                    : '<button type="button" data-detail-get-link class="mt-4 inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Get tracking link</button>'
            }

            <p data-detail-share-feedback class="mt-3 text-sm ${state.shareFeedback?.startsWith('Tracking link copied') || state.shareFeedback?.startsWith('Tracking link shared') ? 'text-teal-800' : 'text-amber-800'}" role="status" aria-live="polite" ${state.shareFeedback ? '' : 'hidden'}>${escapeHtml(state.shareFeedback ?? '')}</p>
        </section>

        <p class="mt-5 text-xs leading-5 text-stone-500">
            This screen shows staff-only customer and device details. The public timeline never includes them.
        </p>
    `);
}
