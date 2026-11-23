// @vitest-environment jsdom
import { describe, expect, it, vi } from 'vitest';
import { bindCustomerLookup } from '../../resources/counter/customer-lookup';
import type { IntakeLookup } from '../../resources/counter/api';

function setup(lookup = vi.fn(async (): Promise<IntakeLookup> => ({ customers: [], repairs: [] }))) {
    document.body.innerHTML = `<form><input data-customer-search value="Ama"><button type="button" data-customer-search-button>Find</button><p data-customer-search-status></p><div data-customer-search-results></div><input name="customer_id"><input name="device_id"><input type="radio" data-device-mode name="mode" value="new" checked><input type="radio" data-device-mode name="mode" value="existing"></form>`;
    const form = document.querySelector('form')!;
    const selected = vi.fn();
    const options = { lookup, isCurrent: () => true, selected, offline: () => false };
    bindCustomerLookup(form, options);
    const search = async () => { form.querySelector<HTMLButtonElement>('button')!.click(); await vi.waitFor(() => expect(form.querySelector('button')!.disabled).toBe(false)); };
    return { form, options, search, selected };
}

describe('returning customer lookup', () => {
    it('selects the exact customer and device from a previous repair without interpreting names as HTML', async () => {
        const customer = { id: 'c1', name: '<img src=x onerror=alert(1)>', phone: null };
        const lookup = vi.fn(async () => ({ customers: [customer], repairs: [{ id: 'r1', reference: 'RS-1', customer_id: 'c1', device_id: 'd1', customer }] }));
        const { form, search, selected } = setup(lookup);
        await search();
        expect(form.querySelector('img')).toBeNull();
        form.querySelectorAll<HTMLButtonElement>('[data-customer-search-results] button')[1]!.click();
        expect((form.elements.namedItem('customer_id') as HTMLInputElement).value).toBe('c1');
        expect((form.elements.namedItem('device_id') as HTMLInputElement).value).toBe('d1');
        expect(form.querySelector<HTMLInputElement>('[value="existing"]')!.checked).toBe(true);
        expect(selected).toHaveBeenCalledOnce();
    });
    it('avoids requests offline and for short terms', async () => {
        const { form, options, search } = setup();
        options.offline = () => true;
        await search();
        expect(options.lookup).not.toHaveBeenCalled();
        options.offline = () => false;
        form.querySelector<HTMLInputElement>('[data-customer-search]')!.value = 'a';
        await search();
        expect(options.lookup).not.toHaveBeenCalled();
    });
    it('ignores a response after navigation', async () => {
        let resolve!: (value: IntakeLookup) => void;
        const { form, options } = setup(vi.fn(() => new Promise<IntakeLookup>((done) => { resolve = done; })));
        form.querySelector<HTMLButtonElement>('button')!.click();
        options.isCurrent = () => false;
        resolve({ customers: [{ id: 'c1', name: 'Private customer', phone: null }], repairs: [] });
        await new Promise((done) => setTimeout(done, 0));
        expect(form.textContent).not.toContain('Private customer');
    });
    it('shows a retryable error without clearing intake fields', async () => {
        const { form, search } = setup(vi.fn(async () => { throw new Error('offline'); }));
        (form.elements.namedItem('customer_id') as HTMLInputElement).value = 'keep-me';
        await search();
        expect(form.textContent).toContain('Search could not load');
        expect((form.elements.namedItem('customer_id') as HTMLInputElement).value).toBe('keep-me');
    });
    it('clears a previous device when choosing a customer for a new device', async () => {
        const customer = { id: 'c2', name: 'Ama', phone: '+233240000001' };
        const { form, search } = setup(vi.fn(async () => ({ customers: [customer], repairs: [] })));
        (form.elements.namedItem('device_id') as HTMLInputElement).value = 'old-device';
        form.querySelector<HTMLInputElement>('[value="existing"]')!.checked = true;
        await search();
        form.querySelector<HTMLButtonElement>('[data-customer-search-results] button')!.click();
        expect((form.elements.namedItem('device_id') as HTMLInputElement).value).toBe('');
        expect(form.querySelector<HTMLInputElement>('[value="new"]')!.checked).toBe(true);
    });
    it('ignores results when the operator edits the search term in flight', async () => {
        let resolve!: (value: IntakeLookup) => void;
        const { form } = setup(vi.fn(() => new Promise<IntakeLookup>((done) => { resolve = done; })));
        form.querySelector<HTMLButtonElement>('button')!.click();
        const input = form.querySelector<HTMLInputElement>('[data-customer-search]')!;
        input.value = 'Different';
        input.dispatchEvent(new Event('input'));
        resolve({ customers: [{ id: 'c1', name: 'Stale result', phone: null }], repairs: [] });
        await new Promise((done) => setTimeout(done, 0));
        expect(form.textContent).not.toContain('Stale result');
        expect(form.querySelector<HTMLButtonElement>('button')!.disabled).toBe(false);
    });

    it('clears previously selected customer_id and device_id when editing the search term', async () => {
        const customer = { id: 'c1', name: 'Ama', phone: null };
        const lookup = vi.fn(async () => ({ customers: [], repairs: [{ id: 'r1', reference: 'RS-1', customer_id: 'c1', device_id: 'd1', customer }] }));
        const { form, search } = setup(lookup);
        await search();
        form.querySelector<HTMLButtonElement>('[data-customer-search-results] button')!.click();
        expect((form.elements.namedItem('customer_id') as HTMLInputElement).value).toBe('c1');
        expect((form.elements.namedItem('device_id') as HTMLInputElement).value).toBe('d1');

        const input = form.querySelector<HTMLInputElement>('[data-customer-search]')!;
        input.value = 'Kwame';
        input.dispatchEvent(new Event('input'));

        expect((form.elements.namedItem('customer_id') as HTMLInputElement).value).toBe('');
        expect((form.elements.namedItem('device_id') as HTMLInputElement).value).toBe('');
    });
});
