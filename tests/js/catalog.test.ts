import { describe, expect, it } from 'vitest';
import { catalogResultsHtml, filterCatalog, selectedCatalogHtml } from '../../resources/counter/catalog';
import type { CounterCatalogEntry } from '../../resources/counter/types';

const entries: CounterCatalogEntry[] = [
    {
        id: 'catalog-1',
        slug: 'samsung-a15',
        device_type: 'phone',
        make: 'Samsung',
        model: 'Galaxy A15',
        variant: '128 GB',
        key_specs: { display: '6.5 in', battery: '5000 mAh' },
        image: null,
    },
    {
        id: 'catalog-2',
        slug: 'hp-elitebook',
        device_type: 'laptop',
        make: 'HP',
        model: 'EliteBook 840',
        variant: null,
        key_specs: { ram: '16 GB' },
        image: {
            url: 'https://example.test/image.webp',
            alt_text: 'HP EliteBook front view',
            attribution: 'Shop photo',
            license: 'shop-owned',
        },
    },
];

describe('counter catalog helpers', () => {
    it('filters by make, model, variant, and spec text without case sensitivity', () => {
        expect(filterCatalog(entries, 'galaxy').map((entry) => entry.id)).toEqual(['catalog-1']);
        expect(filterCatalog(entries, '128').map((entry) => entry.id)).toEqual(['catalog-1']);
        expect(filterCatalog(entries, '16 GB').map((entry) => entry.id)).toEqual(['catalog-2']);
        expect(filterCatalog(entries, '')).toHaveLength(2);
    });

    it('renders escaped result labels and image metadata', () => {
        const html = catalogResultsHtml([
            {
                ...entries[1],
                make: '<script>alert(1)</script>',
            },
        ], '', 'ready', null);

        expect(html).not.toContain('<script>alert(1)</script>');
        expect(html).toContain('&lt;script&gt;alert(1)&lt;/script&gt;');
        expect(html).toContain('https://example.test/image.webp');
        expect(html).toContain('HP EliteBook front view');
    });

    it('renders loading, empty, error, and selected states', () => {
        expect(catalogResultsHtml([], '', 'loading', null)).toContain('Loading device list');
        expect(catalogResultsHtml([], '', 'ready', null)).toContain('No catalog devices');
        expect(catalogResultsHtml([], 'missing', 'ready', null)).toContain('No matching catalog device');
        expect(catalogResultsHtml([], '', 'error', 'Unavailable offline')).toContain('Unavailable offline');
        expect(selectedCatalogHtml(entries[0])).toContain('Selected catalog device');
        expect(selectedCatalogHtml(null)).toBe('');
    });
});
