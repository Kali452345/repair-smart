interface BeforeInstallPromptEvent extends Event {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed'; platform: string }>;
}

type NavigatorWithStandalone = Navigator & { standalone?: boolean };

/**
 * Show install guidance on the counter shell. When the browser supplies an
 * install prompt, use it only after an explicit click. Otherwise open the
 * platform instructions so the fallback works without a prompt.
 */
export function initInstallGuidance(root: ParentNode = document): () => void {
    const container = root.querySelector<HTMLElement>('[data-counter-install]');
    const open = root.querySelector<HTMLButtonElement>('[data-install-open]');
    const help = root.querySelector<HTMLElement>('[data-install-help]');
    const close = root.querySelector<HTMLButtonElement>('[data-install-close]');

    if (!container || !open || !help || !close) {
        return () => {};
    }

    const standalone = (typeof window.matchMedia === 'function'
        && window.matchMedia('(display-mode: standalone)').matches)
        || (navigator as NavigatorWithStandalone).standalone === true;

    if (standalone) {
        container.hidden = true;

        return () => {};
    }

    container.hidden = false;

    let deferredPrompt: BeforeInstallPromptEvent | null = null;

    const showHelp = (): void => {
        help.hidden = false;
        open.setAttribute('aria-expanded', 'true');
        close.focus();
    };

    const hideHelp = (): void => {
        help.hidden = true;
        open.setAttribute('aria-expanded', 'false');
        open.focus();
    };

    const onBeforeInstallPrompt = (event: Event): void => {
        event.preventDefault();
        deferredPrompt = event as BeforeInstallPromptEvent;
    };

    const onOpen = (): void => {
        const promptEvent = deferredPrompt;

        if (!promptEvent) {
            showHelp();

            return;
        }

        deferredPrompt = null;

        void (async () => {
            try {
                await promptEvent.prompt();
                const choice = await promptEvent.userChoice;

                if (choice.outcome === 'accepted') {
                    container.hidden = true;
                }

                return;
            } catch {
                // Fall back to the platform instructions.
            }

            showHelp();
        })();
    };

    const onClose = (): void => hideHelp();

    const onKeydown = (event: KeyboardEvent): void => {
        if (event.key === 'Escape' && ! help.hidden) {
            hideHelp();
        }
    };

    const onInstalled = (): void => {
        container.hidden = true;
    };

    window.addEventListener('beforeinstallprompt', onBeforeInstallPrompt);
    window.addEventListener('appinstalled', onInstalled);
    open.addEventListener('click', onOpen);
    close.addEventListener('click', onClose);
    help.addEventListener('keydown', onKeydown);

    return () => {
        window.removeEventListener('beforeinstallprompt', onBeforeInstallPrompt);
        window.removeEventListener('appinstalled', onInstalled);
        open.removeEventListener('click', onOpen);
        close.removeEventListener('click', onClose);
        help.removeEventListener('keydown', onKeydown);
    };
}
