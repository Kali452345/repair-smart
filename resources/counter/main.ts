import { CounterController } from './app';
import { initInstallGuidance } from './install';
import { initOfflineReadiness } from './offline';
import { initReleaseDiscovery } from './release';
import { createTabTransport, UpdateCoordinator } from './tabs';

const root = document.querySelector<HTMLElement>('#counter-root');

if (!root) {
    throw new Error('Counter root element is missing.');
}

const controller = new CounterController(root);
window.addEventListener('beforeunload', (event) => {
    if (controller.hasTransientUnlock()) { event.preventDefault(); event.returnValue = ''; }
});
const transport = createTabTransport();
const coordinator = transport
    ? new UpdateCoordinator({
        transport,
        isBusy: () => controller.isBusyForUpdate(),
        onActivated: () => window.location.reload(),
    })
    : null;

coordinator?.start();

initInstallGuidance();
void initOfflineReadiness();
void initReleaseDiscovery(document, {
    prepareForUpdate: () => controller.prepareForUpdate(),
    resumeAfterUpdateFailure: () => controller.resumeAfterUpdateFailure(),
    coordinator: coordinator ?? undefined,
});
void controller.start();
