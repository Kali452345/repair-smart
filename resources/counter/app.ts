import { renderShell } from './views/shell';

export function mountCounterShell(root: HTMLElement): void {
    root.innerHTML = renderShell();
    root.dataset.state = 'ready';
}
