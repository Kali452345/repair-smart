import type { CounterState, RepairDetail } from '../types';

const esc = (value: string): string => value.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#039;');

export function renderRepairHandoff(state: CounterState, repair: RepairDetail): string {
    const scope = state.scope;
    if (!scope) return '';
    const href = `/counter/shops/${encodeURIComponent(scope.shop.slug)}/branches/${encodeURIComponent(scope.branch.id)}/repairs/${encodeURIComponent(repair.id)}/label`;
    return `<section data-repair-handoff class="mt-4 rounded-xl border border-[#d8e2d4] bg-white p-4">
        <h2 class="text-lg font-semibold">Device label &amp; technician handoff</h2>
        <p class="wizard-hint">${esc(scope.shop.name)} · ${esc(scope.branch.name)}</p>
        <div class="handoff-actions"><label class="wizard-field">Job reference<input data-handoff-reference type="text" readonly value="${esc(repair.reference)}"></label><button data-handoff-copy type="button" class="secondary-action">Copy reference</button></div>
        ${state.offline || state.authPaused ? '<p class="wizard-hint">Reconnect to print a device label.</p>' : `<a data-handoff-print class="primary-action" href="${esc(href)}" target="_blank" rel="noopener noreferrer">Print device label</a>`}
        <p class="wizard-hint">No printer? Write the reference above and <strong>${esc(scope.branch.name)}</strong> on tape or a tag. Staff can enter it in the technician desk.</p>
        <p data-handoff-feedback role="status" class="wizard-hint"></p>
    </section>`;
}

export function bindRepairHandoff(root: HTMLElement): void {
    const button = root.querySelector<HTMLButtonElement>('[data-handoff-copy]');
    const input = root.querySelector<HTMLInputElement>('[data-handoff-reference]');
    const feedback = root.querySelector<HTMLElement>('[data-handoff-feedback]');
    if (!button || !input || !feedback) return;
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(input.value);
            if (feedback.isConnected) feedback.textContent = 'Reference copied. Include the branch on the tag.';
        } catch {
            if (!input.isConnected) return;
            input.focus(); input.select();
            feedback.textContent = 'Select the reference and copy it manually.';
        }
    });
}
