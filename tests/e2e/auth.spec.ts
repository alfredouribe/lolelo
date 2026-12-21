import { expect, test } from '@playwright/test';

// 001 (stub mode): login → dashboard → profile → logout.
test('stub login, profile and logout', async ({ page }) => {
    await page.goto('/auth/google/redirect');
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.getByRole('status')).toContainText('[stub] Sesión iniciada');

    await page.getByRole('button', { name: 'Menú de usuario' }).click();
    await page.getByRole('menuitem', { name: 'Perfil' }).click();
    await expect(page).toHaveURL(/\/profile$/);
    await expect(page.getByRole('heading', { name: 'Perfil', level: 1 })).toBeVisible();
    await expect(page.getByLabel('Nombre visible')).toHaveValue('Streamer Demo');

    // Riot non-affiliation notice on every main-domain page (C-SEC-9).
    await expect(page.getByText(/no está respaldado por Riot Games/)).toBeVisible();

    await page.getByRole('button', { name: 'Menú de usuario' }).click();
    await page.getByRole('menuitem', { name: 'Cerrar sesión' }).click();
    await expect(page).toHaveURL(/\/$/);

    await page.goto('/profile');
    await expect(page).toHaveURL(/\/$/);
});

test('profile validation and delete dialog', async ({ page }) => {
    await page.goto('/auth/google/redirect');
    await page.goto('/profile');

    await page.getByLabel('Nombre visible').fill('');
    await page.getByRole('button', { name: 'Guardar cambios' }).click();
    await expect(page.getByText(/obligatorio|al menos 1/)).toBeVisible();

    await page.getByRole('button', { name: 'Eliminar mi cuenta' }).click();
    const dialog = page.getByRole('dialog', { name: '¿Eliminar tu cuenta?' });
    await expect(dialog).toBeVisible();
    const confirm = dialog.getByRole('button', { name: 'Eliminar definitivamente' });
    await expect(confirm).toBeDisabled();

    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();

    await page.getByRole('button', { name: 'Eliminar mi cuenta' }).click();
    await dialog.getByLabel(/Escribe demo@example.com/).fill('demo@example.com');
    await expect(confirm).toBeEnabled();
    await confirm.click();
    await expect(page).toHaveURL(/\/$/);
});
