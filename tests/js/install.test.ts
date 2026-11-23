// @vitest-environment jsdom

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initInstallGuidance } from '../../resources/counter/install';

let cleanup: () => void = () => {};

beforeEach(() => {
    document.body.innerHTML = `
        <div data-counter-install hidden>
            <button type="button" data-install-open aria-expanded="false" aria-controls="repair-smart-install">Install app</button>
        </div>
        <dialog id="repair-smart-install" data-install-help>
            <button type="button" data-install-close>Close</button>
            <button type="button" data-install-platform="android">Android</button>
            <button type="button" data-install-platform="ios">iPhone / iPad</button>
            <button type="button" data-install-platform="desktop">Computer</button>
            <div data-install-steps="android">Android Chrome: Add to Home screen.</div>
            <div data-install-steps="ios">iPhone Safari: Share, Add to Home Screen.</div>
            <div data-install-steps="desktop">Chrome / Edge installation.</div>
            <p data-install-feedback></p>
            <button type="button" data-install-native hidden>Install Repair Smart</button>
        </dialog>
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
        const help = document.querySelector<HTMLDialogElement>('[data-install-help]');
        const close = document.querySelector<HTMLButtonElement>('[data-install-close]');

        expect(container?.hidden).toBe(false);

        open?.click();

        expect(help?.open).toBe(true);
        expect(open?.getAttribute('aria-expanded')).toBe('true');
        expect(document.activeElement).toBe(close);

        close?.click();

        expect(help?.open).toBe(false);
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
        const help = document.querySelector<HTMLDialogElement>('[data-install-help]');
        const open = document.querySelector<HTMLButtonElement>('[data-install-open]');

        expect(prompt).not.toHaveBeenCalled();

        open?.click();

        await vi.waitFor(() => expect(container?.hidden).toBe(true));

        expect(prompt).toHaveBeenCalledTimes(1);
        expect(help?.open).toBe(false);
    });

    it('falls back to instructions if the prompt fails', async () => {
        const prompt = vi.fn().mockRejectedValue(new Error('Prompt unavailable.'));
        const event = new Event('beforeinstallprompt', { cancelable: true });

        Object.defineProperty(event, 'prompt', { value: prompt });
        Object.defineProperty(event, 'userChoice', { value: Promise.resolve({ outcome: 'dismissed', platform: 'web' }) });

        cleanup = initInstallGuidance();
        window.dispatchEvent(event);

        document.querySelector<HTMLButtonElement>('[data-install-open]')?.click();

        await vi.waitFor(() => expect(document.querySelector<HTMLDialogElement>('[data-install-help]')?.open).toBe(true));
        expect(prompt).toHaveBeenCalledTimes(1);
        expect(document.querySelector('[data-install-feedback]')?.textContent).toContain("couldn't open");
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

    it('keeps working after header replacement and restores focus to the current control', () => {
        cleanup = initInstallGuidance();
        const header = document.querySelector<HTMLElement>('[data-counter-install]')!;
        header.innerHTML = '<button data-install-open>Install app</button>';
        header.querySelector<HTMLButtonElement>('button')!.click();
        expect(document.querySelector<HTMLDialogElement>('dialog')!.open).toBe(true);
        header.innerHTML = '<button data-install-open>Install app</button>';
        document.querySelector<HTMLButtonElement>('[data-install-close]')!.click();
        expect(document.activeElement).toBe(header.querySelector('button'));
        expect(header.querySelector('button')!.getAttribute('aria-expanded')).toBe('false');
    });

    it('selects the device instructions and allows a different platform', () => {
        vi.spyOn(navigator, 'userAgent', 'get').mockReturnValue('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)');
        cleanup = initInstallGuidance();
        expect(document.querySelector<HTMLElement>('[data-install-steps="ios"]')!.hidden).toBe(false);
        expect(document.querySelector<HTMLElement>('[data-install-steps="android"]')!.hidden).toBe(true);
        document.querySelector<HTMLButtonElement>('[data-install-open]')!.click();
        document.querySelector<HTMLButtonElement>('[data-install-platform="desktop"]')!.click();
        expect(document.querySelector<HTMLElement>('[data-install-steps="ios"]')!.hidden).toBe(true);
        expect(document.querySelector<HTMLElement>('[data-install-steps="desktop"]')!.hidden).toBe(false);
        expect(document.querySelector('[data-install-platform="desktop"]')!.getAttribute('aria-pressed')).toBe('true');
    });

    it('consumes a dismissed prompt once and then offers the manual guide', async () => {
        const prompt = vi.fn().mockResolvedValue(undefined);
        const event = new Event('beforeinstallprompt', { cancelable: true });
        Object.defineProperties(event, {
            prompt: { value: prompt },
            userChoice: { value: Promise.resolve({ outcome: 'dismissed', platform: 'web' }) },
        });
        cleanup = initInstallGuidance();
        window.dispatchEvent(event);
        const button = document.querySelector<HTMLButtonElement>('[data-install-open]')!;
        button.click();
        await vi.waitFor(() => expect(button.disabled).toBe(false));
        expect(document.querySelector<HTMLDialogElement>('dialog')!.open).toBe(false);
        button.click();
        expect(prompt).toHaveBeenCalledTimes(1);
        expect(document.querySelector<HTMLDialogElement>('dialog')!.open).toBe(true);
    });

    it('does not open a second prompt when a header is replaced during installation', async () => {
        let finishPrompt: () => void = () => {};
        const prompt = vi.fn(() => new Promise<void>(resolve => { finishPrompt = resolve; }));
        const event = new Event('beforeinstallprompt', { cancelable: true });
        Object.defineProperties(event, {
            prompt: { value: prompt },
            userChoice: { value: Promise.resolve({ outcome: 'accepted', platform: 'web' }) },
        });
        cleanup = initInstallGuidance();
        window.dispatchEvent(event);
        document.querySelector<HTMLButtonElement>('[data-install-open]')!.click();
        document.querySelector('[data-counter-install]')!.innerHTML = '<button data-install-open>Install app</button>';
        document.querySelector<HTMLButtonElement>('[data-install-open]')!.click();
        expect(prompt).toHaveBeenCalledTimes(1);
        expect(document.querySelector<HTMLDialogElement>('dialog')!.open).toBe(false);
        finishPrompt();
        await vi.waitFor(() => expect(document.documentElement.dataset.appInstall).toBe('installed'));
    });

    it('closes the guide on installation and supports cancellation with focus return', () => {
        cleanup = initInstallGuidance();
        const button = document.querySelector<HTMLButtonElement>('[data-install-open]')!;
        const dialog = document.querySelector<HTMLDialogElement>('dialog')!;
        button.click();
        const cancel = new Event('cancel', { cancelable: true });
        dialog.dispatchEvent(cancel);
        expect(cancel.defaultPrevented).toBe(true);
        expect(dialog.open).toBe(false);
        expect(document.activeElement).toBe(button);
        button.click();
        window.dispatchEvent(new Event('appinstalled'));
        expect(dialog.open).toBe(false);
        expect(document.querySelector<HTMLElement>('[data-counter-install]')!.hidden).toBe(true);
    });
});
