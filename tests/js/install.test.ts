// @vitest-environment jsdom

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initInstallGuidance } from '../../resources/counter/install';

let cleanup: () => void = () => {};

beforeEach(() => {
    document.body.innerHTML = `
        <div data-counter-install hidden>
            <button type="button" data-install-open aria-expanded="false" aria-controls="counter-install-help">Install app</button>
            <div id="counter-install-help" data-install-help hidden>Android Chrome: Add to Home screen. iPhone Safari: Share, Add to Home Screen.</div>
            <button type="button" data-install-close>Close</button>
        </div>
    `;

    Object.defineProperty(window, 'matchMedia', {
        configurable: true,
        value: (query: string) => ({
            matches: false,
            media: query,
            onchange: null,
            addListener: vi.fn(),
            removeListener: vi.fn(),
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
            dispatchEvent: vi.fn(),
        }),
    });
    Object.defineProperty(navigator, 'standalone', { configurable: true, value: false });
});

afterEach(() => {
    cleanup();
    cleanup = () => {};
    document.body.innerHTML = '';
    vi.restoreAllMocks();
    Reflect.deleteProperty(navigator, 'standalone');
});

describe('counter install guidance', () => {
    it('shows fallback instructions when the browser supplies no prompt', () => {
        cleanup = initInstallGuidance();

        const container = document.querySelector<HTMLElement>('[data-counter-install]');
        const open = document.querySelector<HTMLButtonElement>('[data-install-open]');
        const help = document.querySelector<HTMLElement>('[data-install-help]');
        const close = document.querySelector<HTMLButtonElement>('[data-install-close]');

        expect(container?.hidden).toBe(false);

        open?.click();

        expect(help?.hidden).toBe(false);
        expect(open?.getAttribute('aria-expanded')).toBe('true');
        expect(document.activeElement).toBe(close);

        close?.click();

        expect(help?.hidden).toBe(true);
        expect(open?.getAttribute('aria-expanded')).toBe('false');
        expect(document.activeElement).toBe(open);
    });

    it('uses the deferred prompt only after an explicit click', async () => {
        const prompt = vi.fn().mockResolvedValue(undefined);
        const userChoice = Promise.resolve({ outcome: 'accepted' as const, platform: 'web' });
        const event = new Event('beforeinstallprompt', { cancelable: true });

        Object.defineProperty(event, 'prompt', { value: prompt });
        Object.defineProperty(event, 'userChoice', { value: userChoice });

        cleanup = initInstallGuidance();
        window.dispatchEvent(event);

        const container = document.querySelector<HTMLElement>('[data-counter-install]');
        const help = document.querySelector<HTMLElement>('[data-install-help]');
        const open = document.querySelector<HTMLButtonElement>('[data-install-open]');

        expect(prompt).not.toHaveBeenCalled();

        open?.click();

        await vi.waitFor(() => expect(container?.hidden).toBe(true));

        expect(prompt).toHaveBeenCalledTimes(1);
        expect(help?.hidden).toBe(true);
    });

    it('falls back to instructions if the prompt fails', async () => {
        const prompt = vi.fn().mockRejectedValue(new Error('Prompt unavailable.'));
        const event = new Event('beforeinstallprompt', { cancelable: true });

        Object.defineProperty(event, 'prompt', { value: prompt });
        Object.defineProperty(event, 'userChoice', { value: Promise.resolve({ outcome: 'dismissed', platform: 'web' }) });

        cleanup = initInstallGuidance();
        window.dispatchEvent(event);

        document.querySelector<HTMLButtonElement>('[data-install-open]')?.click();

        await vi.waitFor(() => expect(document.querySelector<HTMLElement>('[data-install-help]')?.hidden).toBe(false));
        expect(prompt).toHaveBeenCalledTimes(1);
    });

    it('stays hidden when the counter is already installed standalone', () => {
        Object.defineProperty(window, 'matchMedia', {
            configurable: true,
            value: () => ({ matches: true }),
        });

        cleanup = initInstallGuidance();

        expect(document.querySelector<HTMLElement>('[data-counter-install]')?.hidden).toBe(true);
    });

    it('hides after the appinstalled event', () => {
        cleanup = initInstallGuidance();

        const container = document.querySelector<HTMLElement>('[data-counter-install]');
        expect(container?.hidden).toBe(false);

        window.dispatchEvent(new Event('appinstalled'));

        expect(container?.hidden).toBe(true);
    });

    it('is a no-op when the shell has no install markup', () => {
        document.body.innerHTML = '';

        cleanup = initInstallGuidance();

        expect(document.querySelector('[data-counter-install]')).toBeNull();
    });
});
