import { readUnlockEditor, snapshotUnlockEditor } from './unlock';

const labels = ['Customer', 'Device', 'Fault', 'Unlock', 'Review'];

function clearStepErrors(form: HTMLFormElement, panel?: Element | null): void {
    const scope = panel ?? form;
    scope.querySelectorAll<HTMLElement>('[data-error-for]').forEach((node) => {
        node.textContent = '';
        node.hidden = true;
    });
    scope.querySelectorAll<HTMLElement>('[data-intake-field]').forEach((input) => {
        input.removeAttribute('aria-invalid');
    });
}

export function showIntakeStep(form: HTMLFormElement, step: number, focus = true): void {
    step = Math.max(0, Math.min(4, step)); form.dataset.intakeStep = String(step);
    form.querySelectorAll<HTMLElement>('[data-intake-step-panel]').forEach((panel) => { panel.hidden = Number(panel.dataset.intakeStepPanel) !== step; });
    form.querySelectorAll<HTMLElement>('[data-step-label]').forEach((element) => { element.textContent = `Step ${step + 1} of 5 · ${labels[step]}`; });
    form.querySelectorAll<HTMLButtonElement>('[data-step-dot]').forEach((element, i) => {
        element.classList.toggle('is-current', i === step);
        element.classList.toggle('is-complete', i < step);
        element.disabled = i > step;
        if (i === step) element.setAttribute('aria-current', 'step');
        else element.removeAttribute('aria-current');
    });
    form.querySelector<HTMLButtonElement>('[data-intake-prev]')!.disabled = step === 0;
    form.querySelector<HTMLElement>('[data-intake-next]')!.hidden = step === 4;
    form.querySelector<HTMLElement>('[data-intake-submit]')!.hidden = step !== 4;
    if (step === 4) {
        const data = new FormData(form);
        const text = (field: string): string => String(data.get(field) ?? '').trim();
        const summary = form.querySelector<HTMLElement>('[data-intake-review]')!;
        summary.replaceChildren();
        const customerLabel = text('customer_mode') === 'new'
            ? text('customer_name')
            : form.dataset.selectedCustomer || 'Returning customer';
        const deviceLabel = text('device_mode') === 'new'
            ? `${text('device_brand')} ${text('device_model')}`.trim()
            : form.querySelector('[data-existing-device-label]')?.textContent ?? 'Previously repaired device';
        const entries: Array<[string, string]> = [
            ['Customer', customerLabel],
            ['Device', deviceLabel],
            ['Fault', text('complaint')],
            ['Condition', text('condition_note') || 'Not recorded'],
        ];
        if (text('customer_mode') === 'new') {
            entries.splice(1, 0, ['Phone', text('customer_phone') || 'Not provided']);
        }
        if (text('device_mode') === 'new' && text('device_model_code')) {
            const deviceIdx = entries.findIndex(([label]) => label === 'Device');
            entries.splice(deviceIdx + 1, 0, ['Model code', text('device_model_code')]);
        }
        if (text('device_mode') === 'new' && text('device_lock_state') && text('device_lock_state') !== 'unknown') {
            const faultIdx = entries.findIndex(([label]) => label === 'Fault');
            entries.splice(faultIdx, 0, ['Lock state', text('device_lock_state')]);
        }
        const unlock = snapshotUnlockEditor(form);
        if (unlock && unlock.kind !== 'none') {
            entries.push(['Unlock details', `${unlock.kind.toUpperCase()} entered (encrypted on save)`]);
        }
        for (const [label, value] of entries) { const item = document.createElement('div'); const title = document.createElement('dt'); title.textContent = label; const content = document.createElement('dd'); content.textContent = value; item.append(title, content); summary.append(item); }
    }
    if (focus) form.querySelector<HTMLElement>(`[data-intake-step-panel="${step}"] h2`)?.focus({ preventScroll: true });
    form.querySelector<HTMLElement>('[data-wizard-content]')?.scrollTo?.(0, 0);
}

export function validateStep(form: HTMLFormElement, step: number): boolean {
    const panel = form.querySelector<HTMLElement>(`[data-intake-step-panel="${step}"]`);
    clearStepErrors(form, panel);
    const value = (name: string): string => (form.elements.namedItem(name) as HTMLInputElement | null)?.value.trim() ?? '';
    const checked = (name: string): string => form.querySelector<HTMLInputElement>(`[name="${name}"]:checked`)?.value ?? '';
    let field = '', message = '';
    if (step === 0) {
        if (checked('customer_mode') === 'new' && !value('customer_name')) { field = 'customer_name'; message = 'Enter the customer name.'; }
        if (checked('customer_mode') === 'existing' && !value('customer_id')) { field = 'customer_id'; message = 'Find and select the returning customer.'; }
    }
    if (step === 1) {
        if (checked('device_mode') === 'new') for (const name of ['device_type', 'device_brand', 'device_model']) { if (!value(name) && !field) { field = name; message = 'Complete the device type, brand and model.'; } }
        else if (!value('device_id')) { field = 'device_id'; message = 'Select a previous device from customer search, or choose New device.'; }
    }
    if (step === 2 && !value('complaint')) { field = 'complaint'; message = 'Describe the fault.'; }
    if (step === 3) {
        try { readUnlockEditor(form); } catch (error) { const target = form.querySelector<HTMLElement>('[data-unlock-error]')!; target.hidden = false; target.textContent = (error as Error).message; return false; }
    }
    if (!field) return true;
    if (step === 1) closeCatalog(form, false);
    const error = form.querySelector<HTMLElement>(`[data-error-for="${field}"]`);
    if (error) { error.textContent = message; error.hidden = false; }
    const input = form.querySelector<HTMLElement>(`[data-intake-field="${field}"]`);
    input?.setAttribute('aria-invalid', 'true');
    if (input?.getAttribute('type') === 'hidden') {
        const fallback = field === 'device_id'
            ? form.querySelector<HTMLElement>('[data-device-mode][value="new"]')
            : form.querySelector<HTMLElement>('[data-customer-search]');
        fallback?.focus();
    } else {
        input?.focus();
    }
    return false;
}

export function bindIntakeWizard(form: HTMLFormElement, changed: () => void): void {
    form.querySelector('[data-intake-next]')?.addEventListener('click', () => {
        const step = Number(form.dataset.intakeStep ?? 0);
        if (validateStep(form, step)) { showIntakeStep(form, step + 1); changed(); }
    });
    form.querySelector('[data-intake-prev]')?.addEventListener('click', () => { showIntakeStep(form, Number(form.dataset.intakeStep ?? 0) - 1); changed(); });
    form.querySelectorAll<HTMLButtonElement>('[data-step-dot]').forEach((dot) => {
        dot.addEventListener('click', () => {
            const target = Number(dot.dataset.stepTarget ?? -1);
            const current = Number(form.dataset.intakeStep ?? 0);
            if (target >= 0 && target < current) {
                showIntakeStep(form, target);
                changed();
            }
        });
    });
    const clearFieldError = (target: EventTarget | null): void => {
        if (!(target instanceof HTMLElement)) return;
        const name = target.dataset.intakeField;
        if (!name) return;
        target.removeAttribute('aria-invalid');
        const err = form.querySelector<HTMLElement>(`[data-error-for="${name}"]`);
        if (err) { err.textContent = ''; err.hidden = true; }
    };
    form.addEventListener('input', (event) => clearFieldError(event.target));
    form.addEventListener('change', (event) => {
        clearFieldError(event.target);
        if (event.target instanceof HTMLElement && event.target.matches('[data-customer-mode], [data-device-mode]')) {
            clearStepErrors(form, event.target.closest('[data-intake-step-panel]'));
        }
    });
    form.querySelector('[data-catalog-open]')?.addEventListener('click', () => {
        form.dataset.catalogView = 'open';
        form.querySelector<HTMLElement>('[data-catalog-picker]')!.hidden = false;
        form.querySelector<HTMLElement>('[data-device-fields]')!.hidden = true;
        form.querySelector<HTMLElement>('[data-catalog-search]')?.focus();
    });
    form.querySelector('[data-catalog-close]')?.addEventListener('click', () => closeCatalog(form));
    form.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target instanceof HTMLInputElement && !event.target.matches('[data-catalog-search], [data-customer-search], [data-device-search]') && Number(form.dataset.intakeStep ?? 0) < 4) {
            event.preventDefault(); form.querySelector<HTMLButtonElement>('[data-intake-next]')?.click();
        }
    });
    showIntakeStep(form, Number(form.dataset.intakeStep ?? 0), false);
}
export function closeCatalog(form: HTMLFormElement, restoreFocus = true): void {
    const picker = form.querySelector<HTMLElement>('[data-catalog-picker]');
    const wasInside = picker ? picker.contains(document.activeElement) : false;
    delete form.dataset.catalogView;
    if (picker) picker.hidden = true;
    form.querySelector<HTMLElement>('[data-device-fields]')!.hidden = false;
    if (restoreFocus && wasInside) {
        form.querySelector<HTMLElement>('[data-catalog-open]')?.focus();
    }
}
