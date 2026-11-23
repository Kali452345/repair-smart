import { readFileSync } from 'node:fs';
import { expect, test, type Page } from '@playwright/test';

const fixtures = JSON.parse(readFileSync('storage/framework/testing/e2e-fixtures.json', 'utf8'));
const shots = process.env.COLLECTED_SHOTS_DIR;

async function noOverflow(page: Page): Promise<void> {
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
}

async function ready(page: Page): Promise<void> {
    await page.waitForSelector('#counter-root[data-state="ready"]');
}

async function signIn(page: Page): Promise<void> {
    await page.goto('/login');
    await page.fill('#email', fixtures.owner);
    await page.fill('#password', fixtures.password);
    await page.locator('button[type=submit]').click();
    await page.waitForURL('**/account');
    await page.goto('/counter');
    await ready(page);
    await page.selectOption('[data-counter-branch]', { label: 'Alpha Main' });
    await page.waitForFunction(() => document.querySelector('[data-counter-scope]')?.textContent?.includes('Alpha Main'));
    await ready(page);
}

async function step(page: Page, target: number): Promise<void> {
    const form = page.locator('[data-intake-form]');
    let current = Number(await form.getAttribute('data-intake-step'));
    while (current < target) { await page.locator('[data-intake-next]').click(); current++; }
    await expect(form).toHaveAttribute('data-intake-step', String(target));
}

async function shot(page: Page, name: string): Promise<void> {
    if (shots) await page.screenshot({ path: `${shots}/${name}.png`, fullPage: true });
}

test('a collected device moves to the Collected tab and stays findable, readable and offline-safe', async ({ page }) => {
    page.on('dialog', (dialog) => { void dialog.accept(); });
    await signIn(page);
    await shot(page, 'queue-before');

    await page.locator('[data-counter-new-intake]').click();
    await page.fill('[name="customer_name"]', 'Collected History Customer');
    await page.fill('[name="customer_phone"]', '');
    await step(page, 1);
    await page.fill('[name="device_type"]', 'phone');
    await page.fill('[name="device_brand"]', 'Example');
    await page.fill('[name="device_model"]', 'Handover Demo');
    await step(page, 2);
    await page.fill('[name="complaint"]', 'Cracked screen');
    await step(page, 4);
    await page.locator('[data-intake-submit]').click();
    await expect(page.locator('[data-detail-notice]')).toContainText(/Repair RS-\d+ saved/);
    await expect(page.locator('.detail-workspace h1')).toHaveText(/^RS-\d+$/);
    const reference = (await page.locator('.detail-workspace h1').innerText()).trim();

    for (const status of ['diagnosing', 'in_progress', 'testing', 'ready', 'collected']) {
        await page.locator(`[data-counter-transition="${status}"]`).click();
        // The clicked action disappears once the server accepts the transition.
        await expect(page.locator(`[data-counter-transition="${status}"]`)).toHaveCount(0);
    }

    await expect(page.locator('[data-collected-note]')).toContainText('Handed over to the customer');
    await expect(page.locator('[data-detail-notice]')).toContainText('stays under Collected');
    await expect(page.locator('[data-counter-transition]')).toHaveCount(0);
    await noOverflow(page);
    await shot(page, 'detail-collected');

    // Back to the queue lands on the Collected tab so the handover is visible immediately.
    await page.locator('[data-detail-back]').click();
    await ready(page);
    await expect(page.locator('[data-queue-view="collected"]')).toHaveAttribute('aria-pressed', 'true');
    const row = page.locator('[data-queue-row]:visible').filter({ hasText: reference });
    await expect(row).toBeVisible();
    await expect(row).toContainText('Collected');
    await noOverflow(page);
    await shot(page, 'queue-collected-tab');

    await page.locator('[data-queue-view="active"]').click();
    await expect(page.locator('[data-queue-row]:visible').filter({ hasText: reference })).toHaveCount(0);

    // The record survives a reload (server bootstrap), not just the optimistic local cache.
    await page.reload();
    await ready(page);
    await page.locator('[data-queue-view="collected"]').click();
    await expect(page.locator('[data-queue-row]:visible').filter({ hasText: reference })).toBeVisible();

    if (shots) {
        await page.screenshot({ path: `${shots}/queue-viewport-360.png` });
        await page.setViewportSize({ width: 1366, height: 768 });
        await page.screenshot({ path: `${shots}/queue-viewport-1366.png` });
        await noOverflow(page);
        await page.setViewportSize({ width: 360, height: 800 });
    }

    // Opening it shows history and no actions.
    await page.locator('[data-queue-row]:visible').filter({ hasText: reference }).click();
    await expect(page.locator('[data-collected-note]')).toBeVisible();
    await page.getByRole('button', { name: 'History', exact: true }).click();
    await expect(page.locator('[data-repair-history] li').last()).toContainText('Collected');
    await shot(page, 'detail-history');
});
