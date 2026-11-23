import type { CounterCatalogEntry, CounterState } from './types';
import { icon } from './icons';

export function catalogConnectivityHint(): string {
    return typeof navigator !== 'undefined' && navigator.onLine === false
        ? 'Connection appears offline. Saved models remain available; online search can be retried.'
        : '';
}

export function catalogModelCodes(entry: CounterCatalogEntry): string[] {
    const prefix = entry.make.toLowerCase() + ' ';
    return [...new Set(Object.entries(entry.key_specs)
        .filter(([key]) => /^model (?:codes?|numbers?)(?:\s*\d+)?$/i.test(key))
        .flatMap(([, value]) => String(value).split(/\s+\/\s+|[,;]/))
        .map(code => code.trim())
        .map(code => code.toLowerCase().startsWith(prefix) ? code.slice(prefix.length) : code)
        .filter(code => code.length > 0 && code.length <= 64))];
}

export function modelCodeOptions(entry: CounterCatalogEntry | null): string {
    return entry ? catalogModelCodes(entry).map(code => `<option value="${escapeHtml(code)}"></option>`).join('') : '';
}

function escapeHtml(value: string): string {
    return value
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

export function filterCatalog(entries: CounterCatalogEntry[], query: string): CounterCatalogEntry[] {
    const terms = query.trim().toLowerCase().split(/\s+/).filter(Boolean);

    if (terms.length === 0) {
        return entries;
    }

    return entries.filter((entry) => {
        const text = [entry.make, entry.model, entry.variant ?? '', ...(entry.aliases ?? []),
            ...Object.entries(entry.key_specs).flatMap(([key, value]) => [key, String(value)]),
        ].join(' ').toLowerCase();

        return terms.every((term) => text.includes(term));
    });
}

export function catalogResultsHtml(
    entries: CounterCatalogEntry[],
    query: string,
    status: 'idle' | 'loading' | 'ready' | 'error',
    error: string | null,
): string {
    if (status === 'loading') {
        return '<p data-catalog-empty class="mt-3 text-sm text-stone-600">Loading device list…</p>';
    }

    if (status === 'error') {
        return `<p data-catalog-empty class="mt-3 text-sm text-amber-900">${escapeHtml(error ?? 'The device list is unavailable. Type the device manually.')}</p>`;
    }

    if (status === 'idle') {
        return '<p data-catalog-empty class="mt-3 text-sm text-stone-600">The device list loads when you open intake.</p>';
    }

    const filtered = filterCatalog(entries, query);
    const warning = error ? `<p role="status" class="mt-2 text-sm text-amber-900">${escapeHtml(error)}</p>` : '';

    if (filtered.length === 0) {
        return `${warning}<p data-catalog-empty class="mt-3 text-sm text-stone-600">${query.trim() !== '' ? 'No matching saved model. Search all models online or type the device manually.' : 'No catalog devices are available yet. Type the device manually.'}</p>`;
    }

    return `${warning}<p class="mt-2 text-xs text-stone-600">${filtered.length} saved ${filtered.length === 1 ? 'model' : 'models'}</p><ul class="mt-3 max-h-80 overflow-y-auto divide-y divide-stone-200 rounded-md border border-stone-200">${filtered.map((entry) => {
        const label = [entry.make, entry.model, entry.variant].filter(Boolean).join(' ');
        const codes = catalogModelCodes(entry);
        const codeLabel = codes.slice(0, 3).join(' / ') + (codes.length > 3 ? ` +${codes.length - 3} more` : '');
        const specs = Object.entries(entry.key_specs)
            .filter(([key]) => !/^model (?:codes?|numbers?)/i.test(key))
            .slice(0, 3)
            .map(([key, value]) => `${key}: ${String(value)}`)
            .join(' · ');

        return `<li>
            <button type="button" data-catalog-select="${escapeHtml(entry.id)}" class="flex min-h-11 w-full items-center gap-3 px-3 py-2 text-left hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">
                ${entry.image ? `<img src="${escapeHtml(entry.image.url)}" alt="${escapeHtml(entry.image.alt_text)}" loading="lazy" class="size-12 shrink-0 rounded-md border border-stone-200 object-cover">` : `<span class="flex size-12 shrink-0 items-center justify-center rounded-md border border-stone-200 bg-stone-100 text-stone-600">${icon(entry.device_type === 'laptop' ? 'laptop' : 'phone')}</span>`}
                <span class="min-w-0">
                    <span class="block break-words text-sm font-semibold text-stone-900">${escapeHtml(label)}</span>
                    ${codes.length ? `<span data-catalog-model-codes class="catalog-model-codes">${escapeHtml(codeLabel)}</span>` : ''}
                    <span class="block truncate text-xs text-stone-600">${escapeHtml(entry.device_type)}${specs === '' ? '' : ' · '+escapeHtml(specs)}</span>
                </span>
            </button>
        </li>`;
    }).join('')}</ul>`;
}

export function selectedCatalogHtml(entry: CounterCatalogEntry | null): string {
    if (!entry) {
        return '';
    }

    const label = [entry.make, entry.model, entry.variant].filter(Boolean).join(' ');

    return `<div data-catalog-selected-card class="mt-3 flex flex-wrap items-center gap-3 rounded-md border border-teal-200 bg-teal-50 px-3 py-2">
        ${entry.image ? `<img src="${escapeHtml(entry.image.url)}" alt="${escapeHtml(entry.image.alt_text)}" loading="lazy" class="size-12 rounded-md border border-teal-200 object-cover">` : ''}
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-teal-950">${escapeHtml(label)}</p>
            <p class="text-xs text-teal-800">Selected catalog device · editable</p>
        </div>
        <button type="button" data-catalog-clear class="inline-flex min-h-9 items-center justify-center rounded-md border border-teal-300 bg-white px-3 text-xs font-semibold text-teal-900 hover:bg-teal-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Clear</button>
    </div>`;
}

export function catalogPageHtml(state: CounterState): string {
    if (state.catalogStatus !== 'ready') return '';

    if (state.intakeCatalogQuery.trim().toLowerCase() !== state.catalogRemoteQuery.trim().toLowerCase()) {
        return state.catalog.length > 0 && !state.offline
            ? '<p class="mt-2 text-xs text-stone-600">Filtering saved models locally. Press Search all for the full catalog.</p>'
            : '';
    }

    if (state.catalogTotal === null) return '';

    const start = state.catalog.length === 0 ? 0 : state.catalogOffset + 1;
    const end = state.catalogOffset + state.catalog.length;
    const disabled = state.offline ? 'disabled' : '';
    return `<div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-sm">
        <p>${start}–${end} of ${state.catalogTotal} models</p>
        <div class="flex gap-2">
            ${state.catalogOffset > 0 ? `<button type="button" data-catalog-prev ${disabled} class="min-h-11 rounded-md border border-stone-300 px-3 font-semibold disabled:opacity-50">Previous</button>` : ''}
            ${state.catalogHasMore ? `<button type="button" data-catalog-next ${disabled} class="min-h-11 rounded-md border border-stone-300 px-3 font-semibold disabled:opacity-50">Next models</button>` : ''}
        </div>
    </div>`;
}
