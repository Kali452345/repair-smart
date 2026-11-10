import { expect, test } from '@playwright/test';

test('counter shell mounts at 360 px without authenticated data', async ({ page }) => {
    await page.goto('/counter');

    await expect(page.getByRole('heading', { name: 'Repair Smart Counter' })).toBeVisible();
    await expect(page.locator('#counter-root')).toHaveAttribute('data-state', 'ready');
    await expect(page.getByText('Loading the counter shell')).toBeVisible();
    await expect(page.locator('body')).not.toContainText('customer');
});
