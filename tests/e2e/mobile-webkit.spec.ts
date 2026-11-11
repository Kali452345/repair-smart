import { readFileSync } from 'node:fs';
import { expect, test, type Page } from '@playwright/test';

interface E2eFixtures {
    password: string;
    owner: string;
}

const fixtures = JSON.parse(
    readFileSync('storage/framework/testing/e2e-fixtures.json', 'utf8'),
) as E2eFixtures;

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

test('WebKit iPhone reopens the counter offline in installed-like mode', async ({ page, context, browserName }) => {
    test.skip(browserName !== 'webkit', 'This focused check runs under WebKit.');

    await signIn(page, fixtures.owner);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 30_000 });

    const manifest = await page.evaluate(async () => {
        const response = await fetch('/counter/manifest.webmanifest');
        const data = await response.json() as { display?: string; scope?: string; start_url?: string };

        return { display: data.display, scope: data.scope, startUrl: data.start_url };
    });

    expect(manifest).toEqual({ display: 'standalone', scope: '/counter', startUrl: '/counter' });

    const beforeClose = await page.evaluate(async () => {
        const registration = await navigator.serviceWorker.ready;
        const sync = (registration as ServiceWorkerRegistration & {
            sync?: { getTags(): Promise<string[]> };
        }).sync;

        return {
            controller: Boolean(navigator.serviceWorker.controller),
            backgroundSyncTags: sync ? await sync.getTags() : [],
        };
    });

    expect(beforeClose.controller).toBe(true);
    expect(beforeClose.backgroundSyncTags).toEqual([]);

    await page.close();
    await context.setOffline(true);

    const offline = await context.newPage();
    await offline.goto('/counter');
    await offline.waitForSelector('#counter-root[data-state="ready"]', { timeout: 30_000 });
    await expect(offline.locator('[data-counter-scope]')).toContainText('Alpha Main');
    await expect(offline.locator('[data-offline-banner]')).toBeVisible();
    await expect(offline.locator('[data-queue-row]').first()).toBeVisible();

    const overflow = await offline.evaluate(
        () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
    );

    expect(overflow).toBeLessThanOrEqual(1);

    await context.setOffline(false);
});
