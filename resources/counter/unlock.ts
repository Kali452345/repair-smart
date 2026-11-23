export type UnlockKind = 'pin' | 'pattern' | 'password';
export interface UnlockCapture { kind: UnlockKind; unlock_value: string; customer_agreed: true }
interface UnlockState { kind: string; value: string; agreed: boolean }
const editors = new WeakMap<HTMLElement, { snapshot(): UnlockState; restore(state: UnlockState): void }>();

export function appendPattern(sequence: number[], dot: number): number[] {
    if (sequence.includes(dot) || dot < 1 || dot > 9) return sequence;
    const next = [...sequence];
    const last = next.at(-1);
    if (last) {
        const row = Math.floor((last - 1) / 3), col = (last - 1) % 3;
        const dr = Math.floor((dot - 1) / 3) - row, dc = (dot - 1) % 3 - col;
        if ((Math.abs(dr) === 2 && Math.abs(dc) !== 1) || (Math.abs(dc) === 2 && Math.abs(dr) !== 1)) {
            const middle = (row + dr / 2) * 3 + col + dc / 2 + 1;
            if (Number.isInteger(middle) && !next.includes(middle)) next.push(middle);
        }
    }
    next.push(dot);
    return next;
}

export function unlockEditorHtml(readOnly = false): string {
    return `<div data-unlock-editor data-readonly="${readOnly}">
        <label class="wizard-field unlock-method">Unlock method<select data-unlock-kind autocomplete="off"><option value="none">Customer will unlock / not provided</option><option value="pin">PIN</option><option value="pattern">Pattern</option><option value="password">Password</option></select></label>
        <div data-unlock-text hidden><div class="unlock-text-row"><label class="wizard-field"><span data-unlock-text-label>PIN</span><input data-unlock-value type="password" autocomplete="off" maxlength="128"></label><button type="button" data-unlock-show aria-pressed="false" class="text-action">Show</button></div><p data-unlock-hint class="wizard-hint" hidden>Enter 4–64 digits.</p></div>
        <div data-unlock-pattern hidden><p class="wizard-hint">Draw, or select dots in order.</p><div class="pattern-pad" data-pattern-pad role="group" aria-label="Unlock pattern"><svg viewBox="0 0 240 240" aria-hidden="true"><polyline data-pattern-path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>${Array.from({ length: 9 }, (_, i) => `<button type="button" data-pattern-dot="${i + 1}" aria-label="Row ${Math.floor(i / 3) + 1}, column ${(i % 3) + 1} (Dot ${i + 1})" aria-pressed="false"><span></span></button>`).join('')}</div><div class="pattern-actions"><p data-pattern-status role="status">No dots selected</p><div class="pattern-buttons"><button type="button" data-pattern-undo class="text-action" disabled>Undo</button><button type="button" data-pattern-clear class="text-action">Clear pattern</button></div></div></div>
        <label data-unlock-consent hidden class="wizard-check"><input data-unlock-agreed type="checkbox">Customer agreed to share these unlock details for this repair.</label>
        <p data-unlock-error role="alert" class="wizard-error" hidden></p>
        <p class="wizard-hint unlock-note">Staff only. Clears on collection or after 30 days. Requires a connection; never saved offline.</p>
    </div>`;
}

export function snapshotUnlockEditor(container: HTMLElement): UnlockState | undefined { return editors.get(container.querySelector<HTMLElement>('[data-unlock-editor]') ?? container)?.snapshot(); }

export function readUnlockEditor(container: HTMLElement): UnlockCapture | null {
    const state = snapshotUnlockEditor(container);
    if (!state || state.kind === 'none') return null;
    const valid = state.kind === 'pin' ? /^\d{4,64}$/.test(state.value)
        : state.kind === 'pattern' ? /^[1-9]{4,9}$/.test(state.value) && new Set(state.value).size === state.value.length
        : state.value.length > 0 && state.value.length <= 128;
    if (!state.agreed) throw new Error('Confirm the customer agreed to share the unlock details.');
    if (!valid) {
        throw new Error(
            state.kind === 'pin'
                ? 'Enter a 4–64 digit PIN.'
                : state.kind === 'pattern'
                    ? 'Select at least 4 pattern dots.'
                    : 'Enter the unlock password.',
        );
    }
    return { kind: state.kind as UnlockKind, unlock_value: state.value, customer_agreed: true };
}

export function bindUnlockEditor(container: HTMLElement, initial?: UnlockState): void {
    const editor = container.querySelector<HTMLElement>('[data-unlock-editor]');
    if (!editor) return;
    const existing = editors.get(editor);
    if (existing) { if (initial) existing.restore(initial); return; }
    const kind = editor.querySelector<HTMLSelectElement>('[data-unlock-kind]')!;
    const value = editor.querySelector<HTMLInputElement>('[data-unlock-value]')!;
    const agreed = editor.querySelector<HTMLInputElement>('[data-unlock-agreed]')!;
    const pad = editor.querySelector<HTMLElement>('[data-pattern-pad]')!;
    const readOnly = editor.dataset.readonly === 'true';
    if (readOnly) {
        kind.disabled = true; value.readOnly = true; agreed.disabled = true;
        editor.querySelectorAll<HTMLButtonElement>('[data-pattern-dot], [data-pattern-clear], [data-pattern-undo]').forEach(button => { button.disabled = true; });
    }
    const showButton = editor.querySelector<HTMLButtonElement>('[data-unlock-show]');
    const undoButton = editor.querySelector<HTMLButtonElement>('[data-pattern-undo]');
    const hint = editor.querySelector<HTMLElement>('[data-unlock-hint]');
    let sequence: number[] = [];
    let dragging = false;
    let ignoreClick = false;
    const clearError = (): void => { editor.querySelector<HTMLElement>('[data-unlock-error]')!.hidden = true; };
    editor.addEventListener('input', clearError);
    editor.addEventListener('change', clearError);
    const draw = (): void => {
        clearError();
        editor.querySelectorAll<HTMLElement>('[data-pattern-dot]').forEach((button) => button.setAttribute('aria-pressed', String(sequence.includes(Number(button.dataset.patternDot)))));
        editor.querySelector('[data-pattern-path]')?.setAttribute('points', sequence.map((dot) => `${40 + ((dot - 1) % 3) * 80},${40 + Math.floor((dot - 1) / 3) * 80}`).join(' '));
        editor.querySelector('[data-pattern-status]')!.textContent = sequence.length ? `${sequence.length} dots selected` : 'No dots selected';
        if (undoButton) undoButton.disabled = readOnly || sequence.length === 0;
    };
    const update = (): void => {
        editor.dataset.kind = kind.value;
        editor.querySelector<HTMLElement>('[data-unlock-text]')!.hidden = !['pin', 'password'].includes(kind.value);
        editor.querySelector<HTMLElement>('[data-unlock-pattern]')!.hidden = kind.value !== 'pattern';
        editor.querySelector<HTMLElement>('[data-unlock-consent]')!.hidden = kind.value === 'none';
        editor.querySelector('[data-unlock-text-label]')!.textContent = kind.value === 'pin' ? 'PIN' : 'Password';
        if (hint) hint.hidden = kind.value !== 'pin';
        value.inputMode = kind.value === 'pin' ? 'numeric' : 'text';
        value.maxLength = kind.value === 'pin' ? 64 : 128;
        draw();
    };
    kind.addEventListener('change', () => {
        value.value = '';
        value.type = 'password';
        if (showButton) { showButton.setAttribute('aria-pressed', 'false'); showButton.textContent = 'Show'; }
        sequence = [];
        agreed.checked = false;
        update();
    });
    showButton?.addEventListener('click', () => {
        const revealed = value.type === 'password';
        value.type = revealed ? 'text' : 'password';
        showButton.setAttribute('aria-pressed', String(revealed));
        showButton.textContent = revealed ? 'Hide' : 'Show';
    });
    undoButton?.addEventListener('click', () => { sequence = sequence.slice(0, -1); draw(); });
    editor.querySelector('[data-pattern-clear]')?.addEventListener('click', () => { sequence = []; draw(); });
    const hit = (x: number, y: number): void => {
        const box = pad.getBoundingClientRect();
        const px = (x - box.left) / box.width * 240, py = (y - box.top) / box.height * 240;
        for (let dot = 1; dot <= 9; dot++) if (Math.hypot(px - (40 + ((dot - 1) % 3) * 80), py - (40 + Math.floor((dot - 1) / 3) * 80)) < 32) sequence = appendPattern(sequence, dot);
        draw();
    };
    pad.addEventListener('pointerdown', (event) => {
        if (readOnly || event.button !== 0) return;
        event.preventDefault(); dragging = true; ignoreClick = true;
        pad.setPointerCapture?.(event.pointerId); hit(event.clientX, event.clientY);
    });
    pad.addEventListener('pointermove', (event) => { if (dragging) hit(event.clientX, event.clientY); });
    const finish = (): void => { dragging = false; setTimeout(() => { ignoreClick = false; }, 0); };
    pad.addEventListener('pointerup', finish); pad.addEventListener('pointercancel', finish);
    pad.addEventListener('click', (event) => {
        if (readOnly || ignoreClick) return;
        const dot = Number((event.target as Element).closest<HTMLElement>('[data-pattern-dot]')?.dataset.patternDot);
        if (dot) { sequence = appendPattern(sequence, dot); draw(); }
    });
    const restore = (state: UnlockState): void => { kind.value = state.kind; value.value = state.value; agreed.checked = state.agreed; sequence = state.kind === 'pattern' ? [...state.value].map(Number) : []; update(); };
    editors.set(editor, { snapshot: () => ({ kind: kind.value, value: kind.value === 'pattern' ? sequence.join('') : value.value, agreed: agreed.checked }), restore });
    if (initial) restore(initial); else update();
}
