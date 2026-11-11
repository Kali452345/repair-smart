import { catalogResultsHtml, selectedCatalogHtml } from '../catalog';
import type { CounterState } from '../types';

function escapeHtml(value: string): string {
    return value
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function errorSlot(field: string): string {
    return `<p data-error-for="${field}" class="mt-1 text-sm text-red-700" hidden></p>`;
}

export function renderIntake(state: CounterState): string {
    return `
        <div class="mx-auto w-full max-w-2xl px-5 py-8 sm:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">New repair</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight">Intake</h1>
                    <p class="mt-2 text-sm text-stone-600">Save the customer, device, fault, and SMS preference for this repair.</p>
                </div>
                <button type="button" data-intake-back class="inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Back to queue</button>
            </div>

            <form data-intake-form novalidate class="mt-6 space-y-6">
                <section class="rounded-lg border border-stone-200 bg-white p-4 shadow-sm sm:p-5">
                    <h2 class="text-lg font-semibold">Customer</h2>

                    <div class="mt-4 flex flex-wrap gap-4 text-sm">
                        <label class="inline-flex min-h-11 items-center gap-2"><input type="radio" name="customer_mode" value="new" checked data-customer-mode> New customer</label>
                        <label class="inline-flex min-h-11 items-center gap-2"><input type="radio" name="customer_mode" value="existing" data-customer-mode> Existing customer ID</label>
                    </div>

                    <div data-customer-new class="mt-4 grid gap-4 sm:grid-cols-2">
                        <label class="text-sm font-medium text-stone-700">
                            Name
                            <input name="customer_name" data-intake-field="customer_name" maxlength="80" autocomplete="name" class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 px-3 text-base focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
                            ${errorSlot('customer_name')}
                        </label>
                        <label class="text-sm font-medium text-stone-700">
                            Phone (optional)
                            <input name="customer_phone" data-intake-field="customer_phone" type="tel" maxlength="32" inputmode="tel" autocomplete="tel" placeholder="024 000 0000" class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 px-3 text-base focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
                            ${errorSlot('customer_phone')}
                        </label>
                    </div>

                    <div data-customer-existing hidden class="mt-4">
                        <label class="text-sm font-medium text-stone-700">
                            Customer ID
                            <input name="customer_id" data-intake-field="customer_id" maxlength="36" class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 px-3 font-mono text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
                            ${errorSlot('customer_id')}
                        </label>
                        <p class="mt-1 text-xs text-stone-600">Use an authorized customer ID. Online lookup arrives in a later counter task.</p>
                    </div>
                </section>

                <section class="rounded-lg border border-stone-200 bg-white p-4 shadow-sm sm:p-5">
                    <h2 class="text-lg font-semibold">Find a device <span class="text-sm font-normal text-stone-600">(optional)</span></h2>
                    <p class="mt-1 text-sm text-stone-600">Search the shop catalog. You can still enter the device manually.</p>

                    <label class="mt-4 block text-sm font-medium text-stone-700">
                        Search phones or laptops
                        <input data-catalog-search type="search" maxlength="80" autocomplete="off" placeholder="e.g. Samsung A15 or HP EliteBook" class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 px-3 text-base focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
                    </label>

                    <div data-catalog-selected>${selectedCatalogHtml(state.catalog.find((entry) => entry.id === state.intakeCatalogId) ?? null)}</div>
                    <div data-catalog-results aria-live="polite">${catalogResultsHtml(state.catalog, state.intakeCatalogQuery, state.catalogStatus, state.catalogError)}</div>
                    <input type="hidden" name="catalog_device_id" value="${state.intakeCatalogId === null ? '' : state.intakeCatalogId}">
                </section>

                <section class="rounded-lg border border-stone-200 bg-white p-4 shadow-sm sm:p-5">
                    <h2 class="text-lg font-semibold">Device</h2>

                    <div class="mt-4 flex flex-wrap gap-4 text-sm">
                        <label class="inline-flex min-h-11 items-center gap-2"><input type="radio" name="device_mode" value="new" checked data-device-mode> New device</label>
                        <label class="inline-flex min-h-11 items-center gap-2"><input type="radio" name="device_mode" value="existing" data-device-mode> Existing device ID</label>
                    </div>

                    <div data-device-new class="mt-4 grid gap-4 sm:grid-cols-2">
                        <label class="text-sm font-medium text-stone-700">
                            Type
                            <input name="device_type" data-intake-field="device_type" maxlength="40" placeholder="Phone, laptop…" class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 px-3 text-base focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
                            ${errorSlot('device_type')}
                        </label>
                        <label class="text-sm font-medium text-stone-700">
                            Brand
                            <input name="device_brand" data-intake-field="device_brand" maxlength="40" class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 px-3 text-base focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
                            ${errorSlot('device_brand')}
                        </label>
                        <label class="text-sm font-medium text-stone-700">
                            Model
                            <input name="device_model" data-intake-field="device_model" maxlength="40" class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 px-3 text-base focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
                            ${errorSlot('device_model')}
                        </label>
                        <label class="text-sm font-medium text-stone-700">
                            Lock state
                            <select name="device_lock_state" class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 bg-white px-3 text-base focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
                                <option value="unknown">Unknown</option>
                                <option value="locked">Locked</option>
                                <option value="unlocked">Unlocked</option>
                            </select>
                        </label>
                    </div>

                    <div data-device-existing hidden class="mt-4">
                        <label class="text-sm font-medium text-stone-700">
                            Device ID
                            <input name="device_id" data-intake-field="device_id" maxlength="36" class="mt-1 block min-h-11 w-full rounded-md border border-stone-300 px-3 font-mono text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
                            ${errorSlot('device_id')}
                        </label>
                        <p class="mt-1 text-xs text-stone-600">Existing devices require an existing customer and must belong to that customer.</p>
                    </div>
                </section>

                <section class="rounded-lg border border-stone-200 bg-white p-4 shadow-sm sm:p-5">
                    <h2 class="text-lg font-semibold">Fault</h2>

                    <div class="mt-4 space-y-4">
                        <label class="block text-sm font-medium text-stone-700">
                            Complaint
                            <textarea name="complaint" data-intake-field="complaint" rows="4" maxlength="500" class="mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-base focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"></textarea>
                            ${errorSlot('complaint')}
                        </label>
                        <label class="block text-sm font-medium text-stone-700">
                            Condition note (optional)
                            <textarea name="condition_note" data-intake-field="condition_note" rows="2" maxlength="250" class="mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-base focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"></textarea>
                            ${errorSlot('condition_note')}
                        </label>
                    </div>
                </section>

                <section class="rounded-lg border border-stone-200 bg-white p-4 shadow-sm sm:p-5">
                    <label class="flex items-start gap-3 text-sm text-stone-700">
                        <input type="checkbox" name="sms_opt_in" data-intake-field="sms_opt_in" class="mt-1 size-4 rounded border-stone-300 text-teal-700 focus:ring-teal-600">
                        <span>
                            <span class="font-medium">Send status SMS messages</span>
                            <span class="mt-1 block text-stone-600">A valid customer phone is required for SMS. Leave this off to save a phone-less customer.</span>
                        </span>
                    </label>
                    ${errorSlot('sms_opt_in')}
                </section>

                <p data-intake-general-error hidden class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800"></p>
                <p data-storage-error role="status" class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900" ${state.storageStatus === 'error' ? '' : 'hidden'}>${escapeHtml(state.storageMessage ?? '')}</p>
                <p data-draft-status class="text-xs text-stone-600">${state.draftStatus === 'saved' ? 'Draft saved on this device.' : state.draftStatus === 'saving' ? 'Saving draft…' : state.draftStatus === 'error' ? 'Draft could not be saved. Your entries are still here.' : 'Entries are kept in this tab until you save the repair.'}</p>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" data-intake-submit class="inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">Save repair</button>
                    <span class="text-xs text-stone-600">The repair is created only after the server accepts the command.</span>
                </div>
            </form>
        </div>
    `;
}
