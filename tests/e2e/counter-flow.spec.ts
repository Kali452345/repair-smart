import { readFileSync } from 'node:fs';
import { expect, test, type Page } from '@playwright/test';

interface E2eFixtures {
    password: string;
    shop: string;
    beta_shop: string;
    alpha_main: string;
    alpha_annex: string;
    beta_main: string;
    owner: string;
    beta_owner: string;
    main_desk: string;
    multi_shop_desk: string;
}

const fixtures = JSON.parse(
    readFileSync('storage/framework/testing/e2e-fixtures.json', 'utf8'),
) as E2eFixtures;

const longLabel = 'Under Diagnosis — awaiting technician inspection and customer approval';

async function signIn(page: Page, email: string): Promise<void> {
    await page.goto('/login');
    await page.fill('#email', email);
    await page.fill('#password', fixtures.password);
    await page.locator('button[type="submit"]').click();
    await page.waitForURL('**/account');
}

async function waitForCounter(page: Page): Promise<void> {
    await page.waitForSelector('#counter-root[data-state="ready"]');
}

async function selectAlphaMain(page: Page): Promise<void> {
    await page.selectOption('[data-counter-branch]', { label: 'Alpha Main' });
    await page.waitForFunction(() => {
        const ready = document.querySelector('#counter-root')?.getAttribute('data-state') === 'ready';
        const scope = document.querySelector('[data-counter-scope]')?.textContent ?? '';

        return ready && scope.includes('Alpha Main');
    });
}

async function activeStorageScopeKey(page: Page): Promise<string | null> {
    return page.evaluate(() => new Promise<string | null>((resolve, reject) => {
        const request = indexedDB.open('repair-smart-counter');

        request.onerror = () => reject(request.error);
        request.onsuccess = () => {
            const database = request.result;
            const transaction = database.transaction('metadata', 'readonly');
            const get = transaction.objectStore('metadata').get('active_scope_key');

            get.onsuccess = () => {
                resolve((get.result as { value?: string } | undefined)?.value ?? null);
                database.close();
            };
            get.onerror = () => reject(get.error);
        };
    }));
}

async function expectNoHorizontalOverflow(page: Page): Promise<void> {
    const overflow = await page.evaluate(
        () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
    );

    expect(overflow).toBeLessThanOrEqual(1);
}

test('anonymous counter shell asks for sign-in at 360 px', async ({ page }) => {
    await page.addInitScript(() => {
        window.addEventListener('beforeinstallprompt', (event) => {
            event.stopImmediatePropagation();
            event.preventDefault();
        }, true);
    });

    await page.goto('/counter');

    await expect(page.getByText('Repair Smart Counter').first()).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Sign in to the counter' })).toBeVisible();
    await expect(page.locator('#counter-root')).toHaveAttribute('data-state', 'unauthenticated');
    await expect(page.getByRole('link', { name: 'Staff sign-in' })).toHaveAttribute('href', '/login');
    await expect(page.locator('body')).not.toContainText('customer');

    const manifestResponse = await page.request.get('/counter/manifest.webmanifest');

    expect(manifestResponse.ok()).toBeTruthy();

    const manifest = await manifestResponse.json();

    expect(manifest.start_url).toBe('/counter');
    expect(manifest.scope).toBe('/counter');
    expect(manifest.display).toBe('standalone');
    expect(manifest.icons.length).toBeGreaterThanOrEqual(4);

    await expect(page.locator('[data-counter-install]')).toBeVisible();
    await page.locator('[data-install-open]').click();
    await expect(page.locator('[data-install-help]')).toBeVisible();
    await expect(page.locator('[data-install-help]')).toContainText('Add to Home screen');
});

test('counter service worker caches only allowed public counter assets', async ({ page }) => {
    await page.goto('/counter');
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]');

    await page.waitForFunction(
        () => navigator.serviceWorker.ready.then((registration) => Boolean(registration.active)).catch(() => false),
        null,
        { timeout: 20_000 },
    );
    await page.waitForFunction(() => navigator.serviceWorker.controller !== null, null, { timeout: 20_000 });
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 20_000 });

    await page.evaluate(async () => {
        await fetch('/api/counter/v1/session', { headers: { Accept: 'application/json' } });
        await fetch('/login', { credentials: 'same-origin' });
        await fetch('/s/alpha-repairs/t/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa');
        await fetch('/shop/alpha-repairs');
        await fetch('/counter/manifest.webmanifest');
    });

    const snapshot = await page.evaluate(async () => {
        const names = await caches.keys();
        const entries: Record<string, string[]> = {};

        for (const name of names) {
            const cache = await caches.open(name);
            entries[name] = (await cache.keys()).map((request) => new URL(request.url).pathname);
        }

        return { names, entries };
    });

    expect(snapshot.names).toContain('repair-smart-counter-shell-v1');
    expect(snapshot.names).toContain('repair-smart-counter-assets-v1');
    expect(snapshot.names).toContain('repair-smart-counter-meta-v1');

    const allPaths = Object.values(snapshot.entries).flat();
    const assets = allPaths.filter((path) => path.startsWith('/build/assets/'));
    const allowed = new Set([...assets, '/counter', '/build/counter-release.json']);

    expect(allPaths).toContain('/counter');
    expect(allPaths).toContain('/build/counter-release.json');
    expect(assets.length).toBeGreaterThanOrEqual(2);

    for (const path of allPaths) {
        expect(allowed.has(path)).toBe(true);
    }

    expect(allPaths.some((path) => path.startsWith('/api/'))).toBe(false);
    expect(allPaths.some((path) => path.startsWith('/s/'))).toBe(false);
    expect(allPaths.some((path) => path.startsWith('/shop/'))).toBe(false);
    expect(allPaths).not.toContain('/login');
    expect(allPaths).not.toContain('/counter/manifest.webmanifest');

    await page.evaluate(async () => {
        await caches.delete('repair-smart-counter-assets-v1');
    });

    await page.reload();
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 20_000 });

    const restoredAssets = await page.evaluate(async () => {
        const cache = await caches.open('repair-smart-counter-assets-v1');

        return (await cache.keys()).map((request) => new URL(request.url).pathname);
    });

    expect(restoredAssets.length).toBeGreaterThanOrEqual(2);
    expect(restoredAssets.every((path) => path.startsWith('/build/assets/'))).toBe(true);
});

test('counter warm start revalidates release metadata without asset bodies', async ({ page }) => {
    await page.goto('/counter');
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 20_000 });

    await page.evaluate(() => {
        const key = 'repair-smart.counter.release-check';
        const state = JSON.parse(localStorage.getItem(key) ?? '{}');
        state.checkedAt = 0;
        localStorage.setItem(key, JSON.stringify(state));
    });

    const assetResponses: Array<{ url: string; fromServiceWorker: boolean }> = [];
    const releaseResponse = page.waitForResponse((response) => response.url().includes('/counter/release.json'), {
        timeout: 20_000,
    });

    page.on('response', (response) => {
        if (response.url().includes('/build/assets/')) {
            assetResponses.push({ url: response.url(), fromServiceWorker: response.fromServiceWorker() });
        }
    });

    await page.reload();
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 20_000 });

    expect((await releaseResponse).status()).toBe(304);
    expect(assetResponses.every((response) => response.fromServiceWorker)).toBe(true);
});

test('counter prompts once for a newer release without changing the active cache', async ({ page }) => {
    await page.goto('/counter');
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 20_000 });

    const before = await page.evaluate(async () => {
        const cache = await caches.open('repair-smart-counter-assets-v1');

        return (await cache.keys()).map((request) => new URL(request.url).pathname).sort();
    });

    await page.route('**/counter/release.json', (route) => route.fulfill({
        status: 200,
        headers: {
            'Content-Type': 'application/json',
            ETag: '"new-release"',
        },
        body: JSON.stringify({
            release: `sha256-${'b'.repeat(64)}`,
            shell_url: '/counter',
            api_version: 'v1',
            assets: [],
            total_bytes: 0,
        }),
    }));

    await page.evaluate(() => {
        const key = 'repair-smart.counter.release-check';
        const state = JSON.parse(localStorage.getItem(key) ?? '{}');
        state.checkedAt = 0;
        localStorage.setItem(key, JSON.stringify(state));
    });

    await page.reload();
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await expect(page.locator('[data-counter-update]')).toBeVisible({ timeout: 20_000 });
    await expect(page.locator('[data-update-status]')).toContainText('A new counter version is available');

    const after = await page.evaluate(async () => {
        const cache = await caches.open('repair-smart-counter-assets-v1');

        return (await cache.keys()).map((request) => new URL(request.url).pathname).sort();
    });

    expect(after).toEqual(before);

    await page.locator('[data-update-dismiss]').click();
    await expect(page.locator('[data-counter-update]')).toBeHidden();

    await page.evaluate(() => {
        const key = 'repair-smart.counter.release-check';
        const state = JSON.parse(localStorage.getItem(key) ?? '{}');
        state.checkedAt = 0;
        localStorage.setItem(key, JSON.stringify(state));
    });

    await page.reload();
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await expect(page.locator('[data-counter-update]')).toBeHidden();

    await page.unroute('**/counter/release.json');
});

test('counter reopens offline into the remembered branch with a valid lease', async ({ page, context }) => {
    await signIn(page, fixtures.owner);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);
    await expect(page.locator('[data-storage-status]')).toContainText('Device storage ready');
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 20_000 });
    await expect(page.locator('[data-queue-row]').first()).toBeVisible();

    await page.close();
    await context.setOffline(true);

    const offlinePage = await context.newPage();
    await offlinePage.goto('/counter');
    await offlinePage.waitForSelector('#counter-root[data-state="ready"]', { timeout: 20_000 });
    await expect(offlinePage.locator('[data-counter-scope]')).toContainText('Alpha Main');
    await expect(offlinePage.locator('[data-offline-banner]')).toBeVisible();
    await expect(offlinePage.locator('[data-queue-row]').first()).toBeVisible();

    await context.setOffline(false);
    await offlinePage.close();
});

test('front desk sees only the granted branch and is denied another branch', async ({ page }) => {
    await signIn(page, fixtures.main_desk);
    await page.goto('/counter');
    await waitForCounter(page);

    await expect(page.locator('[data-counter-scope]')).toContainText('Alpha Main');
    await expect(page.locator('[data-counter-shop] option')).toHaveCount(1);
    await expect(page.locator('[data-counter-branch] option')).toHaveCount(1);
    await expect(page.locator('[data-counter-branch] option').first()).toHaveText('Alpha Main');

    const deniedStatus = await page.evaluate(async (url) => {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });

        return response.status;
    }, `/api/counter/v1/shops/alpha-repairs/branches/${fixtures.alpha_annex}/bootstrap`);

    expect(deniedStatus).toBe(403);

    await page.locator('[data-counter-search]').focus();
    await page.keyboard.type('no-such-job');
    await expect(page.locator('[data-empty-filter]')).toBeVisible();
    await expectNoHorizontalOverflow(page);

    await page.locator('[data-counter-clear-filters]').focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('[data-empty-filter]')).toBeHidden();
    await expect(page.locator('[data-queue-row]:visible').first()).toBeVisible();
});

test('owner completes intake, status update, tracking link and logout', async ({ page, browser }) => {
    await signIn(page, fixtures.owner);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);
    await expect(page.locator('[data-storage-status]')).toContainText('Device storage ready');

    const activeScopeKey = await activeStorageScopeKey(page);

    expect(activeScopeKey).toContain(fixtures.alpha_main);
    expect(activeScopeKey).not.toContain(fixtures.alpha_annex);

    // Keyboard order: header sign-out -> New intake.
    await page.locator('[data-counter-signout]').focus();
    await page.keyboard.press('Tab');
    await expect(page.locator('[data-counter-new-intake]')).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(page.locator('[data-intake-form]')).toBeVisible();

    await page.fill('[name="customer_name"]', 'Browser Flow Customer');
    await page.fill('[name="customer_phone"]', '');
    await page.fill('[name="device_type"]', 'phone');
    await page.fill('[name="device_brand"]', 'Example');
    await page.fill('[name="device_model"]', 'Browser Demo');
    await page.fill('[name="complaint"]', 'Will not charge');
    await page.locator('[data-intake-submit]').focus();
    await page.keyboard.press('Enter');

    await expect(page.locator('[data-detail-notice]')).toContainText(/Repair RS-\d+ saved/);
    await expect(page.locator('[data-detail-notice]')).toHaveAttribute('role', 'status');
    await expect(page.locator('[data-detail-get-link]')).toBeVisible();

    // Keyboard order: Back to queue -> first status action.
    await page.locator('[data-detail-back]').focus();
    await page.keyboard.press('Tab');
    await expect(page.locator('[data-counter-transition="diagnosing"]')).toBeFocused();
    await page.keyboard.press('Enter');

    await expect(page.locator('[data-detail-notice]')).toContainText('is now Under Diagnosis');
    await expect(page.locator('#counter-root')).toContainText('Version 2');
    await expect(page.locator('#counter-root')).toContainText(longLabel);
    await expectNoHorizontalOverflow(page);

    await page.locator('[data-detail-get-link]').focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('[data-detail-share-feedback]')).toContainText('Tracking link copied');
    await expect(page.locator('[data-detail-share-feedback]')).toHaveAttribute('role', 'status');

    const trackingUrl = await page.evaluate(() => navigator.clipboard.readText());

    expect(trackingUrl).toMatch(/\/s\/alpha-repairs\/t\/[A-Za-z0-9_-]{32}$/);

    const guest = await browser.newContext({ viewport: { width: 360, height: 800 } });
    const guestPage = await guest.newPage();
    await guestPage.goto(trackingUrl);
    await expect(guestPage.locator('h1')).toHaveText('Under Diagnosis');
    await expect(guestPage.locator('body')).toContainText('Alpha Repairs');
    await expect(guestPage.locator('body')).not.toContainText('Browser Flow Customer');
    await guest.close();

    await page.locator('[data-detail-back]').click();
    await waitForCounter(page);
    await expect(page.locator('[data-queue-row]').filter({ hasText: longLabel }).first()).toBeVisible();
    await expectNoHorizontalOverflow(page);

    await page.locator('[data-counter-signout]').click();
    await expect(page.locator('#counter-root')).toHaveAttribute('data-state', 'unauthenticated');
    await expect(page.getByRole('heading', { name: 'Sign in to the counter' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Staff sign-in' })).toHaveAttribute('href', '/login');
});

test('offline intake survives a reload and syncs when reconnected', async ({ page }) => {
    await signIn(page, fixtures.owner);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);

    await page.context().setOffline(true);
    await page.click('[data-counter-new-intake]');
    await expect(page.locator('[data-intake-form]')).toBeVisible();
    await page.fill('[name="customer_name"]', 'Offline Browser Customer');
    await page.fill('[name="device_type"]', 'phone');
    await page.fill('[name="device_brand"]', 'Example');
    await page.fill('[name="device_model"]', 'Offline Demo');
    await page.fill('[name="complaint"]', 'No power');
    await page.locator('[data-intake-submit]').click();

    await expect(page.locator('#counter-root')).toContainText('Pending sync');
    await expect(page.locator('#counter-root')).toContainText(/LOCAL-[A-F0-9]{6}/);
    await expect(page.locator('#counter-root')).toContainText('saved on this device');
    await expect(page.locator('[data-detail-share-url]')).toHaveCount(0);
    await expect(page.locator('[data-counter-transition]')).toHaveCount(0);

    await page.context().setOffline(false);

    await expect(page.locator('#counter-root')).not.toContainText('Pending sync', { timeout: 20_000 });
    await expect(page.locator('#counter-root')).not.toContainText(/LOCAL-[A-F0-9]{6}/);

    await page.reload();
    await waitForCounter(page);

    await expect(page.locator('#counter-root')).not.toContainText('Pending sync', { timeout: 20_000 });
    await expect(page.locator('#counter-root')).not.toContainText(/LOCAL-[A-F0-9]{6}/);

    const commandStates = await page.evaluate(() => new Promise<string[]>((resolve, reject) => {
        const request = indexedDB.open('repair-smart-counter');

        request.onerror = () => reject(request.error);
        request.onsuccess = () => {
            const database = request.result;
            const transaction = database.transaction('commands', 'readonly');
            const getAll = transaction.objectStore('commands').getAll();

            getAll.onsuccess = () => {
                resolve((getAll.result as Array<{ state: string }>).map((command) => command.state));
                database.close();
            };
            getAll.onerror = () => reject(getAll.error);
        };
    }));

    expect(commandStates).toContain('accepted');
});
