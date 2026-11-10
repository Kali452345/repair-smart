import { mountCounterShell } from './app';

const root = document.querySelector<HTMLElement>('#counter-root');

if (!root) {
    throw new Error('Counter root element is missing.');
}

mountCounterShell(root);
