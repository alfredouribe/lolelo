import { expect, test } from '@playwright/test';

// 004 (stub mode): create → search player → style → save → copy URL.
test('create a widget from the editor', async ({ page, context }) => {
    await context.grantPermissions(['clipboard-read', 'clipboard-write']);
    await page.goto('/auth/google/redirect');
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.getByRole('heading', { name: 'Tus widgets' })).toBeVisible();

    await page.getByRole('link', { name: 'Nuevo widget' }).click();
    await expect(page).toHaveURL(/\/widgets\/create$/);
    await expect(page.getByText('Mostrando datos de ejemplo')).toBeVisible();

    await page.getByRole('radio', { name: /^Tarjeta/ }).check({ force: true });
    await page.getByRole('textbox', { name: 'Riot ID' }).fill('Kaiser#LAN');
    await page.getByRole('button', { name: 'Buscar' }).click();
    await expect(page.getByTestId('player-result')).toContainText('Kaiser');
    await expect(page.getByText('Solo usamos datos públicos de Riot')).toBeVisible();

    const preview = page.getByTestId('widget-preview');
    await expect(preview.locator('[data-template="card"]')).toBeVisible();

    await page.getByRole('textbox', { name: 'Acento' }).fill('#FF0000');
    await expect(preview.locator('[data-part="rank"]').first()).toHaveCSS('color', 'rgb(255, 0, 0)');

    await expect(page.getByRole('textbox', { name: 'Nombre del widget' })).toHaveValue('Tarjeta — Kaiser#LAN');
    await page.getByRole('button', { name: 'Crear widget' }).first().click();

    await expect(page).toHaveURL(/\/widgets\/[0-9a-f-]+\/edit$/);
    await expect(page.getByRole('status').filter({ hasText: 'Widget creado' })).toBeVisible();

    const obs = page.getByTestId('obs-panel');
    await expect(obs).toBeVisible();
    await obs.getByRole('button', { name: 'Copiar URL' }).click();
    await expect(obs.getByRole('button', { name: 'URL copiada' })).toBeVisible();
    expect(await page.evaluate(() => navigator.clipboard.readText())).toMatch(/\/w\/[0-9A-Za-z]+$/);
});

test('dashboard lists the stub widget with its OBS URL', async ({ page }) => {
    await page.goto('/auth/google/redirect');
    await expect(page.getByRole('heading', { name: 'Overlay principal' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Editar' }).first()).toHaveAttribute('href', /\/widgets\/.+\/edit$/);
});
