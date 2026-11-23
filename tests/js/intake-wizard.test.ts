// @vitest-environment jsdom
import { describe, it, expect } from 'vitest';
import { appendPattern, bindUnlockEditor, readUnlockEditor, snapshotUnlockEditor, unlockEditorHtml } from '../../resources/counter/unlock';
import { bindIntakeWizard } from '../../resources/counter/intake-wizard';
import { renderIntake } from '../../resources/counter/views/intake';
import { createInitialState } from '../../resources/counter/types';
import { bindRepairVisit } from '../../resources/counter/customer-lookup';

describe('guided intake and repair visits', () => {
    it('validates each step and keeps the same field values across Previous/Next', () => {
        document.body.innerHTML = renderIntake(createInitialState());
        const form = document.querySelector<HTMLFormElement>('form')!;
        bindUnlockEditor(form); bindIntakeWizard(form, () => {});
        const next = form.querySelector<HTMLButtonElement>('[data-intake-next]')!;
        next.click(); expect(form.dataset.intakeStep).toBe('0');
        expect(form.querySelector('[data-error-for="customer_name"]')?.textContent).toContain('customer name');
        (form.querySelector('[name="customer_name"]') as HTMLInputElement).value = 'Keep this customer';
        next.click(); expect(form.dataset.intakeStep).toBe('1');
        expect(form.querySelector<HTMLElement>('[data-intake-step-panel="0"]')?.hidden).toBe(true);
        form.querySelector<HTMLButtonElement>('[data-intake-prev]')!.click();
        expect((form.querySelector('[name="customer_name"]') as HTMLInputElement).value).toBe('Keep this customer');
        expect(form.querySelectorAll('[data-intake-step-panel]:not([hidden])')).toHaveLength(1);
    });

    it('supports Android intermediate dots, keyboard dot selection and masked PINs without form serialization', () => {
        expect(appendPattern([1], 3)).toEqual([1,2,3]);
        expect(appendPattern([1], 9)).toEqual([1,5,9]);
        expect(appendPattern([1,2,3], 1)).toEqual([1,2,3]);
        document.body.innerHTML = `<form>${unlockEditorHtml()}</form>`;
        const form = document.querySelector<HTMLFormElement>('form')!;
        bindUnlockEditor(form);
        const method = form.querySelector<HTMLSelectElement>('[data-unlock-kind]')!;
        method.value = 'pattern'; method.dispatchEvent(new Event('change'));
        for (const dot of [1,3,9]) form.querySelector<HTMLButtonElement>(`[data-pattern-dot="${dot}"]`)!.click();
        (form.querySelector('[data-unlock-agreed]') as HTMLInputElement).checked = true;
        expect(readUnlockEditor(form)?.unlock_value).toBe('12369');
        expect([...new FormData(form).entries()]).toEqual([]);
        method.value = 'pin'; method.dispatchEvent(new Event('change'));
        const pin = form.querySelector<HTMLInputElement>('[data-unlock-value]')!;
        pin.value = '0123';
        expect(pin.type).toBe('password');
        expect(() => readUnlockEditor(form)).toThrow('customer agreed');
        (form.querySelector('[data-unlock-agreed]') as HTMLInputElement).checked = true;
        expect(readUnlockEditor(form)?.unlock_value).toBe('0123');
        expect(snapshotUnlockEditor(form)?.value).toBe('0123');
    });

    it('opens an existing repair for a status visit without exposing intake selection actions', async () => {
        document.body.innerHTML = '<div id="visit"><input data-visit-search><button data-visit-search-button>Find</button><p data-visit-status></p><div data-visit-results></div></div>';
        const root = document.querySelector<HTMLElement>('#visit')!;
        const opened: string[] = [];
        bindRepairVisit(root, { lookup: async () => ({ customers: [], repairs: [{ id:'repair-1', reference:'RS-000001', customer_id:'customer',device_id:'device',device_summary:'Samsung A15',status_key:'ready',customer:{id:'customer',name:'Returning Customer',phone:null} }] }), open: id => opened.push(id), isCurrent:()=>true,offline:()=>false });
        (root.querySelector('input') as HTMLInputElement).value = 'RS-000001';
        root.querySelector<HTMLButtonElement>('[data-visit-search-button]')!.click();
        await Promise.resolve(); await Promise.resolve();
        expect(root.querySelector('[data-visit-results]')?.textContent).toContain('Samsung A15');
        root.querySelector<HTMLButtonElement>('[data-visit-results] button')!.click();
        expect(opened).toEqual(['repair-1']);
        expect(root.textContent).not.toContain('Reuse device');
    });

    it('clears field errors on edit, targets Step 2 mode for missing device_id, restores focus on catalog close, and jumps via step dots', () => {
        document.body.innerHTML = renderIntake(createInitialState());
        const form = document.querySelector<HTMLFormElement>('form')!;
        bindUnlockEditor(form); bindIntakeWizard(form, () => {});
        const next = form.querySelector<HTMLButtonElement>('[data-intake-next]')!;
        next.click();
        const nameInput = form.querySelector<HTMLInputElement>('[name="customer_name"]')!;
        expect(nameInput.getAttribute('aria-invalid')).toBe('true');
        nameInput.value = 'Ama Mensah';
        nameInput.dispatchEvent(new Event('input', { bubbles: true }));
        expect(nameInput.hasAttribute('aria-invalid')).toBe(false);
        expect(form.querySelector<HTMLElement>('[data-error-for="customer_name"]')?.hidden).toBe(true);

        next.click();
        expect(form.dataset.intakeStep).toBe('1');
        const openCatalog = form.querySelector<HTMLButtonElement>('[data-catalog-open]')!;
        openCatalog.click();
        expect(document.activeElement).toBe(form.querySelector('[data-catalog-search]'));
        form.querySelector<HTMLButtonElement>('[data-catalog-close]')!.click();
        expect(document.activeElement).toBe(openCatalog);

        const existingDevice = form.querySelector<HTMLInputElement>('[data-device-mode][value="existing"]')!;
        existingDevice.checked = true;
        existingDevice.dispatchEvent(new Event('change', { bubbles: true }));
        next.click();
        expect(form.dataset.intakeStep).toBe('1');
        expect(document.activeElement).toBe(form.querySelector('[data-device-mode][value="new"]'));

        form.querySelector<HTMLButtonElement>('[data-step-dot][data-step-target="0"]')!.click();
        expect(form.dataset.intakeStep).toBe('0');
        expect(form.querySelector<HTMLButtonElement>('[data-step-dot][data-step-target="2"]')?.disabled).toBe(true);
    });

    it('preserves pattern on pointercancel, supports undo and Show/Hide aria-pressed, and summarizes phone/unlock in Review', () => {
        document.body.innerHTML = renderIntake(createInitialState());
        const form = document.querySelector<HTMLFormElement>('form')!;
        bindUnlockEditor(form); bindIntakeWizard(form, () => {});
        (form.querySelector('[name="customer_name"]') as HTMLInputElement).value = 'Ama';
        (form.querySelector('[name="customer_phone"]') as HTMLInputElement).value = '0240000001';
        form.querySelector<HTMLButtonElement>('[data-intake-next]')!.click();
        (form.querySelector('[name="device_type"]') as HTMLInputElement).value = 'phone';
        (form.querySelector('[name="device_brand"]') as HTMLInputElement).value = 'TECNO';
        (form.querySelector('[name="device_model"]') as HTMLInputElement).value = 'CAMON 17';
        form.querySelector<HTMLButtonElement>('[data-intake-next]')!.click();
        (form.querySelector('[name="complaint"]') as HTMLTextAreaElement).value = 'No power';
        form.querySelector<HTMLButtonElement>('[data-intake-next]')!.click();

        const method = form.querySelector<HTMLSelectElement>('[data-unlock-kind]')!;
        method.value = 'pin'; method.dispatchEvent(new Event('change'));
        const showBtn = form.querySelector<HTMLButtonElement>('[data-unlock-show]')!;
        expect(showBtn.getAttribute('aria-pressed')).toBe('false');
        showBtn.click();
        expect(showBtn.getAttribute('aria-pressed')).toBe('true');
        expect(form.querySelector<HTMLInputElement>('[data-unlock-value]')?.type).toBe('text');

        method.value = 'pattern'; method.dispatchEvent(new Event('change'));
        for (const dot of [1, 2, 3, 6]) form.querySelector<HTMLButtonElement>(`[data-pattern-dot="${dot}"]`)!.click();
        form.querySelector<HTMLElement>('[data-pattern-pad]')!.dispatchEvent(new Event('pointercancel'));
        expect(form.querySelector('[data-pattern-status]')?.textContent).toBe('4 dots selected');
        form.querySelector<HTMLButtonElement>('[data-pattern-undo]')!.click();
        expect(form.querySelector('[data-pattern-status]')?.textContent).toBe('3 dots selected');
        form.querySelector<HTMLButtonElement>(`[data-pattern-dot="6"]`)!.click();
        (form.querySelector('[data-unlock-agreed]') as HTMLInputElement).checked = true;
        form.querySelector<HTMLButtonElement>('[data-intake-next]')!.click();

        const review = form.querySelector('[data-intake-review]')!.textContent ?? '';
        expect(review).toContain('0240000001');
        expect(review).toContain('PATTERN entered');
        expect(review).not.toContain('1236');
    });
});
