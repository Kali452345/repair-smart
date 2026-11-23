interface BeforeInstallPromptEvent extends Event {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed'; platform: string }>;
}

type NavigatorWithStandalone = Navigator & { standalone?: boolean };
type InstallPlatform = 'android' | 'ios' | 'desktop';

/**
 * Shared, data-free install guidance. Delegated buttons survive counter renders;
 * only an explicit click can consume a browser's one-use installation prompt.
 */
export function initInstallGuidance(root: Document | HTMLElement = document): () => void {
    const help = root.querySelector<HTMLDialogElement>('[data-install-help]');
    const close = help?.querySelector<HTMLButtonElement>('[data-install-close]');
    const native = help?.querySelector<HTMLButtonElement>('[data-install-native]');
    const feedback = help?.querySelector<HTMLElement>('[data-install-feedback]');

    if (!help || !close) {
        return () => {};
    }

    const doc = root instanceof Document ? root : root.ownerDocument;
    const display = typeof window.matchMedia === 'function'
        ? window.matchMedia('(display-mode: standalone)') : null;
    let installed = display?.matches === true || (navigator as NavigatorWithStandalone).standalone === true;
    let deferredPrompt: BeforeInstallPromptEvent | null = null;
    let opener: HTMLButtonElement | null = null;
    let busy = false;
    let disposed = false;

    const buttons = (): NodeListOf<HTMLButtonElement> => root.querySelectorAll('[data-install-open]');
    const syncControls = (): void => {
        doc.documentElement.dataset.appInstall = installed ? 'installed' : busy ? 'prompting' : 'available';
        root.querySelectorAll<HTMLElement>('[data-counter-install]').forEach(container => { container.hidden = installed; });
        buttons().forEach(button => {
            button.disabled = busy;
            button.setAttribute('aria-expanded', String(help.open));
        });
        if (native) {
            native.hidden = installed || deferredPrompt === null;
            native.disabled = busy;
        }
    };

    const choosePlatform = (platform: InstallPlatform): void => {
        help.querySelectorAll<HTMLButtonElement>('[data-install-platform]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.installPlatform === platform));
        });
        help.querySelectorAll<HTMLElement>('[data-install-steps]').forEach(section => {
            section.hidden = section.dataset.installSteps !== platform;
        });
    };

    const userAgent = navigator.userAgent;
    choosePlatform(/Android/i.test(userAgent) ? 'android'
        : /iPhone|iPad|iPod/i.test(userAgent) || (/Macintosh/i.test(userAgent) && navigator.maxTouchPoints > 1)
            ? 'ios' : 'desktop');

    const onClose = (): void => {
        buttons().forEach(button => button.setAttribute('aria-expanded', 'false'));
        if (!installed && !disposed) {
            const target = opener?.isConnected ? opener : root.querySelector<HTMLButtonElement>('[data-install-open]');
            target?.focus();
        }
    };

    const showHelp = (): void => {
        if (installed || disposed) return;
        if (!help.open) {
            if (typeof help.showModal === 'function') help.showModal();
            else help.setAttribute('open', '');
        }
        syncControls();
        close.focus();
    };

    const hideHelp = (): void => {
        if (!help.open) return;
        if (typeof help.close === 'function') help.close();
        else { help.removeAttribute('open'); onClose(); }
    };

    const onInstalled = (): void => {
        installed = true;
        deferredPrompt = null;
        syncControls();
        hideHelp();
    };

    const onBeforeInstallPrompt = (event: Event): void => {
        if (installed) return;
        event.preventDefault();
        deferredPrompt = event as BeforeInstallPromptEvent;
        syncControls();
    };

    const onOpen = (): void => {
        if (busy || installed) return;
        if (feedback) feedback.textContent = '';
        const promptEvent = deferredPrompt;

        if (!promptEvent) {
            showHelp();
            return;
        }

        deferredPrompt = null;
        busy = true;
        syncControls();

        void (async () => {
            try {
                await promptEvent.prompt();
                const choice = await promptEvent.userChoice;
                if (!disposed && choice.outcome === 'accepted') onInstalled();
            } catch {
                if (!disposed) {
                    if (feedback) feedback.textContent = "Your browser couldn't open the installer. Use the steps below.";
                    showHelp();
                }
            } finally {
                busy = false;
                if (!disposed) syncControls();
            }
        })();
    };

    const onClick = (event: Event): void => {
        const target = event.target instanceof Element
            ? event.target.closest<HTMLButtonElement>('[data-install-open], [data-install-close], [data-install-native], [data-install-platform]') : null;
        if (!target || !root.contains(target)) return;
        if (target.hasAttribute('data-install-close')) {
            hideHelp();
        } else if (target.hasAttribute('data-install-platform')) {
            const platform = target.dataset.installPlatform;
            if (platform === 'android' || platform === 'ios' || platform === 'desktop') choosePlatform(platform);
        } else {
            if (target.hasAttribute('data-install-open')) opener = target;
            onOpen();
        }
    };

    const onCancel = (event: Event): void => {
        event.preventDefault();
        hideHelp();
    };

    const onDisplayChange = (): void => {
        if (display?.matches) onInstalled();
    };

    syncControls();
    window.addEventListener('beforeinstallprompt', onBeforeInstallPrompt);
    window.addEventListener('appinstalled', onInstalled);
    display?.addEventListener?.('change', onDisplayChange);
    root.addEventListener('click', onClick);
    help.addEventListener('cancel', onCancel);
    help.addEventListener('close', onClose);

    return () => {
        disposed = true;
        window.removeEventListener('beforeinstallprompt', onBeforeInstallPrompt);
        window.removeEventListener('appinstalled', onInstalled);
        display?.removeEventListener?.('change', onDisplayChange);
        root.removeEventListener('click', onClick);
        help.removeEventListener('cancel', onCancel);
        help.removeEventListener('close', onClose);
        hideHelp();
        delete doc.documentElement.dataset.appInstall;
    };
}
