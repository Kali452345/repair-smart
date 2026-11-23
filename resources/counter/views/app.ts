import type { CounterState } from '../types';
import { renderDetail } from './detail';
import { renderIntake } from './intake';
import { renderQueue } from './queue';
import { renderVisit } from './visit';
import { renderTechnician } from './technician';
import { icon } from '../icons';

function escapeHtml(value: string): string {
    return value
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function roleLabel(state: CounterState): string {
    if (state.scope?.shop.role === 'owner') return 'Shop owner';
    if (state.scope?.shop.role === 'technician') return 'Technician';
    if (state.scope) return 'Front desk';
    return 'Repair workspace';
}

function sidebar(state: CounterState): string {
    if (!state.user || state.status === 'unauthenticated') {
        return '';
    }

    const initials = state.user.name.trim().split(/\s+/).slice(0, 2).map((word) => word[0] ?? '').join('') || 'RS';
    return `<aside class="workspace-rail" aria-label="Workspace navigation">
        <div class="rail-brand"><span class="brand-symbol">${icon('brand')}</span><span>repair<span class="brand-light">smart</span><small>THE REPAIR WORKSPACE</small></span></div>
        <div class="rail-section-label">Workspace</div>
        <nav class="rail-navigation">
            <a href="/counter" aria-current="page">${icon('grid')}<span>Repair counter</span><span class="rail-active-dot"></span></a>
            <a href="/account">${icon('account')}<span>Your account</span></a>
            ${state.scope?.shop.role === 'owner' ? `<a href="/shop/${encodeURIComponent(state.scope.shop.slug)}">${icon('settings')}<span>Shop management</span></a>` : ''}
            ${state.user.is_platform_admin ? `<a href="/platform">${icon('settings')}<span>Platform settings</span></a>` : ''}
        </nav>
        <div class="rail-note">${icon('shield')}<p>Good work.<br><strong>Clearly tracked.</strong></p><span>From the first check-in to the final handover.</span></div>
        <div class="rail-user"><span class="user-avatar" aria-hidden="true">${escapeHtml(initials)}</span><div><strong>${escapeHtml(state.user.name)}</strong><span>${roleLabel(state)}</span></div></div>
    </aside>`;
}

function header(state: CounterState): string {
    const scope = state.scope
        ? `${escapeHtml(state.scope.shop.name)} <span class="scope-divider" aria-hidden="true">/</span> ${escapeHtml(state.scope.branch.name)}`
        : 'Your repair workspace';
    return `<header class="workspace-header">
        <div class="header-context"><span class="mobile-brand">${icon('brand')}</span><div><p class="header-eyebrow">Repair Smart Counter</p><p data-counter-scope>${scope}</p></div></div>
        <div class="workspace-header-controls">
            <span data-counter-install class="app-install"><button type="button" data-install-open class="app-install-button" aria-label="Install app" aria-haspopup="dialog" aria-expanded="false" aria-controls="repair-smart-install">${icon('download')}<span>Install<span class="app-install-word"> app</span></span></button></span>
            ${state.status === 'unauthenticated' ? '' : `
            ${state.user ? `<details class="mobile-navigation" data-workspace-menu><summary>Menu</summary><nav aria-label="Workspace navigation" class="mobile-navigation-links">
                <div class="mobile-nav-user"><strong>${escapeHtml(state.user.name)}</strong><span>${roleLabel(state)}</span></div>
                <a href="/counter" aria-current="page">Repair counter</a>
                <a href="/account">Your account</a>
                ${state.scope?.shop.role === 'owner' ? `<a href="/shop/${encodeURIComponent(state.scope.shop.slug)}">Shop management</a>` : ''}
                ${state.user.is_platform_admin ? '<a href="/platform">Platform settings</a>' : ''}
            </nav></details>` : ''}
            <button type="button" data-counter-signout class="signout-button">${icon('exit')}<span>Sign out</span></button>
            `}
        </div>
    </header>`;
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
            <a href="/login?return_to=/counter" class="mt-6 inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2">Staff sign-in</a>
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

function ready(state: CounterState): string {
    if (state.screen === 'technician') return renderTechnician(state);
    if (state.screen === 'visit') return renderVisit(state);
    if (state.screen === 'intake') {
        return renderIntake(state);
    }

    if (state.screen === 'detail') {
        return renderDetail(state);
    }

    return renderQueue(state);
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

    const guestLayout = !state.user || state.status === 'unauthenticated' ? ' counter-layout--guest' : '';
    return `<div class="counter-layout${guestLayout}">${sidebar(state)}${header(state)}<main id="counter-main" class="workspace-main"><p data-signout-feedback role="alert" hidden class="mx-4 mt-3 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950"></p>${body}</main></div>`;
}
