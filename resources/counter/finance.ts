import { CounterApiError } from './api';

interface Quote {
    id: string;
    revision: number;
    amount: number;
    scope: string;
    state: 'pending' | 'accepted' | 'declined' | 'superseded';
    decided_at: string | null;
    response_note: string | null;
    source: 'customer' | 'staff';
}

interface Payment {
    id: string;
    amount: number;
    method: 'cash' | 'momo';
    created_at: string;
    reverses_id: string | null;
}

interface QuoteSms {
    body: string;
    enabled: boolean;
    eligible: boolean;
    state: string | null;
    reason: string | null;
    error?: string | null;
}

interface RepairFinance {
    quote: Quote | null;
    closed: boolean;
    approved: number | null;
    received: number;
    outstanding: number | null;
    credit: number;
    payments: Payment[];
    link: string | null;
    sms: QuoteSms | null;
    can_reverse: boolean;
}

interface BranchFinance {
    received: number;
    outstanding: number;
    responses: Array<{
        id: string;
        repair_id: string;
        reference: string;
        device: string;
        revision: number;
        state: 'accepted' | 'declined';
        decided_at: string;
        source: 'customer' | 'staff';
    }>;
}

export type FinanceResponse = RepairFinance | BranchFinance;

interface PanelOptions {
    repairId?: string;
    offline: boolean;
    request: (data?: Record<string, unknown>) => Promise<FinanceResponse>;
    onPublished: () => void;
    onQuoteState: (label: string, state?: string) => void;
    onOpenRepair: (id: string) => void;
}

const formatter = new Intl.NumberFormat('en-GH', { style: 'currency', currency: 'GHS', currencyDisplay: 'code' });
const money = (value: number): string => formatter.format(value / 100);
const escapeHtml = (value: string): string => value.replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
}[char] ?? char));

function minorUnits(value: string): number | null {
    if (!/^\d{1,7}(?:\.\d{1,2})?$/.test(value)) return null;
    const [whole, fraction = ''] = value.split('.');
    const amount = Number(whole) * 100 + Number(fraction.padEnd(2, '0'));
    return amount <= 100000000 ? amount : null;
}

function metrics(data?: FinanceResponse): string {
    const outstanding = data?.outstanding;
    const credit = data && 'credit' in data ? data.credit : 0;
    return `<div class="finance-metrics">
        <div><span>Outstanding payments</span><strong data-finance-outstanding>${outstanding == null ? '—' : money(outstanding)}</strong>${credit > 0 ? `<small class="text-xs font-medium text-teal-800">Credit ${money(credit)}</small>` : ''}</div>
        <div><span>Total payments received</span><strong data-finance-received>${data ? money(data.received) : '—'}</strong></div>
    </div>`;
}

function quoteSummaryLabel(data: RepairFinance): string {
    const quote = data.quote;
    if (!quote) {
        return data.received > 0 ? `No quote yet · ${money(data.received)} paid` : 'No quote yet';
    }
    const status = quote.state === 'pending'
        ? (data.closed ? 'Closed after collection' : 'Awaiting response')
        : decisionLabel(quote.state, quote.source);
    let balance = '';
    if (data.approved !== null && data.outstanding !== null) {
        if (data.outstanding > 0) balance = ` · ${money(data.outstanding)} due`;
        else if (data.credit > 0) balance = ` · ${money(data.credit)} credit`;
        else if (quote.state === 'accepted') balance = ' · Paid';
        else balance = ' · Approved paid';
    }
    return `${money(quote.amount)} · ${status}${balance}`;
}

function decisionLabel(state: string, source: string): string {
    const who = source === 'customer' ? 'Customer' : 'Staff recorded';
    return state === 'declined' ? `${who} declined` : `${who} accepted`;
}

function localDate(value: string): string {
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? '' : date.toLocaleString(undefined, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
}

function recentResponses(data: BranchFinance, open: boolean): string {
    const responses = data.responses ?? [];
    const latest = responses[0];
    if (!latest) return '';
    return `<details class="finance-responses"${open ? ' open' : ''}>
        <summary>Quote responses · ${decisionLabel(latest.state, latest.source)} · ${escapeHtml(latest.reference)}</summary>
        <ul>${responses.map(item => `<li><button type="button" data-response-repair="${escapeHtml(item.repair_id)}">
            <span><strong>${escapeHtml(item.reference)}</strong> · ${escapeHtml(item.device)}</span>
            <small>${decisionLabel(item.state, item.source)} · Quote ${item.revision} · ${escapeHtml(localDate(item.decided_at))}</small>
        </button></li>`).join('')}</ul>
    </details>`;
}

function smsStatus(sms: QuoteSms): string {
    if (sms.state === 'suppressed') {
        if (sms.reason === 'delivery_disabled') return 'Test recorded. SMS delivery is disabled.';
        if (sms.reason === 'status_changed') return 'SMS skipped because the quote or repair changed.';
        if (sms.reason === 'recipient_changed') return 'SMS skipped because the contact number changed.';
        return 'SMS was skipped. Check the current repair and its contact settings.';
    }
    if (sms.state === 'delivered') return 'Delivered';
    if (sms.state === 'sending') return 'Sending to the SMS provider';
    if (sms.state === 'retry_wait') return 'Delivery will retry automatically';
    if (sms.state === 'accepted') return 'Accepted by SMS provider';
    if (sms.state === 'failed') return sms.error ? `Delivery failed: ${sms.error}` : 'Delivery failed';
    if (sms.state === 'ambiguous') return 'Delivery could not be confirmed';
    if (sms.state) return 'Queued for delivery';
    if (!sms.enabled) return 'SMS is disabled. You can test the send action and copy the message.';
    if (!sms.eligible) return 'SMS requires an opted-in number. You can copy the message.';
    return 'Ready to send to the repair’s SMS contact.';
}

function quoteSection(data: RepairFinance): string {
    const quote = data.quote;
    const canShare = data.link && data.sms;
    const sms = data.sms;
    const sendAvailable = sms && (!sms.state || (sms.enabled && sms.eligible && (
        sms.state === 'failed'
        || (sms.state === 'suppressed' && ['delivery_disabled', 'quote_sms_no_consent_or_number'].includes(sms.reason ?? ''))
    )));
    const status = quote?.state === 'pending' ? (data.closed ? 'Closed after collection' : 'Awaiting response')
        : quote ? decisionLabel(quote.state, quote.source) : '';
    return `<section class="finance-section" data-finance-part="quote">
        <h3>Customer quote</h3>
        ${quote ? `<p class="finance-quote-current"><strong>${money(quote.amount)}</strong> <span>Revision ${quote.revision} · ${status}</span></p>
            <p class="finance-quote-scope">${escapeHtml(quote.scope)}</p>` : '<p>No quote has been published yet.</p>'}
        ${quote?.state === 'pending' && data.approved !== null ? `<p class="text-xs text-stone-600">Earlier approved total ${money(data.approved)} stays active until Revision ${quote.revision} is accepted.</p>` : ''}
        ${quote?.decided_at ? `<p class="finance-feedback" data-feedback-state="${quote.state}">${status} · ${escapeHtml(localDate(quote.decided_at))}${quote.response_note ? `<br>${escapeHtml(quote.response_note)}` : ''}</p>` : ''}
        ${data.closed ? '<p>This device has been collected. Quote changes are closed.</p>' : `<details data-finance-details="quote"${quote ? '' : ' open'}>
            <summary>${quote ? 'Revise quote' : 'Create quote'}</summary>
            ${quote?.state === 'accepted' ? `<p class="mx-3 mb-2 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-950">This quote is already accepted (${money(quote.amount)}). Publishing a revision sends a new quote for approval while ${money(data.approved ?? quote.amount)} remains the approved total until accepted.</p>` : ''}
            <form data-finance-form="quote">
                <label>Price in GHS<input name="amount" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" placeholder="0.00" ${quote ? `value="${(quote.amount / 100).toFixed(2)}"` : ''} required></label>
                <label>Work included and reason for any price change<textarea name="scope" maxlength="500" rows="3" required placeholder="Describe the repair for the customer (up to 500 characters)">${quote ? escapeHtml(quote.scope) : ''}</textarea></label>
                <div class="finance-buttons"><button type="submit" class="primary-action">Publish quote</button><button type="reset" class="secondary-action">Reset entry</button></div>
            </form>
        </details>`}
        ${!data.closed && quote?.state === 'pending' ? `<details data-finance-details="decision">
            <summary>Record customer response</summary>
            <form data-finance-form="decision">
                <p class="text-xs text-stone-600">Quote Revision ${quote.revision} · ${money(quote.amount)}</p>
                <label>Response<select name="decision"><option value="accepted">Accepted</option><option value="declined">Declined</option></select></label>
                <label class="finance-check"><input type="checkbox" name="confirmed" required> Customer confirmed this exact quote by phone or in person.</label>
                <button type="submit" class="secondary-action">Save response</button>
            </form>
        </details>` : ''}
        ${quote && !data.link ? '<p>The quote link is unavailable. Ask a shop owner to restore tracking, then publish a new quote link.</p>' : ''}
        ${canShare ? `<details class="finance-message" data-finance-details="message"${quote?.state === 'pending' && !data.closed ? ' open' : ''}>
            <summary>Share quote and SMS</summary>
                        <textarea readonly rows="3" aria-label="Quote SMS preview" data-finance-message>${escapeHtml(data.sms!.body)}</textarea>
            <p>${smsStatus(data.sms!)}</p>
            <div class="finance-buttons">
                ${!data.closed && quote?.state === 'pending' && sendAvailable ? `<button type="button" data-finance-action="sms" class="primary-action">${data.sms!.enabled ? 'Send quote SMS' : 'Test send quote SMS'}</button>` : ''}
                <button type="button" data-finance-action="copy" class="secondary-action">Copy message</button>
                <a href="${escapeHtml(data.link!)}" rel="noopener noreferrer" target="_blank" class="secondary-action">Open quote page</a>
            </div>
        </details>` : ''}
    </section>`;
}

function paymentSection(data: RepairFinance): string {
    const reversed = new Set(data.payments.map(payment => payment.reverses_id).filter(Boolean));
    return `<section class="finance-section" data-finance-part="payment">
        <h3>Payments</h3>
        ${data.approved === null ? '<p>Record a deposit now. The outstanding balance is calculated after quote approval.</p>' : `<p>Approved price ${money(data.approved)}${data.credit ? ` · Customer credit ${money(data.credit)}` : ''}</p>`}
        <details data-finance-details="payment">
            <summary>Record a payment</summary>
            <form data-finance-form="payment">
                <label>Amount received in GHS<input name="amount" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" placeholder="0.00" required></label>
                <label>Payment method<select name="method"><option value="cash">Cash</option><option value="momo">Mobile Money</option></select></label>
                <label data-momo-reference hidden>Merchant transaction reference (4–60 letters, numbers, or -)<input name="reference" disabled maxlength="60" pattern="[A-Za-z0-9\\-]{4,60}" placeholder="e.g. TXN-12345"></label>
                <label class="finance-check"><input type="checkbox" name="verified" required> I received the cash or confirmed the payment in the shop’s Mobile Money account.</label>
                <div class="finance-buttons"><button type="submit" class="primary-action">Record payment</button><button type="reset" class="secondary-action">Reset entry</button></div>
            </form>
        </details>
        ${data.payments.length ? `<ul class="finance-receipts">${data.payments.map(payment => {
            const methodLabel = payment.method === 'cash' ? 'Cash' : 'Mobile Money';
            const when = localDate(payment.created_at);
            const receiptSummary = `${money(payment.amount)} (${methodLabel}${when ? ` · ${when}` : ''})`;
            return `<li><div><strong>${money(payment.amount)}</strong><span>${payment.reverses_id ? `Reversal · ${methodLabel}` : methodLabel}${reversed.has(payment.id) ? ' · Reversed' : ''} · ${escapeHtml(when)}</span></div>${data.can_reverse && payment.amount > 0 && !reversed.has(payment.id) ? `<button type="button" class="secondary-action" data-finance-action="reverse" data-receipt="${payment.id}" data-receipt-label="${escapeHtml(receiptSummary)}">Reverse</button>` : ''}</li>`;
        }).join('')}</ul>` : ''}
    </section>`;
}

export function attachFinancePanel(panel: HTMLElement, options: PanelOptions): void {
    let snapshot: RepairFinance | null = null;
    let busy = false;
    let reading = false;
    let requestGeneration = 0;
    let rendered: string | undefined;
    let retry: { signature: string; id: string } | null = null;

    function syncMomoField(select: HTMLSelectElement): void {
        const field = select.form?.querySelector<HTMLElement>('[data-momo-reference]');
        const input = field?.querySelector('input');
        if (field && input) {
            field.hidden = select.value !== 'momo';
            input.required = !field.hidden;
            input.disabled = field.hidden;
        }
    }

    function show(message = '', preserveDetails = false): void {
        const openDetails = preserveDetails
            ? Array.from(panel.querySelectorAll<HTMLDetailsElement>('details[data-finance-details][open]'))
                .map(el => el.dataset.financeDetails)
                .filter((name): name is string => Boolean(name))
            : [];
        panel.innerHTML = options.repairId
            ? `<header class="finance-panel-heading"><h2>Quotes and payments</h2><button type="button" class="secondary-action" data-finance-action="reload">${snapshot ? 'Refresh' : 'Load quotes and payments'}</button></header>
                <p role="status" aria-live="polite" data-finance-status>${escapeHtml(message)}</p>
                ${snapshot ? `${metrics(snapshot)}<div class="finance-columns">${quoteSection(snapshot)}${paymentSection(snapshot)}</div>` : ''}`
            : `${metrics(snapshot ?? undefined)}<p role="status" aria-live="polite" data-finance-status>${escapeHtml(message)}</p>`;
        for (const name of openDetails) {
            const details = panel.querySelector<HTMLDetailsElement>(`details[data-finance-details="${name}"]`);
            if (details) details.open = true;
        }
    }

    function report(message: string): void {
        const status = panel.querySelector<HTMLElement>('[data-finance-status]');
        if (status) status.textContent = message;
    }

    async function run(data?: Record<string, unknown>, passive = false, force = false): Promise<void> {
        if (busy || (options.offline && !force) || (!data && reading)) return;
        if (!navigator.onLine) {
            report('Reconnect to refresh or save finance details.');
            return;
        }
        const exclusive = !passive || Boolean(data);
        if (exclusive) busy = true;
        else reading = true;
        // An explicit save takes precedence over any older background snapshot.
        const generation = ++requestGeneration;
        const activeRequest = exclusive;
        const buttons = activeRequest ? Array.from(panel.querySelectorAll<HTMLButtonElement>('button:not(:disabled)')) : [];
        if (activeRequest) {
            panel.setAttribute('aria-busy', 'true');
            buttons.forEach(button => { button.disabled = true; });
            report(data ? 'Saving…' : 'Checking for updates…');
        }
        try {
            const response = await options.request(data);
            if (!panel.isConnected || generation !== requestGeneration) return;
            const serialized = JSON.stringify(response);

            if ('quote' in response) {
                const quote = response.quote;
                options.onQuoteState(quoteSummaryLabel(response), quote?.state);
                if (data?.action === 'quote') options.onPublished();
                if (!data && serialized === rendered) {
                    if (!passive || panel.dataset.financeError) report('');
                    delete panel.dataset.financeError;
                    delete panel.dataset.financeStale;
                    return;
                }
                if (!data && panel.querySelector('form[data-dirty="true"]')) {
                    panel.dataset.financeStale = 'true';
                    report('New finance information is available. Your entry is still here. Use Reset entry to refresh, or save your entry when ready.');
                    return;
                }
                const previous = snapshot?.quote;
                snapshot = response;
                delete panel.dataset.financeStale;
                if (data) retry = null;
                const changed = quote?.id === previous?.id && quote?.state !== previous?.state && quote?.decided_at;
                const label = data?.action === 'quote' ? 'Quote published. Share the customer link or use the SMS action.'
                    : data?.action === 'sms' && snapshot.sms ? smsStatus(snapshot.sms)
                        : data?.action === 'payment' ? 'Payment recorded.'
                            : data?.action === 'reverse' ? 'Payment reversed.'
                                : data?.action === 'decision' ? 'Customer response recorded.'
                                    : changed && quote ? `${decisionLabel(quote.state, quote.source)} quote ${quote.revision}.` : '';
                show(label, !data);
            } else if (serialized !== rendered) {
                const open = panel.querySelector<HTMLDetailsElement>('.finance-responses')?.open ?? false;
                panel.innerHTML = `${metrics(response)}${recentResponses(response, open)}<p role="status" aria-live="polite" data-finance-status></p>`;
            } else if (panel.dataset.financeError) {
                report('');
                panel.querySelector('[data-finance-action="reload"]')?.remove();
            }
            rendered = serialized;
            delete panel.dataset.financeError;
        } catch (error) {
            if (panel.isConnected && generation === requestGeneration) {
                const detail = error instanceof CounterApiError ? Object.values(error.fields).flat()[0] : null;
                const code = error instanceof CounterApiError ? error.status : null;
                const fallback = code === 401 || code === 419 ? 'Sign in again before viewing or saving finance details.'
                    : code === 403 || code === 404 ? 'This finance record is unavailable for your account or branch.'
                        : code === 429 ? 'Too many requests. Wait a moment and try Refresh.'
                            : rendered && !data ? 'Refresh failed. The figures shown are from the last successful check.'
                                : 'Could not load or save finance details. Check your connection and retry.';
                report(detail ?? fallback);
                if (!data) panel.dataset.financeError = 'true';
                if (!data && (code === 401 || code === 419 || code === 403 || code === 404)) {
                    snapshot = null;
                    rendered = undefined;
                    show(fallback);
                    options.onQuoteState('Unavailable for this account');
                }
                if (!options.repairId && !panel.querySelector('[data-finance-action="reload"]')) {
                    panel.insertAdjacentHTML('beforeend', '<button type="button" class="secondary-action" data-finance-action="reload">Retry payments</button>');
                }
                if (!rendered) options.onQuoteState('Could not load quote');
            }
        } finally {
            if (exclusive) {
                busy = false;
                panel.removeAttribute('aria-busy');
                buttons.forEach(button => { button.disabled = false; });
            } else {
                reading = false;
            }
        }
    }

    panel.addEventListener('counter-finance-refresh', () => void run(undefined, true));
    panel.addEventListener('input', event => {
        const form = event.target instanceof HTMLElement ? event.target.closest<HTMLFormElement>('form[data-finance-form]') : null;
        if (form) form.dataset.dirty = 'true';
    });

    panel.addEventListener('reset', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        delete form.dataset.dirty;
        window.setTimeout(() => {
            if (!panel.isConnected) return;
            const select = form.querySelector<HTMLSelectElement>('select[name="method"]');
            if (select) syncMomoField(select);
            if (panel.dataset.financeStale === 'true') {
                void run(undefined, false, true);
            } else {
                report(form.dataset.financeForm === 'payment' ? 'Payment entry reset.' : 'Quote entry reset.');
            }
        }, 0);
    });

    panel.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !snapshot) return;
        event.preventDefault();
        if (busy) { report('Checking for updates. Try again in a moment.'); return; }
        const fields = new FormData(form);
        const action = form.dataset.financeForm;
        if (action === 'decision' && snapshot.quote) {
            void run({ action, quote_id: snapshot.quote.id, decision: fields.get('decision'), confirmed: fields.has('confirmed') });
            return;
        }
        if (action !== 'quote' && action !== 'payment') return;
        const amount = minorUnits(String(fields.get('amount') ?? ''));
        if (amount === null || (action === 'payment' && amount === 0)) {
            report('Enter a valid GHS amount with up to two decimal places.');
            return;
        }
        if (action === 'quote' && snapshot.quote?.state === 'accepted' && typeof window !== 'undefined' && typeof window.confirm === 'function') {
            const approved = money(snapshot.approved ?? snapshot.quote.amount);
            if (!window.confirm(`Publish Revision ${snapshot.quote.revision + 1} for ${money(amount)}? Your approved price (${approved}) stays active until the customer accepts the new quote.`)) {
                return;
            }
        }
        const payload = action === 'quote'
            ? { action, amount, revision: snapshot.quote?.revision ?? 0, scope: fields.get('scope') }
            : { action, amount, method: fields.get('method'), reference: fields.get('reference'), verified: fields.has('verified') };
        const signature = JSON.stringify(payload);
        if (retry?.signature !== signature) retry = { signature, id: crypto.randomUUID() };
        void run({ ...payload, operation_id: retry.id });
    });

    panel.addEventListener('change', event => {
        const select = event.target;
        if (!(select instanceof HTMLSelectElement) || select.name !== 'method') return;
        syncMomoField(select);
    });

    panel.addEventListener('click', event => {
        const button = event.target instanceof Element ? event.target.closest<HTMLButtonElement>('[data-finance-action], [data-response-repair]') : null;
        if (!button) return;
        if (button.dataset.responseRepair) {
            options.onOpenRepair(button.dataset.responseRepair);
            return;
        }
        if (busy) return;
        switch (button.dataset.financeAction) {
            case 'reload': void run(undefined, false, true); break;
            case 'sms':
                if (snapshot?.quote) {
                    const live = snapshot.sms?.enabled && snapshot.sms.eligible;
                    if (!live || window.confirm('Send this quote to the repair’s SMS contact? Confirm they agreed to receive quote updates.')) {
                        void run({ action: 'sms', quote_id: snapshot.quote.id, send_confirmed: Boolean(live) });
                    }
                }
                break;
            case 'reverse': {
                const summary = button.dataset.receiptLabel;
                const prompt = summary
                    ? `Reverse ${summary}? Its original receipt will remain in the history.`
                    : 'Reverse this recorded payment? Its original receipt will remain in the history.';
                if (window.confirm(prompt)) {
                    void run({ action: 'reverse', receipt_id: button.dataset.receipt });
                }
                break;
            }
            case 'copy':
                if (snapshot?.sms) {
                    const preview = panel.querySelector<HTMLTextAreaElement>('[data-finance-message]');
                    const fallback = () => {
                        preview?.focus({ preventScroll: true });
                        preview?.select();
                        report('Select and copy the message from the preview.');
                    };
                    if (!navigator.clipboard?.writeText) fallback();
                    else void navigator.clipboard.writeText(snapshot.sms.body).then(() => report('Quote message copied.'), fallback);
                }
                break;
        }
    });

    show(options.offline ? 'Reconnect to load or save quotes and payments.' : '');
    if (options.offline) options.onQuoteState('Connect to check quote');
    else void run();
}
