import { catalogConnectivityHint, catalogPageHtml, catalogResultsHtml, selectedCatalogHtml, modelCodeOptions } from '../catalog';
import { unlockEditorHtml } from '../unlock';
import type { CounterState } from '../types';

const esc = (value: string): string => value.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#039;');
const stepLabels = ['Customer', 'Device', 'Fault', 'Unlock', 'Review'];
const error = (name: string): string => `<p id="error-for-${name}" data-error-for="${name}" role="alert" class="wizard-error" hidden></p>`;
const field = (label: string, name: string, max: number, type = 'text', placeholder = ''): string => `<label class="wizard-field">${label}<input name="${name}" data-intake-field="${name}" aria-describedby="error-for-${name}" maxlength="${max}" type="${type}" placeholder="${placeholder}" ${type === 'tel' ? 'inputmode="tel" autocomplete="tel"' : ''}>${error(name)}</label>`;

export function renderIntake(state: CounterState): string {
    const selected = state.intakeCatalogEntry ?? state.catalog.find(entry => entry.id === state.intakeCatalogId) ?? null;
    return `<div class="intake-workspace guided-intake">
        <header class="wizard-heading"><div><p class="page-eyebrow">NEW REPAIR</p><h1>Intake</h1></div><button type="button" data-intake-back class="text-action">Close</button></header>
        <form data-intake-form data-intake-step="0" novalidate>
            <div class="wizard-progress"><p data-step-label aria-live="polite">Step 1 of 5 · Customer</p><div role="group" aria-label="Intake steps">${[0,1,2,3,4].map((i) => `<button type="button" data-step-dot data-step-target="${i}" aria-label="Step ${i + 1}: ${stepLabels[i]}" ${i === 0 ? 'aria-current="step"' : 'disabled'} class="${i === 0 ? 'is-current' : ''}"></button>`).join('')}</div></div>
            <div data-wizard-content class="wizard-content">
                <section data-intake-step-panel="0" class="wizard-panel">
                    <h2 tabindex="-1">Who is bringing the device?</h2>
                    <button type="button" data-counter-check-repair class="visit-switch">Here to check an existing repair? <span aria-hidden="true">↗</span></button>
                    <div class="wizard-options"><label><input type="radio" name="customer_mode" value="new" checked data-customer-mode> New customer</label><label><input type="radio" name="customer_mode" value="existing" data-customer-mode> Returning customer</label></div>
                    <div data-customer-new class="wizard-fields">${field('Customer name','customer_name',80)}${field('Phone (optional)','customer_phone',32,'tel','024 000 0000')}</div>
                    <div data-customer-existing hidden>
                        <label class="wizard-field">Name or full phone number<input data-customer-search maxlength="100" type="search" autocomplete="off" enterkeyhint="search"></label>
                        <button type="button" data-customer-search-button class="secondary-action">Find customer</button>
                        <p data-customer-search-status role="status" class="wizard-hint">Choose the customer for this new repair, or reuse a previous device.</p>
                        <div data-customer-search-results class="lookup-results"></div>
                        <input type="hidden" name="customer_id" data-intake-field="customer_id">${error('customer_id')}
                    </div>
                </section>
                <section data-intake-step-panel="1" class="wizard-panel" hidden>
                    <h2 tabindex="-1">Which device needs repair?</h2>
                    <div data-device-fields>
                        <div class="wizard-options"><label><input type="radio" name="device_mode" value="new" checked data-device-mode> New device</label><label><input type="radio" name="device_mode" value="existing" data-device-mode> Previous device</label></div>
                        <div data-device-new>
                            <div class="device-search-row"><label class="wizard-field">Find a phone or laptop<input data-device-search type="search" maxlength="80" autocomplete="off" enterkeyhint="search" placeholder="Camon 17, CG6j, Samsung A15…"></label><button type="button" data-catalog-open class="secondary-action">Search</button></div>
                            <div data-catalog-selected>${selectedCatalogHtml(selected)}</div>
                            <div class="wizard-fields device-fields">${field('Type','device_type',40,'text','phone, laptop…')}${field('Brand','device_brand',40)}${field('Model name','device_model',40)}<label class="wizard-field field-model-code">Model code (optional)<input name="device_model_code" data-intake-field="device_model_code" aria-describedby="error-for-device_model_code" maxlength="64" list="intake-model-codes" placeholder="CG6j or SM-A155F">${error('device_model_code')}<datalist id="intake-model-codes" data-model-code-options>${modelCodeOptions(selected)}</datalist></label><label class="wizard-field">Lock state<select name="device_lock_state" title="Carrier, activation, or screen lock status on arrival"><option value="unknown">Unknown</option><option value="locked">Locked</option><option value="unlocked">Unlocked</option></select></label></div>
                        </div>
                        <div data-device-existing hidden><p data-existing-device-label class="selected-device-note">Previous device selected from the customer’s repair history.</p><p class="wizard-hint">This creates a new repair for that device. Use Check existing repair to follow its current job.</p><input type="hidden" name="device_id" data-intake-field="device_id">${error('device_id')}</div>
                    </div>
                    <div data-catalog-picker class="wizard-catalog" hidden>
                        <div class="catalog-top"><p class="wizard-hint">Choose a model to prefill its details.</p><button type="button" data-catalog-close class="text-action">Back to device</button></div>
                        <div class="catalog-brands" role="group" aria-label="Browse device brands">${['Samsung','Infinix','TECNO','itel','iPhone','Laptops'].map((brand) => `<button type="button" data-catalog-brand="${brand}" aria-pressed="false" ${state.offline ? 'disabled' : ''}>${brand}</button>`).join('')}</div>
                        <div class="catalog-search-row"><label class="wizard-field">Model or model code<input data-catalog-search type="search" maxlength="80" autocomplete="off" enterkeyhint="search" placeholder="Samsung A15 or HP 840 G5"></label><button type="button" data-catalog-refresh class="secondary-action" ${state.offline ? 'disabled' : ''}>Search all</button></div>
                        <p data-catalog-network role="status" class="wizard-hint">${esc(catalogConnectivityHint())}</p>
                        <div data-catalog-results aria-live="polite">${catalogResultsHtml(state.catalog,state.intakeCatalogQuery,state.catalogStatus,state.catalogError)}</div><div data-catalog-page>${catalogPageHtml(state)}</div>
                    </div>
                    <input type="hidden" name="catalog_device_id" value="${state.intakeCatalogId ?? ''}">
                </section>
                <section data-intake-step-panel="2" class="wizard-panel" hidden>
                    <h2 tabindex="-1">What needs fixing?</h2>
                    <label class="wizard-field">Fault / complaint<textarea name="complaint" data-intake-field="complaint" aria-describedby="error-for-complaint" rows="3" maxlength="500" placeholder="Describe what happens and when it started."></textarea>${error('complaint')}</label>
                    <label class="wizard-field">Condition on arrival (optional)<textarea name="condition_note" data-intake-field="condition_note" aria-describedby="error-for-condition_note" rows="2" maxlength="250" placeholder="Cracked screen, scratches, accessories received…"></textarea>${error('condition_note')}</label>
                </section>
                <section data-intake-step-panel="3" class="wizard-panel" hidden><h2 tabindex="-1">Device access</h2>${state.offline ? '<p class="wizard-hint">Add unlock details from the repair after it syncs. Offline intake stays available.</p>' : unlockEditorHtml()}</section>
                <section data-intake-step-panel="4" class="wizard-panel" hidden>
                    <h2 tabindex="-1">Review this check-in</h2><dl data-intake-review class="intake-review"></dl>
                    <label class="wizard-check"><input type="checkbox" name="sms_opt_in" data-intake-field="sms_opt_in" aria-describedby="error-for-sms_opt_in">Send the customer status updates by SMS.</label><p class="wizard-hint">SMS requires a valid customer phone number.</p>${error('sms_opt_in')}
                </section>
            </div>
            <p data-intake-general-error role="alert" class="wizard-error" hidden></p>
            <p data-storage-error role="status" class="wizard-error" ${state.storageStatus === 'error' ? '' : 'hidden'}>${esc(state.storageMessage ?? '')}</p>
            <footer class="wizard-footer"><div class="wizard-footer-meta"><p data-draft-status>${state.draftStatus === 'saved' ? 'Draft saved on this device.' : 'Your progress is saved as a draft.'}</p><button type="button" data-intake-discard class="wizard-discard" ${state.draftStatus === 'saved' ? '' : 'hidden'}>Clear draft</button></div><div><button type="button" data-intake-prev class="secondary-action" disabled>Previous</button><button type="button" data-intake-next class="primary-action">Next <span aria-hidden="true">→</span></button><button type="submit" data-intake-submit class="primary-action" hidden>Save repair</button></div></footer>
        </form>
    </div>`;
}
