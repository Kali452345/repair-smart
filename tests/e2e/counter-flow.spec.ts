import { createHash } from 'node:crypto';
import { readFileSync, readdirSync } from 'node:fs';
import { devices, expect, test, type Page } from '@playwright/test';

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

interface ReleaseDescriptorLike {
    release: string;
    shell_url: string;
    api_version: string;
    assets: Array<{ url: string; bytes: number; sha256: string; type: string }>;
    total_bytes: number;
}

function successfulUpdateDescriptor(): { descriptor: ReleaseDescriptorLike; newAssetUrl: string } {
    const current = JSON.parse(readFileSync('public/build/counter-release.json', 'utf8')) as ReleaseDescriptorLike;
    const publicCss = readdirSync('public/build/assets').find((file) => file.startsWith('public-') && file.endsWith('.css'));

    if (! publicCss) {
        throw new Error('The E2E build is missing a public CSS asset.');
    }

    const contents = readFileSync(`public/build/assets/${publicCss}`);
    const newAssetUrl = `/build/assets/${publicCss}`;

    return {
        newAssetUrl,
        descriptor: {
            ...current,
            release: `sha256-${'c'.repeat(64)}`,
            assets: [
                ...current.assets,
                {
                    url: newAssetUrl,
                    bytes: contents.byteLength,
                    sha256: createHash('sha256').update(contents).digest('hex'),
                    type: 'style',
                },
            ],
            total_bytes: current.total_bytes + contents.byteLength,
        },
    };
}

function failedUpdateDescriptor(): ReleaseDescriptorLike {
    const current = JSON.parse(readFileSync('public/build/counter-release.json', 'utf8')) as ReleaseDescriptorLike;

    return {
        ...current,
        release: `sha256-${'d'.repeat(64)}`,
        assets: [
            ...current.assets,
            {
                url: '/build/assets/missing-update.js',
                bytes: 10,
                sha256: 'e'.repeat(64),
                type: 'script',
            },
        ],
    };
}

async function readCounterCommands(page: Page): Promise<Array<Record<string, any>>> {
    return page.evaluate(() => new Promise<Array<Record<string, any>>>((resolve, reject) => {
        const request = indexedDB.open('repair-smart-counter');

        request.onerror = () => reject(request.error);
        request.onsuccess = () => {
            const database = request.result;
            const transaction = database.transaction('commands', 'readonly');
            const getAll = transaction.objectStore('commands').getAll();

            getAll.onsuccess = () => {
                resolve(getAll.result as Array<Record<string, any>>);
                database.close();
            };
            getAll.onerror = () => reject(getAll.error);
        };
    }));
}

async function readCounterReceipts(page: Page): Promise<Array<Record<string, any>>> {
    return page.evaluate(() => new Promise<Array<Record<string, any>>>((resolve, reject) => {
        const request = indexedDB.open('repair-smart-counter');

        request.onerror = () => reject(request.error);
        request.onsuccess = () => {
            const database = request.result;
            const transaction = database.transaction('receipts', 'readonly');
            const getAll = transaction.objectStore('receipts').getAll();

            getAll.onsuccess = () => {
                resolve(getAll.result as Array<Record<string, any>>);
                database.close();
            };
            getAll.onerror = () => reject(getAll.error);
        };
    }));
}

async function readCounterDrafts(page: Page): Promise<Array<Record<string, any>>> {
    return page.evaluate(() => new Promise<Array<Record<string, any>>>((resolve, reject) => {
        const request = indexedDB.open('repair-smart-counter');

        request.onerror = () => reject(request.error);
        request.onsuccess = () => {
            const database = request.result;
            const transaction = database.transaction('drafts', 'readonly');
            const getAll = transaction.objectStore('drafts').getAll();

            getAll.onsuccess = () => {
                resolve(getAll.result as Array<Record<string, any>>);
                database.close();
            };
            getAll.onerror = () => reject(getAll.error);
        };
    }));
}

async function setCommandNextAttempt(page: Page, opId: string, nextAttemptAt: string | null): Promise<void> {
    await page.evaluate(({ opId, nextAttemptAt }) => new Promise<void>((resolve, reject) => {
        const request = indexedDB.open('repair-smart-counter');

        request.onerror = () => reject(request.error);
        request.onsuccess = () => {
            const database = request.result;
            const transaction = database.transaction('commands', 'readwrite');
            const store = transaction.objectStore('commands');
            const getAll = store.getAll();

            getAll.onsuccess = () => {
                const command = (getAll.result as Array<Record<string, any>>).find((candidate) => candidate.opId === opId);

                if (command) {
                    store.put({ ...command, nextAttemptAt });
                }
            };
            transaction.oncomplete = () => {
                database.close();
                resolve();
            };
            transaction.onerror = () => reject(transaction.error);
        };
    }), { opId, nextAttemptAt });
}

async function intakeStep(page: Page, step: number): Promise<void> {
    const form = page.locator('[data-intake-form]');
    let current = Number(await form.getAttribute('data-intake-step'));
    while (current > step) { await page.locator('[data-intake-prev]').click(); current--; }
    while (current < step) { await page.locator('[data-intake-next]').click(); current++; }
    await expect(form).toHaveAttribute('data-intake-step', String(step));
}

async function fillIntakeForUpdate(page: Page, customerName: string): Promise<void> {
    await page.fill('[name="customer_name"]', customerName);
    await page.fill('[name="customer_phone"]', '');
    await intakeStep(page, 1);
    await page.fill('[name="device_type"]', 'phone');
    await page.fill('[name="device_brand"]', 'Example');
    await page.fill('[name="device_model"]', 'Update Demo');
    await intakeStep(page, 2);
    await page.fill('[name="complaint"]', 'No power');
    await intakeStep(page, 4);
}

async function triggerReleaseCheck(page: Page): Promise<void> {
    await page.evaluate(() => {
        const key = 'repair-smart.counter.release-check';
        const state = JSON.parse(localStorage.getItem(key) ?? '{}');
        state.checkedAt = 0;
        delete state.promptedRelease;
        delete state.dismissedRelease;
        localStorage.setItem(key, JSON.stringify(state));
    });
    await page.evaluate(() => window.dispatchEvent(new Event('focus')));
}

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
    await expect(page.getByRole('link', { name: 'Staff sign-in' })).toHaveAttribute('href', '/login?return_to=/counter');
    await expect(page.locator('body')).not.toContainText('customer');

    const manifestResponse = await page.request.get('/counter/manifest.webmanifest');

    expect(manifestResponse.ok()).toBeTruthy();

    const manifest = await manifestResponse.json();

    expect(manifest.start_url).toBe('/counter');
    expect(manifest.scope).toBe('/');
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
        const meta = await caches.open('repair-smart-counter-meta-v1');
        const pointerResponse = await meta.match('/counter/active-release.json');
        const pointer = pointerResponse ? await pointerResponse.json() : null;

        for (const name of names) {
            const cache = await caches.open(name);
            entries[name] = (await cache.keys()).map((request) => new URL(request.url).pathname);
        }

        return { names, entries, pointer };
    });

    expect(snapshot.pointer.release).toMatch(/^sha256-[a-f0-9]{64}$/);
    expect(snapshot.pointer.shell_cache).toContain('repair-smart-counter-shell-');
    expect(snapshot.names).toContain(snapshot.pointer.shell_cache);
    expect(snapshot.names).toContain('repair-smart-counter-assets-v1');
    expect(snapshot.names).toContain('repair-smart-counter-meta-v1');

    const allPaths = Object.values(snapshot.entries).flat();
    const assets = allPaths.filter((path) => path.startsWith('/build/assets/'));
    const allowed = new Set([
        ...assets,
        '/counter',
        '/counter/active-release.json',
        `/counter/staged-release/${snapshot.pointer.release}.json`,
    ]);

    expect(allPaths).toContain('/counter');
    expect(allPaths).toContain('/counter/active-release.json');
    expect(allPaths).toContain(`/counter/staged-release/${snapshot.pointer.release}.json`);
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

test('counter stages and activates an update while preserving a pending job and draft', async ({ page }) => {
    await signIn(page, fixtures.owner);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 20_000 });

    await page.route('**/api/counter/v1/**/commands', (route) => route.abort());

    await page.click('[data-counter-new-intake]');
    await page.waitForSelector('[data-intake-form]');
    await fillIntakeForUpdate(page, 'Pending Update Customer');
    await page.click('[data-intake-submit]');
    await expect(page.locator('#counter-root')).toContainText('Pending sync', { timeout: 20_000 });

    await page.click('[data-counter-new-intake]');
    await page.waitForSelector('[data-intake-form]');
    await fillIntakeForUpdate(page, 'Draft During Update');
    await expect(page.locator('[data-draft-status]')).toContainText('Draft saved on this device.', { timeout: 20_000 });

    const pending = (await readCounterCommands(page)).find((command) => command.state === 'pending' && command.type === 'intake');

    expect(pending).toBeTruthy();

    await setCommandNextAttempt(page, pending!.opId, new Date(Date.now() + 60 * 60 * 1000).toISOString());
    await page.unroute('**/api/counter/v1/**/commands');

    const { descriptor, newAssetUrl } = successfulUpdateDescriptor();

    await page.route('**/counter/release.json', (route) => route.fulfill({
        status: 200,
        headers: { 'Content-Type': 'application/json', ETag: '"update-test"' },
        body: JSON.stringify(descriptor),
    }));

    await triggerReleaseCheck(page);
    await expect(page.locator('[data-counter-update]')).toBeVisible({ timeout: 20_000 });

    const navigation = page.waitForNavigation({ timeout: 60_000 });

    await page.click('[data-update-accept]');
    await navigation;
    await page.waitForSelector('#counter-root[data-state="ready"]', { timeout: 30_000 });
    await expect(page.locator('[data-counter-scope]')).toContainText('Alpha Main');

    const pointer = await page.evaluate(async () => {
        const meta = await caches.open('repair-smart-counter-meta-v1');
        const response = await meta.match('/counter/active-release.json');

        return response ? response.json() : null;
    });

    expect(pointer.release).toBe(descriptor.release);

    const assets = await page.evaluate(async () => {
        const cache = await caches.open('repair-smart-counter-assets-v1');

        return (await cache.keys()).map((request) => new URL(request.url).pathname);
    });

    expect(assets).toContain(newAssetUrl);

    const drafts = await readCounterDrafts(page);
    expect(drafts.some((draft) => draft.payload?.customerName === 'Draft During Update')).toBe(true);

    const pendingAfterReload = (await readCounterCommands(page)).find((command) => command.opId === pending!.opId);
    expect(pendingAfterReload?.state).toBe('pending');

    await expect(page.locator('[data-storage-status]')).toContainText('Device storage ready', { timeout: 20_000 });

    await setCommandNextAttempt(page, pending!.opId, null);

    await expect(async () => {
        const text = await page.locator('#counter-root').textContent();

        if (text?.includes('Pending sync')) {
            await page.click('[data-counter-sync]');
            await page.waitForTimeout(250);
        }

        await expect(page.locator('#counter-root')).not.toContainText('Pending sync', { timeout: 2_000 });
    }).toPass({ timeout: 30_000 });

    const commands = await readCounterCommands(page);
    const accepted = commands.find((command) => command.opId === pending!.opId);
    const receipts = (await readCounterReceipts(page)).filter((receipt) => receipt.opId === pending!.opId);

    expect(accepted?.state).toBe('accepted');
    expect(receipts).toHaveLength(1);
});

test('counter keeps the old build when an update asset cannot be downloaded', async ({ page }) => {
    await page.goto('/counter');
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 20_000 });

    const before = await page.evaluate(async () => {
        const meta = await caches.open('repair-smart-counter-meta-v1');
        const response = await meta.match('/counter/active-release.json');

        return response ? response.json() : null;
    });

    await page.route('**/counter/release.json', (route) => route.fulfill({
        status: 200,
        headers: { 'Content-Type': 'application/json', ETag: '"broken-update"' },
        body: JSON.stringify(failedUpdateDescriptor()),
    }));

    await triggerReleaseCheck(page);
    await expect(page.locator('[data-counter-update]')).toBeVisible({ timeout: 20_000 });
    await page.click('[data-update-accept]');
    await expect(page.locator('[data-update-status]')).toContainText('current version is unchanged', { timeout: 30_000 });

    const after = await page.evaluate(async () => {
        const meta = await caches.open('repair-smart-counter-meta-v1');
        const response = await meta.match('/counter/active-release.json');

        return response ? response.json() : null;
    });

    expect(after.release).toBe(before.release);
    await expect(page.locator('#counter-root')).toHaveAttribute('data-state', 'unauthenticated');
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready');
});

test('two counter tabs converge on one activated release', async ({ page, context }) => {
    const second = await context.newPage();

    await page.goto('/counter');
    await second.goto('/counter');
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await second.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 20_000 });
    await expect(second.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 20_000 });
    await page.waitForTimeout(300);

    const before = await page.evaluate(async () => {
        const meta = await caches.open('repair-smart-counter-meta-v1');
        const pointerResponse = await meta.match('/counter/active-release.json');
        const pointer = pointerResponse ? await pointerResponse.json() : null;
        const assets = await caches.open('repair-smart-counter-assets-v1');

        return {
            pointer,
            assets: (await assets.keys()).map((request) => new URL(request.url).pathname).sort(),
            cacheNames: await caches.keys(),
        };
    });

    const { descriptor } = successfulUpdateDescriptor();

    await context.route('**/counter/release.json', (route) => route.fulfill({
        status: 200,
        headers: { 'Content-Type': 'application/json', ETag: '"multi-tab-update"' },
        body: JSON.stringify(descriptor),
    }));

    await triggerReleaseCheck(page);
    await expect(page.locator('[data-counter-update]')).toBeVisible({ timeout: 20_000 });

    const loadA = page.waitForEvent('load', { timeout: 60_000 });
    const loadB = second.waitForEvent('load', { timeout: 60_000 });

    await page.click('[data-update-accept]');
    await loadA;
    await loadB;
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await second.waitForSelector('#counter-root[data-state="unauthenticated"]');

    for (const tab of [page, second]) {
        const pointer = await tab.evaluate(async () => {
            const meta = await caches.open('repair-smart-counter-meta-v1');
            const response = await meta.match('/counter/active-release.json');

            return response ? response.json() : null;
        });

        expect(pointer.release).toBe(descriptor.release);
        expect(pointer.previous_release).toBe(before.pointer.release);
        expect(pointer.previous_shell_cache).toBe(before.pointer.shell_cache);
    }

    const retained = await page.evaluate(async ({ shellCache, assets }) => {
        const names = await caches.keys();
        const assetCache = await caches.open('repair-smart-counter-assets-v1');
        const cachedAssets = (await assetCache.keys()).map((request) => new URL(request.url).pathname);

        return {
            shellRetained: names.includes(shellCache),
            assetsRetained: assets.every((url) => cachedAssets.includes(url)),
        };
    }, { shellCache: before.pointer.shell_cache, assets: before.assets });

    expect(retained.shellRetained).toBe(true);
    expect(retained.assetsRetained).toBe(true);

    await context.unroute('**/counter/release.json');
    await second.close();
});

test('an unresponsive counter tab defers the update until it can acknowledge', async ({ page, context }) => {
    const second = await context.newPage();

    await page.goto('/counter');
    await second.goto('/counter');
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await second.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 20_000 });
    await page.waitForTimeout(300);

    const before = await page.evaluate(async () => {
        const meta = await caches.open('repair-smart-counter-meta-v1');
        const response = await meta.match('/counter/active-release.json');

        return response ? response.json() : null;
    });

    const { descriptor } = successfulUpdateDescriptor();

    await context.route('**/counter/release.json', (route) => route.fulfill({
        status: 200,
        headers: { 'Content-Type': 'application/json', ETag: '"busy-tab-update"' },
        body: JSON.stringify(descriptor),
    }));

    // Block the second tab's main thread so it cannot acknowledge.
    const blocked = second.evaluate(() => {
        const end = Date.now() + 4000;

        while (Date.now() < end) {
            // Deliberately busy.
        }
    });

    await page.waitForTimeout(150);
    await triggerReleaseCheck(page);
    await expect(page.locator('[data-counter-update]')).toBeVisible({ timeout: 20_000 });
    await page.click('[data-update-accept]');
    await expect(page.locator('[data-update-status]')).toContainText('did not respond', { timeout: 30_000 });

    const deferred = await page.evaluate(async () => {
        const meta = await caches.open('repair-smart-counter-meta-v1');
        const response = await meta.match('/counter/active-release.json');

        return response ? response.json() : null;
    });

    expect(deferred.release).toBe(before.release);

    await blocked;

    const loadA = page.waitForEvent('load', { timeout: 60_000 });
    const loadB = second.waitForEvent('load', { timeout: 60_000 });

    await page.click('[data-update-accept]');
    await loadA;
    await loadB;
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]', { timeout: 60_000 });
    await second.waitForSelector('#counter-root[data-state="unauthenticated"]', { timeout: 60_000 });

    for (const tab of [page, second]) {
        const pointer = await tab.evaluate(async () => {
            const meta = await caches.open('repair-smart-counter-meta-v1');
            const response = await meta.match('/counter/active-release.json');

            return response ? response.json() : null;
        });

        expect(pointer.release).toBe(descriptor.release);
    }

    await context.unroute('**/counter/release.json');
    await second.close();
});

test('cache eviction does not report offline ready and recovers when reconnected', async ({ page, context }) => {
    test.setTimeout(60_000);
    await page.goto('/counter');
    await page.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 20_000 });

    await page.evaluate(async () => {
        for (const name of await caches.keys()) {
            await caches.delete(name);
        }
    });

    await context.setOffline(true);
    await page.evaluate(() => window.dispatchEvent(new Event('online')));

    await expect(page.locator('[data-offline-status]')).not.toContainText('Offline ready');
    await expect(page.locator('[data-offline-status]')).toContainText(/incomplete|unavailable/i, { timeout: 30_000 });
    await expect(page.locator('[data-offline-retry]')).toBeVisible();

    // Reconnecting fires the online handler, which repairs the cache without a click.
    await context.setOffline(false);
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 30_000 });
    await expect(page.locator('[data-offline-retry]')).toBeHidden();
});

test('mobile emulation reopens the counter offline from the installed-like shell', async ({ browser }) => {
    const context = await browser.newContext({ ...devices['Pixel 7'] });
    const page = await context.newPage();

    await signIn(page, fixtures.owner);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 30_000 });

    const manifest = await page.evaluate(async () => {
        const response = await fetch('/counter/manifest.webmanifest');
        const data = await response.json() as { display?: string; scope?: string };

        return { display: data.display, scope: data.scope };
    });

    expect(manifest).toEqual({ display: 'standalone', scope: '/' });

    await page.close();
    await context.setOffline(true);

    const offline = await context.newPage();
    await offline.goto('/counter');
    await offline.waitForSelector('#counter-root[data-state="ready"]', { timeout: 30_000 });
    await expect(offline.locator('[data-counter-scope]')).toContainText('Alpha Main');
    await expect(offline.locator('[data-offline-banner]')).toBeVisible();
    await expect(offline.locator('[data-queue-row]').first()).toBeVisible();

    await context.setOffline(false);
    await context.close();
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
    await expect(async () => {
        await page.locator('[data-counter-signout]').focus();
        await page.keyboard.press('Tab');
        await expect(page.locator('[data-counter-new-intake]')).toBeFocused({ timeout: 1_000 });
    }).toPass({ timeout: 10_000 });

    await page.keyboard.press('Enter');
    await expect(page.locator('[data-intake-form]')).toBeVisible();

    await page.fill('[name="customer_name"]', 'Browser Flow Customer');
    await page.fill('[name="customer_phone"]', '');
    await intakeStep(page, 1);
    await page.fill('[name="device_type"]', 'phone');
    await page.fill('[name="device_brand"]', 'Example');
    await page.fill('[name="device_model"]', 'Browser Demo');
    await intakeStep(page, 2);
    await page.fill('[name="complaint"]', 'Will not charge');
    await intakeStep(page, 4);
    await page.locator('[data-intake-submit]').focus();
    await page.keyboard.press('Enter');

    await expect(page.locator('[data-detail-notice]')).toContainText(/Repair RS-\d+ saved/);
    await expect(page.locator('[data-detail-notice]')).toHaveAttribute('role', 'status');
    await expect(page.locator('[data-detail-get-link]')).toBeVisible();

    // Keyboard order: Back to queue -> first status action.
    await page.locator('[data-detail-back]').focus();
    await page.keyboard.press('Tab');
    await expect(page.getByRole('button', { name: 'Overview', exact: true })).toBeFocused();
    await page.getByRole('button', { name: 'History', exact: true }).focus();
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
    await expect(guestPage.locator('[data-public-repair-status]')).toHaveText('Under Diagnosis');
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
    await expect(page.getByRole('link', { name: 'Staff sign-in' })).toHaveAttribute('href', '/login?return_to=/counter');
});

test('catalog picker searches and prefills a device at 360 px', async ({ page }) => {
    await signIn(page, fixtures.owner);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);

    await page.click('[data-counter-new-intake]');
    await expect(page.locator('[data-intake-form]')).toBeVisible();
    await page.fill('[name="customer_name"]', 'Catalog browser draft');
    await intakeStep(page, 1);
    await page.locator('[data-catalog-open]').click();
    await page.fill('[data-catalog-search]', 'Seeded Catalog');
    await expect(page.locator('[data-catalog-select]')).toContainText('Seeded Catalog Phone', { timeout: 20_000 });
    await expect(page.locator('[data-catalog-select] img')).toBeVisible();

    await page.locator('[data-catalog-select]').click();

    await expect(page.locator('[name="device_type"]')).toHaveValue('phone');
    await expect(page.locator('[name="device_brand"]')).toHaveValue('Example');
    await expect(page.locator('[name="device_model"]')).toHaveValue('Seeded Catalog Phone');
    await expect(page.locator('[name="catalog_device_id"]')).toHaveValue(/^[0-9a-f-]{36}$/);
    await expect(page.locator('[data-catalog-selected]')).toContainText('Selected catalog device');
    await expectNoHorizontalOverflow(page);
});

test('catalog online search and paging reach beyond 50 models without changing the selected intake', async ({ page }) => {
    await signIn(page, fixtures.owner);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);
    await page.click('[data-counter-new-intake]');
    await page.fill('[name="customer_name"]', 'Keep this draft');
    await expect(page.locator('[data-catalog-refresh]')).toBeEnabled();
    await intakeStep(page, 1);
    await page.locator('[data-catalog-open]').click();
    await page.locator('[data-catalog-brand="Infinix"]').click();
    await expect(page.locator('[data-catalog-page]')).toContainText('1–50 of 55');
    await page.locator('[data-catalog-next]').click();
    await expect(page.locator('[data-catalog-page]')).toContainText('51–55 of 55');
    await page.getByRole('button', { name: /Infinix E2E Review 055/ }).click();
    await expect(page.locator('[name="device_model"]')).toHaveValue('E2E Review 055');
    await page.locator('[data-catalog-open]').click();
    await page.locator('[data-catalog-search]').fill('TESTCODE1');
    await page.locator('[data-catalog-search]').press('Enter');
    await expect(page.locator('[data-catalog-page]')).toContainText('11 models');
    await expect(page.locator('[data-catalog-selected]')).toContainText('E2E Review 055');
    await expect(page.locator('[name="device_model"]')).toHaveValue('E2E Review 055');
    await expect(page.locator('[name="customer_name"]')).toHaveValue('Keep this draft');
    await page.setViewportSize({ width: 1440, height: 1000 });
    await expectNoHorizontalOverflow(page);
});

test('accessibility smoke: roles, focus, contrast and non-color status text', async ({ page }) => {
    await signIn(page, fixtures.owner);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);

    await expect(page.getByRole('heading', { name: 'Repair queue' })).toBeVisible();
    await expect(page.getByRole('combobox', { name: 'Shop' })).toBeVisible();
    await expect(page.getByRole('combobox', { name: 'Branch' })).toBeVisible();
    await expect(page.getByRole('searchbox', { name: 'Search this branch' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'New intake' })).toBeVisible();
    await expect(page.getByRole('status').first()).toBeVisible();
    await expect(page.locator('[data-storage-status]')).toContainText('Device storage ready');

    const newIntakeBox = await page.getByRole('button', { name: 'New intake' }).boundingBox();

    expect(newIntakeBox?.height ?? 0).toBeGreaterThanOrEqual(44);
    expect(newIntakeBox?.width ?? 0).toBeGreaterThanOrEqual(44);
    await expect(page.locator('[data-queue-row]').first()).toContainText(/Received|Under Diagnosis|Ready/);

    for (const selector of ['h1', '[data-counter-new-intake]', '[data-storage-status]']) {
        const ratio = await page.evaluate((target) => {
            const canvas = document.createElement('canvas');
            canvas.width = 1;
            canvas.height = 1;
            const context = canvas.getContext('2d');
            const resolve = (color: string): { rgb: number[]; alpha: number } => {
                if (!context) {
                    return { rgb: [0, 0, 0], alpha: 1 };
                }

                context.clearRect(0, 0, 1, 1);
                context.fillStyle = '#000000';
                context.fillStyle = color;
                context.fillRect(0, 0, 1, 1);
                const data = context.getImageData(0, 0, 1, 1).data;

                return {
                    rgb: [data[0], data[1], data[2]],
                    alpha: data[3] / 255,
                };
            };
            const channel = (value: number): number => {
                const normalized = value / 255;

                return normalized <= 0.03928
                    ? normalized / 12.92
                    : ((normalized + 0.055) / 1.055) ** 2.4;
            };
            const luminance = (rgb: number[]): number => 0.2126 * channel(rgb[0])
                + 0.7152 * channel(rgb[1])
                + 0.0722 * channel(rgb[2]);
            const element = document.querySelector<HTMLElement>(target);

            if (!element) {
                return 0;
            }

            const foreground = resolve(getComputedStyle(element).color);
            let backgroundElement: HTMLElement | null = element;
            let background = { rgb: [255, 255, 255], alpha: 1 };

            while (backgroundElement) {
                const candidate = resolve(getComputedStyle(backgroundElement).backgroundColor);

                if (candidate.alpha > 0) {
                    background = candidate;
                    break;
                }

                backgroundElement = backgroundElement.parentElement;
            }

            const lighter = Math.max(luminance(foreground.rgb), luminance(background.rgb));
            const darker = Math.min(luminance(foreground.rgb), luminance(background.rgb));

            return (lighter + 0.05) / (darker + 0.05);
        }, selector);

        expect(ratio, `contrast for ${selector}`).toBeGreaterThanOrEqual(4.5);
    }

    await expect(async () => {
        await page.locator('[data-counter-signout]').focus();
        await page.keyboard.press('Tab');
        await expect(page.locator('[data-counter-new-intake]')).toBeFocused({ timeout: 1_000 });
    }).toPass({ timeout: 10_000 });

    await page.locator('[data-counter-new-intake]').focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('[data-intake-form]')).toBeVisible();

    await page.locator('[data-intake-next]').click();
    await expect(page.locator('[name="customer_name"]')).toBeFocused();
    await expect(page.locator('[data-error-for="customer_name"]')).toHaveText('Enter the customer name.');
});

test('200% zoom keeps the counter usable at 360 px', async ({ page }) => {
    await signIn(page, fixtures.owner);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);

    await page.evaluate(() => {
        document.documentElement.style.zoom = '2';
    });

    await expectNoHorizontalOverflow(page);
    await expect(page.getByRole('button', { name: 'New intake' })).toBeVisible();
    await page.getByRole('button', { name: 'New intake' }).click();
    await expect(page.locator('[data-intake-form]')).toBeVisible();
    await expect(page.locator('[name="customer_name"]')).toBeVisible();
    await expectNoHorizontalOverflow(page);
    await page.locator('[data-intake-next]').scrollIntoViewIfNeeded();
    const nextBounds = await page.locator('[data-intake-next]').boundingBox();
    expect(nextBounds!.y + nextBounds!.height).toBeLessThanOrEqual(800);
    await page.locator('[data-intake-next]').click();
    await expect(page.locator('[name="customer_name"]')).toBeFocused();

    await page.evaluate(() => {
        document.documentElement.style.zoom = '';
    });
});

test('pending offline intake survives a tab close and syncs on reopen', async ({ page, context }) => {
    await signIn(page, fixtures.owner);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);

    await context.setOffline(true);
    await page.click('[data-counter-new-intake]');
    await expect(page.locator('[data-intake-form]')).toBeVisible();
    await page.fill('[name="customer_name"]', 'Tab Close Customer');
    await intakeStep(page, 1);
    await page.fill('[name="device_type"]', 'phone');
    await page.fill('[name="device_brand"]', 'Example');
    await page.fill('[name="device_model"]', 'Tab Close Demo');
    await intakeStep(page, 2);
    await page.fill('[name="complaint"]', 'No power');
    await intakeStep(page, 4);
    await page.locator('[data-intake-submit]').click();

    await expect(page.locator('#counter-root')).toContainText('Pending sync');
    await page.close();

    await context.setOffline(false);

    const reopened = await context.newPage();
    await reopened.goto('/counter');
    await reopened.waitForSelector('#counter-root[data-state="ready"]');
    await expect(reopened.locator('[data-counter-scope]')).toContainText('Alpha Main');
    await expect(reopened.locator('#counter-root')).not.toContainText('Pending sync', { timeout: 20_000 });

    const commands = await readCounterCommands(reopened);

    expect(commands.some((command) => command.state === 'accepted')).toBe(true);
});

test('discard local work requires confirmation and removes pending offline data', async ({ page, context }) => {
    await signIn(page, fixtures.owner);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);

    await context.setOffline(true);
    await page.click('[data-counter-new-intake]');
    await expect(page.locator('[data-intake-form]')).toBeVisible();
    await page.fill('[name="customer_name"]', 'Discard Customer');
    await intakeStep(page, 1);
    await page.fill('[name="device_type"]', 'phone');
    await page.fill('[name="device_brand"]', 'Example');
    await page.fill('[name="device_model"]', 'Discard Demo');
    await intakeStep(page, 2);
    await page.fill('[name="complaint"]', 'No power');
    await intakeStep(page, 4);
    await page.locator('[data-intake-submit]').click();

    await expect(page.locator('#counter-root')).toContainText('Pending sync');

    page.once('dialog', (dialog) => {
        void dialog.accept();
    });

    await page.click('[data-discard-work]');
    await expect(page.locator('#counter-root')).toContainText('Pending local work was discarded');

    await context.setOffline(false);
    await page.reload();
    await waitForCounter(page);

    await expect(page.locator('#counter-root')).not.toContainText('Pending sync');
    const commands = await readCounterCommands(page);

    expect(commands.filter((command) => !['accepted', 'resolved'].includes(command.state))).toHaveLength(0);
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
    await intakeStep(page, 1);
    await page.fill('[name="device_type"]', 'phone');
    await page.fill('[name="device_brand"]', 'Example');
    await page.fill('[name="device_model"]', 'Offline Demo');
    await intakeStep(page, 2);
    await page.fill('[name="complaint"]', 'No power');
    await intakeStep(page, 4);
    await page.locator('[data-intake-submit]').click();

    await expect(page.locator('#counter-root')).toContainText('Pending sync');
    await expect(page.locator('#counter-root')).toContainText(/LOCAL-[A-F0-9]{6}/);
    await expect(page.locator('#counter-root')).toContainText('saved on this device');
    await expect(page.locator('[data-detail-share-url]')).toHaveCount(0);
    await expect(page.locator('[data-counter-transition]')).toHaveCount(0);

    const backgroundSyncTags = await page.evaluate(async () => {
        const registration = await navigator.serviceWorker.ready;
        const sync = (registration as ServiceWorkerRegistration & {
            sync?: { getTags(): Promise<string[]> };
        }).sync;

        return sync ? await sync.getTags() : [];
    });

    expect(backgroundSyncTags).toEqual([]);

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

test('returning customer search reuses a device at mobile and desktop widths', async ({ page }) => {
    await signIn(page, fixtures.owner);
    await page.goto('/account');
    await page.getByRole('link', { name: 'Open repair counter' }).click();
    await waitForCounter(page);
    await selectAlphaMain(page);
    for (const width of [360, 1280]) {
        await page.setViewportSize({ width, height: 900 });
        await page.locator('[data-counter-new-intake]').click();
        await page.locator('[data-customer-mode][value="existing"]').check();
        await page.locator('[data-customer-search]').fill('Seeded');
        await page.locator('[data-customer-search-button]').click();
        const reuse = page.locator('[data-customer-search-results] button').filter({ hasText: 'Reuse device' }).first();
        await expect(reuse).toBeVisible();
        await reuse.click();
        await expect(page.locator('[name="customer_id"]')).not.toHaveValue('');
        await expect(page.locator('[name="device_id"]')).not.toHaveValue('');
        await expect(page.locator('[data-device-mode][value="existing"]')).toBeChecked();
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        await intakeStep(page, 2);
    await page.fill('[name="complaint"]', 'Returning device check');
        await intakeStep(page, 4);
    await page.locator('[data-intake-submit]').click();
        await expect(page.locator('[data-detail-notice]')).toContainText(/Repair RS-\d+ saved/);
        await page.locator('[data-detail-back]').click();
    }
});
