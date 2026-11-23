import type { IntakeLookup } from './api';

interface LookupOptions {
    lookup(term: string): Promise<IntakeLookup>;
    isCurrent(): boolean;
    selected(): void;
    offline(): boolean;
}

/** Results live only in the current form; never persist customer search responses. */
export function bindCustomerLookup(form: HTMLFormElement, options: LookupOptions): void {
    const input = form.querySelector<HTMLInputElement>('[data-customer-search]');
    const button = form.querySelector<HTMLButtonElement>('[data-customer-search-button]');
    const status = form.querySelector<HTMLElement>('[data-customer-search-status]');
    const results = form.querySelector<HTMLElement>('[data-customer-search-results]');
    if (!input || !button || !status || !results) return;
    let request = 0;
    const setValue = (name: string, value: string): void => {
        const field = form.elements.namedItem(name);
        if (field instanceof HTMLInputElement) field.value = value;
    };
    const choose = (customerId: string, deviceId: string | null, label: string): void => {
        setValue('customer_id', customerId);
        setValue('device_id', deviceId ?? '');
        const mode = form.querySelector<HTMLInputElement>(`[data-device-mode][value="${deviceId ? 'existing' : 'new'}"]`);
        if (mode) mode.checked = true;
        results.replaceChildren();
        form.dataset.selectedCustomer = label;
        status.textContent = deviceId
            ? `Selected ${label}. Step 2 is set to reuse that device.`
            : `Selected ${label}.`;
        const deviceLabel = form.querySelector<HTMLElement>('[data-existing-device-label]');
        if (deviceLabel && deviceId) deviceLabel.textContent = label;
        options.selected();
    };
    const add = (label: string, select: () => void): void => {
        const choice = document.createElement('button');
        choice.type = 'button';
        choice.className = 'block min-h-11 w-full break-words rounded-md border border-stone-300 bg-white px-3 py-3 text-left text-sm hover:bg-teal-50 focus-visible:ring-2 focus-visible:ring-teal-600';
        choice.textContent = label;
        choice.addEventListener('click', select);
        results.append(choice);
    };
    const invalidate = (): void => {
        request++;
        setValue('customer_id', '');
        setValue('device_id', '');
        delete form.dataset.selectedCustomer;
        const deviceLabel = form.querySelector<HTMLElement>('[data-existing-device-label]');
        if (deviceLabel) deviceLabel.textContent = 'Previous device selected from the customer’s repair history.';
        results.replaceChildren();
        status.textContent = 'Choose Find customer to search.';
        button.disabled = false;
    };
    input.addEventListener('input', invalidate);
    form.querySelectorAll<HTMLInputElement>('[data-customer-mode]').forEach((mode) => mode.addEventListener('change', invalidate));
    const search = async (): Promise<void> => {
        const current = ++request;
        button.disabled = false;
        results.replaceChildren();
        const term = input.value.trim();
        if (options.offline()) {
            status.textContent = 'Reconnect to find a returning customer. New customers can still be saved offline.';
            return;
        }
        if ([...term].length < 2) {
            status.textContent = 'Enter at least 2 characters or a full phone number.';
            input.focus();
            return;
        }
        button.disabled = true;
        status.textContent = 'Finding customers…';
        try {
            const matches = await options.lookup(term);
            if (current !== request || !options.isCurrent()) return;
            status.textContent = matches.customers.length + matches.repairs.length === 0
                ? 'No matches in your authorized records. Try another name or add a new customer.'
                : 'Choose a customer for a new device, or a previous repair to reuse its device.';
            for (const customer of matches.customers) {
                const label = `${customer.name}${customer.phone ? ` · ${customer.phone}` : ''} · New device`;
                add(label, () => choose(customer.id, null, customer.name));
            }
            for (const repair of matches.repairs) {
                if (!repair.customer || !repair.customer_id || !repair.device_id) continue;
                const customerId = repair.customer_id, deviceId = repair.device_id;
                const label = `${repair.reference} · ${repair.customer.name} · ${repair.device_summary ?? 'Previous device'} · Reuse device for a new repair`;
                add(label, () => choose(customerId, deviceId, label));
            }
        } catch {
            if (current === request && options.isCurrent()) status.textContent = 'Search could not load. Check your connection and try again.';
        } finally {
            if (current === request && options.isCurrent()) button.disabled = false;
        }
    };
    button.addEventListener('click', () => { void search(); });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') { event.preventDefault(); void search(); }
    });
}

/** A status-check visit opens a real job; it never copies IDs into a new intake. */
export function bindRepairVisit(root: HTMLElement, options: { lookup(term: string): Promise<IntakeLookup>; open(id: string): void; isCurrent(): boolean; offline(): boolean; statusLabel?(key: string): string }): void {
    const input = root.querySelector<HTMLInputElement>('[data-visit-search]');
    const button = root.querySelector<HTMLButtonElement>('[data-visit-search-button]');
    const status = root.querySelector<HTMLElement>('[data-visit-status]');
    const results = root.querySelector<HTMLElement>('[data-visit-results]');
    if (!input || !button || !status || !results) return;
    let generation = 0;
    const search = async (): Promise<void> => {
        const current = ++generation; results.replaceChildren();
        if (options.offline()) { status.textContent = 'Reconnect to search all repairs. Check the saved queue for the last known status.'; return; }
        let term = input.value.trim();
        if ((root.hasAttribute('data-technician-lookup') && /^\d{1,9}$/.test(term)) || /^RS[\s-]*\d{1,9}$/i.test(term)) term = `RS-${term.replace(/^RS[\s-]*/i, '').padStart(6, '0')}`;
        if (term.length < 2) { status.textContent = 'Enter a reference, name or full phone number.'; input.focus(); return; }
        button.disabled = true; status.textContent = 'Finding repairs…';
        try {
            const data = await options.lookup(term);
            if (current !== generation || !options.isCurrent()) return;
            if (root.hasAttribute('data-technician-lookup') && data.repairs.length === 1) {
                options.open(data.repairs[0].id);
                return;
            }
            status.textContent = data.repairs.length
                ? `${data.repairs.length} matching ${data.repairs.length === 1 ? 'repair' : 'repairs'}. Choose one to open.`
                : 'No matching repairs in this branch. Check the reference or branch.';
            for (const repair of data.repairs) {
                const choice = document.createElement('button'); choice.type = 'button'; choice.className = 'lookup-choice';
                const ref = document.createElement('span'); ref.className = 'lookup-choice-ref'; ref.textContent = repair.reference;
                const title = document.createElement('span'); title.className = 'lookup-choice-title';
                title.textContent = [repair.customer?.name, repair.device_summary ?? 'Device'].filter(Boolean).join(' · ');
                const meta = document.createElement('span'); meta.className = 'lookup-choice-meta';
                meta.textContent = options.statusLabel?.(repair.status_key ?? '') ?? (repair.status_key ?? '').replaceAll('_', ' ');
                choice.append(ref, document.createTextNode(' · '), title, document.createTextNode(' · '), meta);
                choice.addEventListener('click', () => options.open(repair.id)); results.append(choice);
            }
        } catch { if (current === generation && options.isCurrent()) status.textContent = 'Could not search. Check the connection and try again.'; }
        finally { if (current === generation && options.isCurrent()) button.disabled = false; }
    };
    const visitForm = root.querySelector<HTMLFormElement>('[data-visit-form]');
    visitForm?.addEventListener('submit', (event) => { event.preventDefault(); void search(); });
    input.addEventListener('input', () => { generation++; results.replaceChildren(); status.textContent = ''; button.disabled = false; });
    input.addEventListener('keydown', (event) => { if (event.key === 'Enter' && !visitForm) { event.preventDefault(); void search(); } });
    if (!visitForm || button.type !== 'submit') button.addEventListener('click', () => { void search(); });
}
