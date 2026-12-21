import { expect, test } from '@playwright/test';

// 007 (stub mode): code widget from the "card" starter → inline error → fix → save with a
// warning → load a saved version. The stub compiles and previews for real (example player).
test('create a custom-code widget', async ({ page }) => {
    await page.goto('/auth/google/redirect');
    await page.goto('/widgets/create');

    await page.getByRole('radio', { name: /Código/ }).check({ force: true });
    await expect(page.getByTestId('code-workspace')).toBeVisible();
    await page.getByTestId('starter-cards').getByRole('button', { name: 'Tarjeta' }).click();

    const frame = page.frameLocator('[data-testid="preview-frame"]');
    await expect(frame.locator('#w')).toContainText('Kaiser');
    await expect(page.getByTestId('diagnostics-empty')).toBeVisible();

    // An unknown variable: underlined, listed, and the preview is kept as "Desactualizada".
    const html = page.locator('[data-testid="code-editor-html"] .cm-content');
    await html.click();
    await page.keyboard.press('Control+End');
    await page.keyboard.insertText('{{ nope }}');
    await expect(page.getByTestId('diagnostics')).toContainText('nope');
    await expect(page.getByTestId('preview-outdated')).toBeVisible();
    await expect(page.locator('[data-testid="code-editor-html"] .cm-lintRange-error')).toBeVisible();

    // Fixed, with a <script> that the sanitizer removes (warning).
    await html.click();
    await page.keyboard.press('Control+A');
    await page.keyboard.insertText('<p class="lp">{{ lp }} LP</p><script>alert(1)</script>');
    await expect(frame.locator('#w')).toHaveText('57 LP');
    await expect(page.getByTestId('diagnostics')).toContainText('script');
    await expect(page.getByTestId('preview-outdated')).toBeHidden();

    await page.getByRole('textbox', { name: 'Riot ID' }).fill('Kaiser#LAN');
    await page.getByRole('button', { name: 'Crear widget' }).first().click();

    await expect(page).toHaveURL(/\/widgets\/[0-9a-f-]+\/edit\?mode=custom$/);
    await expect(page.getByRole('status').filter({ hasText: 'Guardado con 1 aviso' })).toBeVisible();

    // Versions: "Ver" loads one into the editor without saving; "Descartar" goes back.
    const revisions = page.getByTestId('revisions');
    await revisions.getByRole('button', { name: 'Ver' }).first().click();
    await expect(page.getByText('Cargaste una versión anterior')).toBeVisible();
    await page.getByRole('button', { name: 'Descartar' }).click();
    await expect(page.getByText('Cargaste una versión anterior')).toBeHidden();
});
