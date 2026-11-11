import { CounterController } from './app';
import { initInstallGuidance } from './install';
import { initOfflineReadiness } from './offline';
import { initReleaseDiscovery } from './release';

const root = document.querySelector<HTMLElement>('#counter-root');

if (!root) {
    throw new Error('Counter root element is missing.');
}

const controller = new CounterController(root);

initInstallGuidance();
void initOfflineReadiness();
void initReleaseDiscovery(document, {
    prepareForUpdate: () => controller.prepareForUpdate(),
    resumeAfterUpdateFailure: () => controller.resumeAfterUpdateFailure(),
});
void controller.start();
