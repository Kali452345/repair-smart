import { expect, test } from '@playwright/test';

test('counter shell starts at 360 px and asks an anonymous visitor to sign in', async ({ page }) => {
    await page.goto('/counter');

    await expect(page.getByText('Repair Smart Counter').first()).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Sign in to the counter' })).toBeVisible();
    await expect(page.locator('#counter-root')).toHaveAttribute('data-state', 'unauthenticated');
    await expect(page.getByRole('link', { name: 'Staff sign-in' })).toHaveAttribute('href', '/login');
    await expect(page.locator('body')).not.toContainText('customer');
});
