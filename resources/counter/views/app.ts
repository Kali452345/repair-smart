import type { CounterState } from '../types';

function escapeHtml(value: string): string {
    return value
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function header(state: CounterState): string {
    const scope = state.scope
        ? `${escapeHtml(state.scope.shop.name)} <span aria-hidden="true">/</span> ${escapeHtml(state.scope.branch.name)}`
        : 'No active scope';
    const signOut = state.status === 'unauthenticated'
        ? ''
        : '<button type="button" data-counter-signout class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Sign out</button>';

    return `
        <header class="sticky top-0 z-10 border-b border-stone-200 bg-white/95 backdrop-blur">
            <div class="mx-auto flex w-full max-w-3xl flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-8">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-stone-500">Repair Smart Counter</p>
                    <p data-counter-scope class="mt-1 text-sm font-medium text-stone-900">${scope}</p>
                </div>
                ${signOut}
            </div>
        </header>
    `;
}

function loading(): string {
    return `
        <div class="mx-auto w-full max-w-md px-5 py-10" role="status" aria-live="polite">
            <h1 class="text-3xl font-semibold tracking-tight">Starting the counter</h1>
            <p class="mt-3 text-sm leading-6 text-stone-600">Checking your session and shop access…</p>
            <div class="mt-6 h-2 w-full overflow-hidden rounded-full bg-stone-200">
                <div class="h-full w-1/3 animate-pulse rounded-full bg-teal-700"></div>
            </div>
        </div>
    `;
}

function unauthenticated(): string {
    return `
        <div class="mx-auto w-full max-w-md px-5 py-10">
            <h1 class="text-3xl font-semibold tracking-tight">Sign in to the counter</h1>
            <p class="mt-3 text-sm leading-6 text-stone-600">Use your staff account. The counter opens only the shops and branches assigned to you.</p>
            <a href="/login" class="mt-6 inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2">Staff sign-in</a>
        </div>
    `;
}

function noMembership(): string {
    return `
        <div class="mx-auto w-full max-w-md px-5 py-10">
            <h1 class="text-3xl font-semibold tracking-tight">No shop access</h1>
            <p class="mt-3 text-sm leading-6 text-stone-600">This account has no enabled shop membership or active branch grant. Ask a shop owner for an invitation or an updated branch assignment.</p>
        </div>
    `;
}

function failure(state: CounterState): string {
    return `
        <div class="mx-auto w-full max-w-md px-5 py-10">
            <h1 class="text-3xl font-semibold tracking-tight">Counter could not start</h1>
            <p class="mt-3 text-sm leading-6 text-stone-600">${escapeHtml(state.error ?? 'The counter could not load this scope.')}</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <button type="button" data-counter-retry class="inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Try again</button>
            </div>
        </div>
    `;
}

function selector(state: CounterState): string {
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

function ready(state: CounterState): string {
    const bootstrap = state.bootstrap;

    return `
        <div class="mx-auto w-full max-w-md px-5 py-10">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">Connected</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight">Counter ready</h1>
            <p class="mt-3 text-sm leading-6 text-stone-600">Your branch scope is loaded. The repair queue and intake flow are built in the next counter tasks.</p>

            ${selector(state)}

            <dl class="mt-6 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-lg border border-stone-200 bg-white p-4">
                    <dt class="text-stone-500">Settings revision</dt>
                    <dd class="mt-1 text-lg font-semibold">${bootstrap?.settings_revision ?? '—'}</dd>
                </div>
                <div class="rounded-lg border border-stone-200 bg-white p-4">
                    <dt class="text-stone-500">Recent jobs</dt>
                    <dd class="mt-1 text-lg font-semibold">${bootstrap?.recent.length ?? 0}</dd>
                </div>
            </dl>

            <p class="mt-6 text-xs leading-5 text-stone-500">Cursor ${escapeHtml(bootstrap?.cursor ?? '0')}. Data stays scoped to the selected shop and branch.</p>
        </div>
    `;
}

export function renderApp(state: CounterState): string {
    const body = state.status === 'loading'
        ? loading()
        : state.status === 'unauthenticated'
            ? unauthenticated()
            : state.status === 'no_membership'
                ? noMembership()
                : state.status === 'error'
                    ? failure(state)
                    : ready(state);

    return `${header(state)}<main>${body}</main>`;
}
