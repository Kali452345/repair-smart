import { CounterController } from './app';
import { initInstallGuidance } from './install';
import { initOfflineReadiness } from './offline';

const root = document.querySelector<HTMLElement>('#counter-root');

if (!root) {
    throw new Error('Counter root element is missing.');
}

initInstallGuidance();
void initOfflineReadiness();
void new CounterController(root).start();
