import { readFileSync } from 'node:fs';
import { expect, test, type Page } from '@playwright/test';

const fixtures = JSON.parse(readFileSync('storage/framework/testing/e2e-fixtures.json', 'utf8'));

async function noOverflow(page: Page): Promise<void> {
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
}

async function ready(page: Page): Promise<void> {
    await page.waitForSelector('#counter-root[data-state="ready"]');
}

async function signIn(page: Page, email = fixtures.owner): Promise<void> {
    await page.goto('/counter');
    await page.getByRole('link', { name: 'Staff sign-in' }).click();
    await page.fill('#email', email);
    await page.fill('#password', fixtures.password);
    await page.locator('button[type=submit]').click();
    await page.waitForURL('**/counter');
    await ready(page);
}

test('installation is at the top, has an accessible device guide and survives counter navigation', async ({ page }) => {
    // Exercise manual guidance deterministically; native prompt outcomes have unit coverage.
    await page.addInitScript(() => window.addEventListener('beforeinstallprompt', event => {
        event.preventDefault();
        event.stopImmediatePropagation();
    }));
    await page.setViewportSize({ width: 360, height: 640 });
    for (const path of ['/', '/login', '/counter']) {
        await page.goto(path);
        if (path === '/counter') await page.waitForSelector('#counter-root[data-state="unauthenticated"]');
        const install = page.getByRole('button', { name: 'Install app', exact: true });
        await expect(install).toBeVisible();
        const bounds = await install.boundingBox();
        expect(bounds!.y).toBeLessThan(180);
        expect(bounds!.height).toBeGreaterThanOrEqual(44);
        await noOverflow(page);
        await install.click();
        const guide = page.getByRole('dialog');
        await expect(guide).toBeVisible();
        await expect(page.getByRole('button', { name: 'Close install guide' })).toBeFocused();
        await page.getByRole('button', { name: 'Android', exact: true }).click();
        await expect(page.locator('[data-install-steps="android"]')).toBeVisible();
        await page.getByRole('button', { name: 'iPhone / iPad', exact: true }).click();
        await expect(page.locator('[data-install-steps="ios"]')).toBeVisible();
        await expect(page.locator('[data-install-steps="android"]')).toBeHidden();
        for (let index = 0; index < 8; index++) {
            await page.keyboard.press('Tab');
            // Native Tab may visit browser chrome; it must not focus background page controls.
            expect(await guide.evaluate(element => element.contains(document.activeElement)
                || (!document.hasFocus() && document.activeElement === document.body))).toBe(true);
        }
        await page.keyboard.press('Escape');
        await expect(guide).toBeHidden();
        await expect(install).toBeFocused();
    }
    await signIn(page);
    await page.getByRole('button', { name: 'New intake', exact: true }).click();
    const customer = page.locator('[name="customer_name"]');
    await customer.fill('Install guide draft');
    await page.getByRole('button', { name: 'Install app', exact: true }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
    await page.getByRole('button', { name: 'Done', exact: true }).click();
    await expect(customer).toHaveValue('Install guide draft');
    await noOverflow(page);
});

test('mobile sign-in stays compact, returns to the app and keeps private pages out of offline caches', async ({ page }) => {
    for (const viewport of [{ width: 360, height: 640 }, { width: 390, height: 844 }, { width: 412, height: 915 }, { width: 768, height: 1024 }, { width: 844, height: 390 }]) {
        await page.setViewportSize(viewport);
        await page.goto('/login');
        await noOverflow(page);
        const gap = await page.evaluate(() => document.querySelector('h1')!.getBoundingClientRect().top - document.querySelector('.auth-mobile-brand')!.getBoundingClientRect().bottom);
        expect(gap).toBeGreaterThanOrEqual(16);
        expect(gap).toBeLessThanOrEqual(40);
        await expect(page.locator('#email')).not.toBeFocused();
        expect(await page.locator('#email').evaluate(element => parseFloat(getComputedStyle(element).fontSize))).toBeGreaterThanOrEqual(16);
        await page.locator('button[type=submit]').scrollIntoViewIfNeeded();
        await expect(page.locator('button[type=submit]')).toBeInViewport();
    }
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/counter');
    await page.getByRole('link', { name: 'Staff sign-in' }).click();
    await expect(page).toHaveURL(/\/login\?return_to=\/counter$/);
    const manifestUrl = await page.locator('link[rel=manifest]').getAttribute('href');
    const manifest = await (await page.request.get(manifestUrl!)).json();
    expect(manifest).toMatchObject({ id: '/counter', start_url: '/counter', scope: '/', display: 'standalone' });
    await page.getByRole('link', { name: 'Forgot your password?' }).click();
    await noOverflow(page);
    await page.getByRole('link', { name: 'Back to sign-in' }).click();
    await page.fill('#email', fixtures.owner);
    await page.fill('#password', 'synthetic-wrong-password');
    await page.locator('button[type=submit]').click();
    await expect(page.getByText('These credentials do not match our records.')).toBeVisible();
    await page.fill('#password', fixtures.password);
    await page.locator('button[type=submit]').click();
    await page.waitForURL('**/counter');
    await ready(page);
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 30_000 });
    await page.locator('[data-workspace-menu] summary').click();
    await expect(page.locator('.mobile-navigation-links').getByRole('link', { name: 'Shop management' })).toBeVisible();
    await page.locator('.mobile-navigation-links').getByRole('link', { name: 'Your account' }).click();
    await expect(page).toHaveURL(/\/account$/);
    await noOverflow(page);
    await page.getByRole('link', { name: 'Open repair counter' }).click();
    await ready(page);
    const cachedUrls = await page.evaluate(async () => (await Promise.all((await caches.keys()).map(async name => (await (await caches.open(name)).keys()).map(request => new URL(request.url).pathname)))).flat());
    expect(cachedUrls.some(path => ['/login', '/account', '/forgot-password'].includes(path))).toBe(false);
    expect(cachedUrls.some(path => path.startsWith('/api/') || path.startsWith('/s/') || path.startsWith('/shop/'))).toBe(false);
    const workerScope = await page.evaluate(async () => new URL((await navigator.serviceWorker.ready).scope).pathname);
    expect(workerScope.replace(/\/$/, '')).toBe('/counter');
});

test('mobile queue, menu, intake and reduced-height controls remain usable with safe areas', async ({ page }) => {
    await signIn(page);
    await page.selectOption('[data-counter-branch]', fixtures.alpha_main);
    await ready(page);
    await page.setViewportSize({ width: 360, height: 800 });
    await noOverflow(page);
    await expect(page.locator('[data-queue-row]').first()).toBeInViewport({ ratio: 0.5 });
    for (const selector of ['[data-counter-search]', '[data-counter-filter]', '[data-counter-shop]', '[data-counter-branch]']) {
        expect(await page.locator(selector).evaluate(element => parseFloat(getComputedStyle(element).fontSize))).toBeGreaterThanOrEqual(16);
    }
    await page.locator('[data-workspace-menu] summary').click();
    await page.locator('.mobile-navigation-links a').first().focus();
    await page.keyboard.press('Escape');
    await expect(page.locator('[data-workspace-menu]')).not.toHaveAttribute('open', '');
    await expect(page.locator('[data-workspace-menu] summary')).toBeFocused();
    await page.evaluate(() => { document.documentElement.style.zoom = '2'; });
    await page.locator('[data-workspace-menu] summary').click();
    await noOverflow(page);
    const menuBounds = await page.locator('.mobile-navigation-links').boundingBox();
    expect(menuBounds!.x).toBeGreaterThanOrEqual(0);
    expect(menuBounds!.x + menuBounds!.width).toBeLessThanOrEqual(360);
    await page.keyboard.press('Escape');
    await page.evaluate(() => { document.documentElement.style.zoom = ''; });
    await page.locator('[data-counter-new-intake]').click();
    await page.fill('[name=customer_name]', 'Mobile adaptation fixture');
    await page.locator('[data-intake-next]').click();
    await page.fill('[name=device_type]', 'phone');
    await page.fill('[name=device_brand]', 'TECNO');
    await page.fill('[name=device_model]', 'CAMON 17');
    await page.fill('[name=device_model_code]', 'CG6j');
    for (const viewport of [{ width: 360, height: 430 }, { width: 844, height: 390 }, { width: 360, height: 640 }]) {
        await page.setViewportSize(viewport);
        await noOverflow(page);
        await page.locator('[name=device_model_code]').focus();
        await page.locator('[name=device_model_code]').scrollIntoViewIfNeeded();
        await expect(page.locator('[name=device_model_code]')).toBeInViewport();
        await expect(page.locator('[data-intake-next]')).toBeInViewport();
        expect(await page.locator('[data-intake-next]').evaluate(element => element.getBoundingClientRect().height)).toBeGreaterThanOrEqual(44);
    }
    await page.setViewportSize({ width: 390, height: 844 });
    await page.addStyleTag({ content: 'body { --rs-safe-top: 24px; --rs-safe-bottom: 34px; --rs-safe-left: 12px; --rs-safe-right: 12px; }' });
    await noOverflow(page);
    expect(await page.locator('.workspace-header').evaluate(element => element.getBoundingClientRect().top)).toBeGreaterThanOrEqual(24);
    expect(await page.locator('[data-intake-next]').evaluate(element => element.getBoundingClientRect().bottom)).toBeLessThanOrEqual(844 - 34);
    await page.locator('[data-intake-next]').click();
    await page.fill('[name=complaint]', 'Unsaved mobile layout check');
    await page.locator('[data-intake-next]').click();
    await page.locator('[data-intake-next]').click();
    await expect(page.locator('[data-intake-review]')).toContainText('CG6j');
    await expect(page.locator('[data-intake-submit]')).toBeInViewport();
});

test('staff can publish a quote, test SMS and record payment while the customer approves from their link', async ({ page, browser }) => {
    await page.setViewportSize({ width: 360, height: 800 });
    await signIn(page);
    await page.selectOption('[data-counter-branch]', fixtures.alpha_main);
    await ready(page);
    const job = page.locator('[data-counter-job]').filter({ hasText: 'RS-000001' });
    await job.click();
    const scroll = () => page.locator('.workspace-main').evaluate(el => el.scrollTop);
    const getLink = page.getByRole('button', { name: 'Get tracking link' });
    await expect(page.getByRole('button', { name: 'Quote', exact: true })).toBeVisible();
    await page.setViewportSize({ width: 360, height: 430 });
    await getLink.scrollIntoViewIfNeeded();
    const before = await scroll();
    expect(before).toBeGreaterThan(30);
    await getLink.click();
    await expect(page.locator('[data-detail-share-url]')).toBeVisible();
    expect(await scroll()).toBeGreaterThan(before - 80);
    const copy = page.getByRole('button', { name: 'Copy link', exact: true });
    await copy.scrollIntoViewIfNeeded();
    const beforeCopy = await scroll();
    await copy.click();
    await expect(page.locator('[data-detail-share-feedback]')).toContainText(/copied|permission/);
    expect(Math.abs(await scroll() - beforeCopy)).toBeLessThan(40);

    await page.setViewportSize({ width: 360, height: 800 });
    await page.getByRole('button', { name: 'Quote', exact: true }).click();
    const quote = page.locator('[data-finance-form="quote"]');
    await quote.getByLabel('Price in GHS').fill('500');
    await quote.getByLabel('Work included and reason for any price change').fill('Replace the charging port');
    await quote.getByRole('button', { name: 'Publish quote' }).click();
    await expect(page.getByText('Quote published.', { exact: false })).toBeVisible();
    await page.getByRole('button', { name: 'Test send quote SMS' }).click();
    await expect(page.locator('[data-finance-status]')).toContainText('SMS delivery is disabled');
    const link = await page.locator('.finance-message').getByRole('link', { name: 'Open quote page' }).getAttribute('href');
    const guest = await browser.newContext({ viewport: { width: 360, height: 800 } });
    try {
        const customer = await guest.newPage();
        await customer.goto(link!);
        await expect(customer.getByRole('heading', { name: 'Example Seeded Demo' })).toBeVisible();
        await expect(customer.getByText('Replace the charging port')).toBeVisible();
        await customer.getByRole('button', { name: 'Accept quote' }).click();
        await expect(customer.getByText('Your response was recorded.')).toBeVisible();
        await page.getByRole('button', { name: 'Payments', exact: true }).click();
        await page.getByText('Record a payment', { exact: true }).click();
        const payment = page.locator('[data-finance-form="payment"]');
        await payment.getByLabel('Amount received in GHS').fill('200');
        await payment.getByRole('checkbox').check();
        await payment.getByRole('button', { name: 'Record payment', exact: true }).click();
        await expect(page.locator('[data-finance-outstanding]')).toContainText('300.00');
        await customer.reload();
        await expect(customer.getByRole('heading', { name: 'Part paid' })).toBeVisible();
        await expect(customer.getByText('GHS 300.00', { exact: true })).toBeVisible();
        await noOverflow(customer);
        await page.getByRole('button', { name: 'Quote', exact: true }).click();
        await page.getByText('Revise quote', { exact: true }).click();
        await quote.getByLabel('Price in GHS').fill('650');
        await quote.getByLabel('Work included and reason for any price change').fill('Replace the port and cable');
        page.once('dialog', dialog => dialog.accept());
        await quote.getByRole('button', { name: 'Publish quote' }).click();
        await expect(page.locator('.finance-quote-current')).toContainText('Revision 2');
        await customer.reload();
        await customer.getByText('Add a note for the shop').click();
        await customer.getByLabel('Optional response note').fill('Please keep the original repair.');
        await customer.getByRole('button', { name: 'Decline quote' }).click();
        await expect(customer.getByText('Quote declined', { exact: true })).toBeVisible();
        // Return to the existing counter tab. The response must arrive without pressing Refresh.
        await page.bringToFront();
        await expect(page.locator('.finance-feedback')).toContainText('Customer declined', { timeout: 25_000 });
        await expect(page.locator('.finance-feedback')).toContainText('Please keep the original repair.');
    } finally {
        await guest.close();
    }
    await page.getByRole('button', { name: 'Back to queue' }).click();
    await expect(page.locator('[data-branch-finance] [data-finance-outstanding]')).toContainText('300.00');
    await expect(page.locator('[data-branch-finance] [data-finance-received]')).toContainText('200.00');
    await expect(page.locator('.finance-responses summary')).toContainText('Customer declined');
});
