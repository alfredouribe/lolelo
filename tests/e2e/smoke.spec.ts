import { expect, test } from '@playwright/test';

test('stub login reaches the dashboard', async ({ page }) => {
    await page.goto('/auth/google/redirect');
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.getByText('Datos de ejemplo')).toBeVisible();
});
