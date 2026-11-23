import { readFileSync } from 'node:fs';
import { mkdirSync } from 'node:fs';
import { expect, test, type Page } from '@playwright/test';

const fixtures = JSON.parse(readFileSync('storage/framework/testing/e2e-fixtures.json', 'utf8'));

async function signIn(page: Page, email: string): Promise<void> {
    await page.goto('/login');
    await page.fill('#email', email);
    await page.fill('#password', fixtures.password);
    await page.locator('button[type="submit"]').click();
    await page.waitForURL('**/account');
    await page.goto('/counter');
    await page.waitForSelector('#counter-root[data-state="ready"]');
}

async function next(page: Page, step: number): Promise<void> {
    await page.locator('[data-intake-next]').click();
    await expect(page.locator('[data-intake-form]')).toHaveAttribute('data-intake-step', String(step));
}

async function noHorizontalOverflow(page: Page): Promise<void> {
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
}

test.describe('catalog search and device labels', () => {
    test.use({ serviceWorkers: 'block' }); // Native request interception must see the held API response.
    test('device-code search saves the actual code and opens private thermal labels with a no-printer path', async ({ page, browserName }) => {
        await signIn(page, fixtures.owner);
        await page.selectOption('[data-counter-branch]', fixtures.alpha_main);
        await expect(page.locator('[data-counter-scope]')).toContainText('Alpha Main');
        let releaseInitial!: () => void;
        let initialReceived!: () => void;
        const initialHeld = new Promise<void>(resolve => { initialReceived = resolve; });
        const initialReleased = new Promise<void>(resolve => { releaseInitial = resolve; });
        let held = false;
        await page.route(/\/api\/counter\/v1\/catalog(?:\?|$)/, async route => {
            if (!held && !new URL(route.request().url()).searchParams.get('q')) {
                held = true;
                const actual = await route.fetch();
                initialReceived();
                await initialReleased;
                await route.fulfill({ response: actual });
            } else await route.continue();
        });
        await page.locator('[data-counter-new-intake]').click();
        await page.fill('[name="customer_name"]', 'Label Browser Customer');
        await next(page, 1);
        await expect(page.locator('[data-device-search]')).toBeVisible();
        await expect.poll(() => held).toBe(true);
        await initialHeld;
        await page.fill('[data-device-search]', 'CG6j');
        await page.locator('[data-device-search]').press('Enter');
        await expect(page.locator('[data-catalog-results]')).toContainText('CG6j');
        const initialFinished = page.waitForEvent('requestfinished', { predicate: request => request.url().includes('/api/counter/v1/catalog') && !new URL(request.url()).searchParams.get('q') });
        releaseInitial();
        await initialFinished;
        await expect(page.locator('[data-catalog-results]')).toContainText('CG6j');
        for (const viewport of [{ width: 360, height: 800 }, { width: 1366, height: 768 }]) {
            await page.setViewportSize(viewport);
            await noHorizontalOverflow(page);
            expect(await page.locator('[data-wizard-content]').evaluate(element => element.scrollHeight <= element.clientHeight + 1)).toBe(true);
        }
        await page.locator('[data-catalog-select]').filter({ hasText: 'CAMON 17' }).first().click();
        await expect(page.locator('[name="device_model_code"]')).toHaveValue('CG6j');
        await expect(page.locator('[name="device_model"]')).toHaveValue('CAMON 17');
        for (const viewport of [{ width: 360, height: 800 }, { width: 1366, height: 768 }]) {
            await page.setViewportSize(viewport);
            await noHorizontalOverflow(page);
            expect(await page.locator('[data-wizard-content]').evaluate(element => element.scrollHeight <= element.clientHeight + 1)).toBe(true);
        }
        await next(page, 2);
        await page.fill('[name="complaint"]', 'Private label fault');
        await next(page, 3);
        await next(page, 4);
        await expect(page.locator('[data-intake-review]')).toContainText('CG6j');
        await page.locator('[data-intake-submit]').click();
        await page.getByRole('button', { name: /^(Device & notes|Notes)$/ }).click();
        await expect(page.locator('[data-repair-handoff]')).toBeVisible();
        await expect(page.locator('[data-repair-handoff]')).toContainText('No printer?');
        const reference = await page.locator('[data-handoff-reference]').inputValue();
        const popup = page.waitForEvent('popup');
        await page.locator('[data-handoff-print]').click();
        const label = await popup;
        await label.waitForLoadState('networkidle');
        await expect(label.locator('[data-device-label]')).toContainText(reference);
        await expect(label.locator('body')).not.toContainText('Label Browser Customer');
        await expect(label.locator('body')).not.toContainText('Private label fault');
        const labelUrl = new URL(label.url());
        mkdirSync('/tmp/repair-smart-technician-labels', { recursive: true });
        for (const format of ['58', '80', '50', 'a4']) {
            labelUrl.searchParams.set('format', format);
            await label.goto(labelUrl.toString());
            await label.setViewportSize({ width: 360, height: 800 });
            await noHorizontalOverflow(label);
            await expect(label.locator('[data-print-label]')).toBeEnabled();
            await expect(label.locator('[data-device-label]')).toContainText('CG6j');
            await label.emulateMedia({ media: 'print' });
            await expect(label.locator('[data-device-label]')).toBeVisible();
            await expect(label.locator('.controls')).toBeHidden();
            if (browserName === 'chromium') await label.pdf({ path: `/tmp/repair-smart-technician-labels/${format}.pdf`, preferCSSPageSize: true, printBackground: true });
            await label.emulateMedia({ media: 'screen' });
        }
        // Long branch names and real 64-character model codes need a readable fallback.
        await label.locator('.label-branch').evaluate(element => { element.textContent = 'Long branch name '.repeat(5); });
        await label.locator('.label-model-code').evaluate(element => { element.textContent = 'Model: '+ 'MODEL-CODE-'.repeat(6)+'1234'; });
        await label.evaluate(() => window.dispatchEvent(new Event('resize')));
        await expect(label.locator('[data-print-label]')).toBeEnabled();
        labelUrl.searchParams.set('format', '50');
        await label.goto(labelUrl.toString());
        await label.locator('.label-branch').evaluate(element => { element.textContent = 'Long branch name '.repeat(5); });
        await label.locator('.label-model-code').evaluate(element => { element.textContent = 'Model: '+ 'MODEL-CODE-'.repeat(6)+'1234'; });
        await label.evaluate(() => window.dispatchEvent(new Event('resize')));
        await expect(label.locator('[data-print-label]')).toBeDisabled();
        await expect(label.locator('[data-label-feedback]')).toContainText('larger label');
        labelUrl.searchParams.set('format', 'a4');
        await label.goto(labelUrl.toString());
        await label.evaluate(() => { Object.defineProperty(navigator, 'clipboard', { configurable: true, value: { writeText: async () => { throw new Error('Denied in test'); } } }); });
        await label.locator('[data-copy-label-reference]').click();
        await expect(label.locator('[data-label-feedback]')).toContainText('copy it manually');
        await expect(label.locator('#label-reference')).toBeFocused();
        await label.evaluate(() => { (window as Window & { printRequested?: boolean }).print = () => { (window as Window & { printRequested?: boolean }).printRequested = true; }; });
        await label.locator('[data-print-label]').click();
        expect(await label.evaluate(() => (window as Window & { printRequested?: boolean }).printRequested)).toBe(true);
        await label.close();
    });
});

test('technician enters a written reference, sees repair work and updates status within granted branches', async ({ page, context, baseURL }) => {
    await signIn(page, fixtures.owner);
    const ownerSession = await (await page.request.get('/api/counter/v1/session', { headers: { Accept: 'application/json' } })).json();
    const headers = { Accept: 'application/json', Origin: baseURL!, 'X-CSRF-TOKEN': ownerSession.csrf_token };
    const command = { op_id: crypto.randomUUID(), type: 'intake', repair_id: crypto.randomUUID(), expected_version: null, data: { customer: { name: 'Private Technician Customer', phone: '0240000001' }, device: { type: 'phone', brand: 'TECNO', model: 'CAMON 17', model_code: 'CG6j', lock_state: 'locked' }, complaint: 'Technician test fault', condition_note: 'Check screen edges', sms_opt_in: false } };
    const response = await page.request.post(`/api/counter/v1/shops/${fixtures.shop}/branches/${fixtures.alpha_main}/commands`, { headers, data: command });
    expect(response.ok()).toBe(true);
    const receipt = await response.json();
    await page.request.post('/logout', { headers });
    await signIn(page, fixtures.technician);
    await expect(page.getByRole('heading', { name: 'Technician desk' })).toBeVisible();
    await expect(page.locator('[data-counter-branch] option')).toHaveCount(1);
    await expect(page.locator('[data-counter-new-intake]')).toHaveCount(0);
    await page.fill('[data-visit-search]', receipt.reference.replace('RS-', ''));
    await page.locator('[data-visit-search]').press('Enter');
    await expect(page.getByRole('heading', { name: receipt.reference, exact: true })).toBeVisible();
    await expect(page.locator('body')).toContainText('Technician test fault');
    await expect(page.locator('body')).toContainText('CG6j');
    await expect(page.locator('body')).not.toContainText('Private Technician Customer');
    await expect(page.locator('body')).not.toContainText('+233240000001');
    await expect(page.locator('[data-detail-get-link]')).toHaveCount(0);
    await expect(page.locator('[data-unlock-edit]')).toHaveCount(0);
    await page.locator('[data-counter-transition="diagnosing"]').click();
    await expect(page.locator('body')).toContainText('Version 2');
    const denied = await page.request.get(`/api/counter/v1/shops/${fixtures.shop}/branches/${fixtures.alpha_annex}/bootstrap`, { headers: { Accept: 'application/json' } });
    expect(denied.status()).toBe(403);
    await page.locator('[data-detail-back]').click();
    await expect(page.locator('[data-technician-lookup]')).toBeVisible();
    await noHorizontalOverflow(page);
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 30_000 });
    await page.close();
    await context.setOffline(true);
    const offline = await context.newPage();
    await offline.goto('/counter');
    await offline.waitForSelector('#counter-root[data-state="ready"]');
    await expect(offline.locator('[data-technician-lookup]')).toBeVisible();
    await expect(offline.locator('[data-counter-new-intake]')).toHaveCount(0);
    await expect(offline.locator('[data-visit-status]')).toContainText('Reconnect to look up details');
    await offline.locator('[data-intake-back]').click();
    await expect(offline.locator('[data-offline-banner]')).toBeVisible();
    await expect(offline.locator('[data-queue-row]').filter({ hasText: receipt.reference })).toBeVisible();
    await noHorizontalOverflow(offline);
    await context.setOffline(false);
});
