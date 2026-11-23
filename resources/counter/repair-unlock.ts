import { CounterApiError } from './api';
import { bindUnlockEditor, readUnlockEditor, unlockEditorHtml } from './unlock';
import type { UnlockCapture } from './unlock';

const REVEAL_TIMEOUT_MS = 45_000;

function renderPatternSvg(sequence: string): string {
    const dots = [...sequence].map(Number).filter(n => n >= 1 && n <= 9);
    const points = dots.map(dot => `${20 + ((dot - 1) % 3) * 40},${20 + Math.floor((dot - 1) / 3) * 40}`).join(' ');
    const circles = Array.from({ length: 9 }, (_, index) => {
        const dot = index + 1;
        const active = dots.includes(dot);
        const cx = 20 + (index % 3) * 40;
        const cy = 20 + Math.floor(index / 3) * 40;
        return `<circle cx="${cx}" cy="${cy}" r="${active ? 7 : 4}" fill="${active ? '#163423' : '#ffffff'}" stroke="#315d3c" stroke-width="2" />`;
    }).join('');
    return `<svg viewBox="0 0 120 120" width="96" height="96" class="mt-2 rounded border border-teal-200 bg-white" aria-hidden="true"><polyline points="${points}" fill="none" stroke="#315d3c" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />${circles}</svg>`;
}

export function repairUnlockHtml(kind: string | undefined, collected: boolean, readOnly = false, offline = false): string {
    if (collected) return '';
    const disabled = offline ? 'disabled' : '';
    return `<section data-repair-unlock class="mt-4 rounded-xl border border-[#d8e2d4] bg-white p-4"><h2 class="text-lg font-semibold">Device access</h2><p class="wizard-hint">${kind ? 'Unlock details are saved for authorized staff.' : 'No unlock details saved.'}</p><div class="flex flex-wrap gap-2 mt-3">${kind ? `<button type="button" data-unlock-reveal ${disabled} class="secondary-action">Reveal unlock details</button>${readOnly ? '' : `<button type="button" data-unlock-delete ${disabled} class="text-action">Remove details</button>`}` : ''}${readOnly ? '' : `<button type="button" data-unlock-edit ${disabled} class="secondary-action">${kind ? 'Replace details' : 'Add unlock details'}</button>`}<button type="button" data-unlock-hide class="text-action" hidden>Hide details</button></div><div data-unlock-revealed hidden class="mt-3 rounded-md border border-teal-200 bg-teal-50 p-3 text-sm text-stone-900"></div><div data-unlock-edit-panel hidden class="mt-3">${unlockEditorHtml(readOnly)}${readOnly ? '' : '<button type="button" data-unlock-save class="primary-action mt-3">Save unlock details</button>'}</div><p data-unlock-feedback role="status" class="wizard-hint">${offline ? 'Reconnect and sign in to view or update unlock details.' : ''}</p></section>`;
}

export function bindRepairUnlock(root: HTMLElement, options: { request(operation: 'save' | 'reveal' | 'clear', data?: UnlockCapture): Promise<{ kind?: string; unlock_value?: string }>; isCurrent(): boolean; changed(): Promise<void> }): void {
    const panel = root.querySelector<HTMLElement>('[data-repair-unlock]'); if (!panel) return;
    const edit = panel.querySelector<HTMLElement>('[data-unlock-edit-panel]')!;
    const revealed = panel.querySelector<HTMLElement>('[data-unlock-revealed]')!;
    const feedback = panel.querySelector<HTMLElement>('[data-unlock-feedback]')!;
    const hide = panel.querySelector<HTMLButtonElement>('[data-unlock-hide]')!;
    bindUnlockEditor(edit);

    let revealTimer: ReturnType<typeof setTimeout> | null = null;
    let visibilityHandler: (() => void) | null = null;

    const clearWatchers = (): void => {
        if (revealTimer !== null) {
            clearTimeout(revealTimer);
            revealTimer = null;
        }
        if (visibilityHandler && typeof document !== 'undefined') {
            document.removeEventListener('visibilitychange', visibilityHandler);
            visibilityHandler = null;
        }
    };

    const resetEditor = (): void => {
        bindUnlockEditor(edit, { kind: 'none', value: '', agreed: false });
        const input = edit.querySelector<HTMLInputElement>('[data-unlock-value]');
        if (input) input.type = 'password';
    };

    const hideRevealed = (message = 'Unlock details hidden.'): void => {
        clearWatchers();
        revealed.innerHTML = '';
        revealed.hidden = true;
        resetEditor();
        edit.hidden = true;
        hide.hidden = true;
        if (message && feedback.isConnected) feedback.textContent = message;
    };

    hide.addEventListener('click', () => {
        hideRevealed('Unlock details hidden.');
    });

    let busy = false;
    panel.querySelector('[data-unlock-edit]')?.addEventListener('click', () => {
        const opening = edit.hidden;
        if (!revealed.hidden) {
            hideRevealed('');
        }
        if (opening) {
            resetEditor();
            edit.hidden = false;
        } else {
            resetEditor();
            edit.hidden = true;
        }
    });

    const formatError = (error: unknown, operation: 'save' | 'reveal' | 'clear'): string => {
        if (error instanceof CounterApiError) {
            const fieldError = Object.values(error.fields).flat()[0];
            if (fieldError) return fieldError;
            if (error.status === 401 || error.status === 419) return 'Sign in again to manage unlock details.';
            if (error.status === 404 && operation === 'reveal') return 'Unlock details are no longer available.';
            if (error.status === 403) return error.message || 'Your account cannot perform this unlock action.';
            if (error.status === 0 || error.status >= 500) return 'Reconnect to view or update unlock details.';
            return error.message;
        }
        if ((typeof navigator !== 'undefined' && !navigator.onLine) || error instanceof TypeError) {
            return 'Reconnect to view or update unlock details.';
        }
        return error instanceof Error ? error.message : 'Unlock details could not be confirmed. Retry when connected.';
    };

    const run = async (operation: 'save' | 'reveal' | 'clear'): Promise<void> => {
        if (busy) return;
        if (operation === 'clear' && typeof window !== 'undefined' && typeof window.confirm === 'function') {
            if (!window.confirm('Remove saved unlock details for this repair? Staff will no longer be able to view them.')) {
                return;
            }
        }
        busy = true;
        panel.querySelectorAll<HTMLButtonElement>('[data-unlock-save],[data-unlock-reveal],[data-unlock-delete]').forEach((b) => { b.disabled = true; });
        try {
            const data = operation === 'save' ? readUnlockEditor(edit) : undefined;
            if (operation === 'save' && !data) throw new Error('Choose an unlock method and enter the details.');
            const result = await options.request(operation, data ?? undefined);
            if (!options.isCurrent()) return;
            if (operation === 'reveal' && result.kind && result.unlock_value) {
                if (!panel.isConnected) return;
                clearWatchers();
                bindUnlockEditor(edit, { kind: result.kind, value: result.unlock_value, agreed: true });
                edit.hidden = true;
                const kindLabel = result.kind === 'pin' ? 'PIN' : result.kind === 'pattern' ? 'Pattern' : 'Password';
                const displayValue = result.kind === 'pattern' ? [...result.unlock_value].join(' → ') : result.unlock_value;
                revealed.innerHTML = `<p class="text-xs font-semibold uppercase tracking-wide text-teal-800">Revealed ${kindLabel}</p><code data-unlock-plaintext class="mt-1 block break-all font-mono text-base font-semibold tracking-wider text-stone-900"></code>${result.kind === 'pattern' ? renderPatternSvg(result.unlock_value) : ''}<p class="mt-2 text-xs text-stone-600">Auto-hides in 45 seconds, when you switch tabs, or when you leave this screen.</p>`;
                revealed.querySelector<HTMLElement>('[data-unlock-plaintext]')!.textContent = displayValue;
                revealed.hidden = false;
                feedback.textContent = 'Revealed for this repair. These details clear when you leave this screen.';
                hide.hidden = false;

                revealTimer = setTimeout(() => {
                    if (panel.isConnected) hideRevealed('Unlock details hidden after 45 seconds.');
                    else clearWatchers();
                }, REVEAL_TIMEOUT_MS);

                if (typeof document !== 'undefined') {
                    visibilityHandler = () => {
                        if (!panel.isConnected) {
                            clearWatchers();
                            return;
                        }
                        if (document.hidden && !revealed.hidden) {
                            hideRevealed('Unlock details hidden when tab moved to background.');
                        }
                    };
                    document.addEventListener('visibilitychange', visibilityHandler);
                }
            } else {
                clearWatchers();
                await options.changed();
                if (options.isCurrent()) {
                    const nextFeedback = root.querySelector<HTMLElement>('[data-unlock-feedback]');
                    if (nextFeedback) {
                        nextFeedback.textContent = operation === 'save' ? 'Unlock details saved.' : 'Unlock details removed.';
                    }
                }
            }
        } catch (error) {
            if (options.isCurrent() && panel.isConnected) feedback.textContent = formatError(error, operation);
        } finally {
            busy = false;
            if (panel.isConnected) {
                panel.querySelectorAll<HTMLButtonElement>('[data-unlock-save],[data-unlock-reveal],[data-unlock-delete]').forEach((b) => { b.disabled = false; });
            }
        }
    };

    panel.querySelector('[data-unlock-save]')?.addEventListener('click', () => { void run('save'); });
    panel.querySelector('[data-unlock-reveal]')?.addEventListener('click', () => { void run('reveal'); });
    panel.querySelector('[data-unlock-delete]')?.addEventListener('click', () => { void run('clear'); });
}
