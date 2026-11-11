import type { CounterCatalogEntry } from './types';

function escapeHtml(value: string): string {
    return value
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

export function filterCatalog(entries: CounterCatalogEntry[], query: string): CounterCatalogEntry[] {
    const term = query.trim().toLowerCase();

    if (term === '') {
        return entries;
    }

    return entries.filter((entry) => [
        entry.make,
        entry.model,
        entry.variant ?? '',
        ...Object.entries(entry.key_specs).flatMap(([key, value]) => [key, String(value)]),
    ].join(' ').toLowerCase().includes(term));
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

    if (filtered.length === 0) {
        return `<p data-catalog-empty class="mt-3 text-sm text-stone-600">${query.trim() !== '' ? 'No matching catalog device. Type the device manually.' : 'No catalog devices are available yet. Type the device manually.'}</p>`;
    }

    return `<ul class="mt-3 divide-y divide-stone-200 rounded-md border border-stone-200">${filtered.map((entry) => {
        const label = [entry.make, entry.model, entry.variant].filter(Boolean).join(' ');
        const specs = Object.entries(entry.key_specs)
            .slice(0, 3)
            .map(([key, value]) => `${key}: ${String(value)}`)
            .join(' · ');

        return `<li>
            <button type="button" data-catalog-select="${escapeHtml(entry.id)}" class="flex min-h-11 w-full items-center gap-3 px-3 py-2 text-left hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">
                ${entry.image ? `<img src="${escapeHtml(entry.image.url)}" alt="${escapeHtml(entry.image.alt_text)}" loading="lazy" class="size-12 rounded-md border border-stone-200 object-cover">` : '<span class="flex size-12 items-center justify-center rounded-md border border-stone-200 bg-stone-100 text-xs text-stone-500">No image</span>'}
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-stone-900">${escapeHtml(label)}</span>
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
            <p class="text-xs text-teal-800">Selected catalog device. The text fields are prefilled and still editable.</p>
        </div>
        <button type="button" data-catalog-clear class="inline-flex min-h-9 items-center justify-center rounded-md border border-teal-300 bg-white px-3 text-xs font-semibold text-teal-900 hover:bg-teal-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600">Clear</button>
    </div>`;
}
