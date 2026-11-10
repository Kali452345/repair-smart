import { describe, expect, it } from 'vitest';
import { renderApp } from '../../resources/counter/views/app';
import { createInitialState } from '../../resources/counter/types';

describe('counter shell view', () => {
    it('renders the generic counter identity and loading state', () => {
        const html = renderApp(createInitialState());

        expect(html).toContain('Repair Smart Counter');
        expect(html).toContain('Starting the counter');
        expect(html).toContain('data-counter-scope');
        expect(html).not.toContain('customer');
        expect(html).not.toContain('tracking token');
    });
});
