import { CounterController } from './app';
import { initInstallGuidance } from './install';

const root = document.querySelector<HTMLElement>('#counter-root');

if (!root) {
    throw new Error('Counter root element is missing.');
}

initInstallGuidance();
void new CounterController(root).start();
