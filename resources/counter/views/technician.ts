import type { CounterState } from '../types';

const esc = (value: string): string => value.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#039;');

export function renderTechnician(state: CounterState): string {
    const scope = state.scope;
    if (!scope) return '';
    return `<div class="visit-workspace technician-workspace">
        <header class="wizard-heading"><div><p class="page-eyebrow">REPAIR WORKBENCH</p><h1>Technician desk</h1></div><button type="button" data-intake-back class="text-action">Repair queue</button></header>
        <div class="visit-card" data-visit-lookup data-technician-lookup>
            <div class="technician-scope"><label class="wizard-field">Shop<select data-counter-shop>${state.shops.map(shop => `<option value="${esc(shop.slug)}" ${shop.id === scope.shop.id ? 'selected' : ''}>${esc(shop.name)}</option>`).join('')}</select></label><label class="wizard-field">Branch<select data-counter-branch>${scope.shop.branches.map(branch => `<option value="${esc(branch.id)}" ${branch.id === scope.branch.id ? 'selected' : ''}>${esc(branch.name)}</option>`).join('')}</select></label></div>
            <h2>Open the repair on the device</h2>
            <p class="wizard-hint">Use the branch and reference on the printed label or handwritten tag. Customer contacts and finance stay hidden here.</p>
            <form role="search" data-visit-form>
                <label class="wizard-field">Repair reference<input data-visit-search type="search" maxlength="24" autocomplete="off" enterkeyhint="search" placeholder="RS-000123 or 123"></label>
                <button type="submit" data-visit-search-button class="primary-action">Open repair</button>
            </form>
            <p data-visit-status role="status" class="wizard-hint">${state.offline ? 'Reconnect to look up details. The saved queue shows the last known status.' : ''}</p>
            <div data-visit-results class="lookup-results"></div>
        </div>
    </div>`;
}
