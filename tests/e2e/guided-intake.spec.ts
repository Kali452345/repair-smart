import { readFileSync } from 'node:fs';
import { expect, test, type Page } from '@playwright/test';

const fixtures = JSON.parse(readFileSync('storage/framework/testing/e2e-fixtures.json', 'utf8'));

async function start(page: Page): Promise<void> {
    await page.goto('/login');
    await page.fill('#email', fixtures.owner);
    await page.fill('#password', fixtures.password);
    await page.locator('button[type="submit"]').click();
    await page.waitForURL('**/account');
    await page.goto('/counter');
    await page.waitForSelector('#counter-root[data-state="ready"]');
    await page.selectOption('[data-counter-branch]', fixtures.alpha_main);
    await page.waitForSelector('#counter-root[data-state="ready"]');
}

async function next(page: Page, step: number): Promise<void> {
    await page.locator('[data-intake-next]').click();
    await expect(page.locator('[data-intake-form]')).toHaveAttribute('data-intake-step', String(step));
}

async function newRepair(page: Page, name: string): Promise<void> {
    await page.locator('[data-counter-new-intake]').click();
    await page.fill('[name="customer_name"]', name);
    await next(page, 1);
    await page.fill('[name="device_type"]', 'phone');
    await page.fill('[name="device_brand"]', 'Example');
    await page.fill('[name="device_model"]', 'Guided Test');
    await next(page, 2);
    await page.fill('[name="complaint"]', 'Synthetic browser test');
    await next(page, 3);
}

async function expectViewport(page: Page, step: number): Promise<void> {
    for (const viewport of [{ width: 360, height: 800 }, { width: 1366, height: 768 }]) {
        await page.setViewportSize(viewport);
        expect(await page.evaluate(() => ({
            x: document.documentElement.scrollWidth <= innerWidth + 1,
            y: document.documentElement.scrollHeight <= innerHeight + 1,
        }))).toEqual({ x: true, y: true });
        const button = page.locator(step === 4 ? '[data-intake-submit]' : '[data-intake-next]');
        const rect = await button.boundingBox();
        expect(rect!.y).toBeGreaterThanOrEqual(0);
        expect(rect!.y + rect!.height).toBeLessThanOrEqual(viewport.height);
        expect(await page.locator('[data-wizard-content]').evaluate(element => element.scrollHeight <= element.clientHeight + 1)).toBe(true);
    }
}

test('return visit opens the existing repair and history without a new intake', async ({ page }) => {
    await start(page);
    let commands = 0;
    page.on('request', request => {
        if (request.url().endsWith('/commands') && request.method() === 'POST') commands++;
    });
    await page.locator('[data-counter-check-repair]').click();
    await expect(page.locator('[data-intake-form]')).toHaveCount(0);
    await page.locator('[data-visit-search]').fill('RS-000001');
    await page.locator('[data-visit-search-button]').click();
    await expect(page.locator('[data-visit-results] button')).toHaveCount(1);
    await page.locator('[data-visit-results] button').click();
    await page.getByRole('button', { name: 'History', exact: true }).click();
    await expect(page.locator('[data-repair-history]')).toContainText('Received');
    await expect(page.getByRole('heading', { name: 'RS-000001', exact: true })).toBeVisible();
    expect(commands).toBe(0);
});

test('PIN intake saves privately, reveals explicitly and leaves guest tracking clean', async ({ page, browser }) => {
    await start(page);
    await newRepair(page, 'Guided PIN Customer');
    await page.selectOption('[data-unlock-kind]', 'pin');
    await page.fill('[data-unlock-value]', '083752');
    await page.locator('[data-unlock-agreed]').check();
    await next(page, 4);
    await expect(page.locator('[data-intake-review]')).toContainText('Guided PIN Customer');
    await page.locator('[data-intake-submit]').click();
    await page.getByRole('button', { name: /^(Device & notes|Notes)$/ }).click();
    await expect(page.locator('[data-unlock-reveal]')).toBeVisible();
    await page.locator('[data-unlock-reveal]').click();
    await expect(page.locator('[data-unlock-value]')).toHaveValue('083752');
    await expect(page.locator('[data-unlock-value]')).toHaveAttribute('type', 'password');
    await page.getByRole('button', { name: 'Overview', exact: true }).click();
    await page.locator('[data-detail-get-link]').click();
    const url = await page.locator('[data-detail-share-url]').inputValue();
    const guest = await browser.newContext();
    const customer = await guest.newPage();
    await customer.goto(url);
    await expect(customer.locator('body')).not.toContainText('083752');
    await expect(customer.locator('body')).not.toContainText('Guided PIN Customer');
    await guest.close();
    await page.getByRole('button', { name: /^(Device & notes|Notes)$/ }).click();
    page.once('dialog', dialog => dialog.accept());
    await page.locator('[data-unlock-delete]').click();
    await expect(page.locator('[data-unlock-reveal]')).toHaveCount(0);
});

test('pattern drawing and draft resume retain progress without storing unlock values', async ({ page }) => {
    await start(page);
    await newRepair(page, 'Pattern Draft Customer');
    await page.selectOption('[data-unlock-kind]', 'pattern');
    const centers = await Promise.all([1, 3, 9].map(async dot => {
        const box = await page.locator(`[data-pattern-dot="${dot}"]`).boundingBox();
        return { x: box!.x + box!.width / 2, y: box!.y + box!.height / 2 };
    }));
    await page.mouse.move(centers[0].x, centers[0].y);
    await page.mouse.down();
    await page.mouse.move(centers[1].x, centers[1].y, { steps: 10 });
    await page.mouse.move(centers[2].x, centers[2].y, { steps: 10 });
    await page.mouse.up();
    await expect(page.locator('[data-pattern-status]')).toHaveText('5 dots selected');
    await page.locator('[data-pattern-clear]').click();
    for (const dot of [1, 3, 9]) await page.locator(`[data-pattern-dot="${dot}"]`).click();
    await expect(page.locator('[data-pattern-status]')).toHaveText('5 dots selected');
    await expectViewport(page, 3);
    await page.locator('[data-unlock-agreed]').check();
    await expect(page.locator('[data-draft-status]')).toContainText('saved');
    const drafts = await page.evaluate(async () => {
        const db = await new Promise<IDBDatabase>((resolve, reject) => {
            const request = indexedDB.open('repair-smart-counter');
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
        const rows = await new Promise<Array<{ payload: Record<string, unknown> }>>((resolve, reject) => {
            const request = db.transaction('drafts').objectStore('drafts').getAll();
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
        db.close();
        return rows;
    });
    expect(drafts.length).toBeGreaterThan(0);
    expect(drafts[0].payload.wizardStep).toBe(3);
    expect(Object.keys(drafts[0].payload).some(key => /unlock|pin|pattern/i.test(key))).toBe(false);
    page.once('dialog', dialog => dialog.accept());
    for (let attempt = 0; attempt < 3; attempt++) {
        await page.reload();
        await page.waitForSelector('#counter-root[data-state="ready"]', { timeout: 15000 });
        await expect(page.locator('[data-counter-new-intake]')).toBeEnabled();
        await page.locator('[data-counter-new-intake]').click();
        await expect(page.locator('[data-intake-form]')).toHaveAttribute('data-intake-step', '3');
        await expect(page.locator('[data-unlock-kind]')).toHaveValue('none');
    }
    await page.locator('[data-intake-prev]').click();
    await expect(page.locator('[name="complaint"]')).toHaveValue('Synthetic browser test');
    await next(page, 3);
    await page.selectOption('[data-unlock-kind]', 'pattern');
    for (const dot of [1, 3, 9]) await page.locator(`[data-pattern-dot="${dot}"]`).press('Space');
    await page.locator('[data-unlock-agreed]').check();
    await next(page, 4);
    await page.locator('[data-intake-submit]').click();
    await page.getByRole('button', { name: /^(Device & notes|Notes)$/ }).click();
    await page.locator('[data-unlock-reveal]').click();
    await expect(page.locator('[data-pattern-status]')).toHaveText('5 dots selected');
});

test('entry screens and every ordinary intake step fit mobile and desktop viewports', async ({ page }) => {
    for (const viewport of [{ width: 360, height: 800 }, { width: 1366, height: 768 }]) {
        await page.setViewportSize(viewport);
        for (const path of ['/', '/login']) {
            await page.goto(path);
            expect(await page.evaluate(() => ({
                x: document.documentElement.scrollWidth <= innerWidth + 1,
                y: document.documentElement.scrollHeight <= innerHeight + 1,
            }))).toEqual({ x: true, y: true });
        }
    }
    await start(page);
    await page.locator('[data-counter-new-intake]').click();
    await expectViewport(page, 0);
    await page.fill('[name="customer_name"]', 'Layout Customer');
    await next(page, 1);
    await expectViewport(page, 1);
    await page.fill('[name="device_type"]', 'phone');
    await page.fill('[name="device_brand"]', 'Example');
    await page.fill('[name="device_model"]', 'Layout Test');
    await next(page, 2);
    await expectViewport(page, 2);
    await page.fill('[name="complaint"]', 'Viewport test');
    await next(page, 3);
    await expectViewport(page, 3);
    await next(page, 4);
    await expectViewport(page, 4);
});
