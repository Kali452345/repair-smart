import type { CounterState } from '../types';

export function renderVisit(state?: CounterState): string {
    const offline = state?.offline ? 'Reconnect to search all repairs. Check the saved queue for the last known status.' : '';
    return `<div class="visit-workspace"><header class="wizard-heading"><div><p class="page-eyebrow">RETURN VISIT</p><h1>Check an existing repair</h1></div><button type="button" data-intake-back class="text-action">Close</button></header><div data-visit-lookup class="visit-card"><p class="wizard-hint">Find the current job by repair reference, customer name, or full phone number.</p><form role="search" data-visit-form><label class="wizard-field">Find a repair<input data-visit-search type="search" maxlength="100" autocomplete="off" enterkeyhint="search" placeholder="RS-000123, name or phone"></label><button type="submit" data-visit-search-button class="primary-action">Find repair</button></form><p data-visit-status role="status" class="wizard-hint">${offline}</p><div data-visit-results class="lookup-results"></div></div></div>`;
}
