import { describe, expect, it } from 'vitest';
import { renderShell } from '../../resources/counter/views/shell';

describe('counter shell view', () => {
    it('renders the generic counter identity and loading state', () => {
        const html = renderShell();

        expect(html).toContain('Repair Smart Counter');
        expect(html).toContain('Loading the counter shell');
        expect(html).toContain('data-counter-view="shell"');
        expect(html).not.toContain('customer');
        expect(html).not.toContain('tracking token');
    });
});
