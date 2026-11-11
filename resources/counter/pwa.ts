/**
 * Register the production counter service worker. Development builds skip
 * registration so Vite HMR assets never enter the offline cache.
 */
export async function registerCounterServiceWorker(force = false): Promise<ServiceWorkerRegistration | null> {
    if (! force && ! import.meta.env.PROD) {
        return null;
    }

    if (typeof navigator === 'undefined' || ! ('serviceWorker' in navigator)) {
        return null;
    }

    try {
        return await navigator.serviceWorker.register('/counter/sw.js', { scope: '/counter' });
    } catch {
        return null;
    }
}
