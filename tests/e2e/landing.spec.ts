import { expect, test } from '@playwright/test';

// 006 (stub mode): try a Riot ID without an account → preview → other template → CTA → login →
// "Continuar donde quedaste" → editor prefilled. Nothing is created automatically.
test('try it on the landing and continue after the login', async ({ page }) => {
    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Tu próximo overlay de LoL');
    await expect(page.locator('meta[property="og:image"]')).toHaveAttribute('content', /\/og\.png$/);

    const form = page.locator('#try');
    await form.getByRole('textbox', { name: 'Riot ID' }).fill('Kaiser#LAN');
    await form.getByRole('button', { name: 'Ver mi widget' }).click();

    const result = page.getByTestId('try-result');
    await expect(result.getByTestId('widget-preview').locator('[data-template="card"]')).toBeVisible();

    await result.getByRole('radio', { name: /Vertical/ }).check({ force: true });
    await expect(result.getByTestId('widget-preview').locator('[data-template="vertical"]')).toBeVisible();

    await result.getByRole('button', { name: 'Crear mi widget con este jugador' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    const banner = page.getByTestId('draft-banner');
    await expect(banner).toContainText('Kaiser#LAN');
    await banner.getByRole('link', { name: 'Continuar' }).click();

    await expect(page).toHaveURL(/\/widgets\/create\?draft=1$/);
    await expect(page.getByRole('textbox', { name: 'Riot ID' })).toHaveValue('Kaiser#LAN');
    await expect(page.getByRole('radio', { name: /Vertical/ })).toBeChecked();
    await expect(page.getByTestId('player-result')).toContainText('Kaiser');
});

test('shows the error under the field and keeps the input', async ({ page }) => {
    await page.goto('/');
    const form = page.locator('#try');
    await form.getByRole('textbox', { name: 'Riot ID' }).fill('notfound#LAN');
    await form.getByRole('button', { name: 'Ver mi widget' }).click();

    await expect(form.getByText('No encontramos notfound#LAN')).toBeVisible();
    await expect(form.getByRole('textbox', { name: 'Riot ID' })).toHaveValue('notfound#LAN');
});

test('legal pages and the Riot notice in the footer (AC-006-10/11)', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('link', { name: 'Aviso de privacidad' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Aviso de privacidad' })).toBeVisible();
    await expect(page.getByText('no está respaldado por Riot Games').first()).toBeVisible();

    await page.getByRole('link', { name: 'Términos' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Términos y condiciones' })).toBeVisible();
});

test('cloud card → preview dialog → try it with that template (CR-003)', async ({ page }) => {
    await page.goto('/');
    const cloud = page.getByTestId('card-cloud');
    await expect(cloud.locator('[data-card]')).toHaveCount(34);

    // The cloud moves: open a card through the DOM instead of aiming at a moving target.
    await page.evaluate(() => (document.querySelector('[data-card^="neon"]') as HTMLButtonElement).click());
    const dialog = page.getByRole('dialog');
    await expect(dialog.getByTestId('cloud-preview').locator('[data-template="neon"]')).toBeVisible();

    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();

    await page.evaluate(() => (document.querySelector('[data-card^="neon"]') as HTMLButtonElement).click());
    await page.getByRole('button', { name: /Probar con mi Riot ID/ }).click();

    const form = page.locator('#try');
    await expect(form.getByRole('textbox', { name: 'Riot ID' })).toBeFocused();
    await expect(form.getByRole('radio', { name: /^Neón/ })).toBeChecked();
});

test.describe('with an English browser (CR-007)', () => {
    test.use({ locale: 'en-US' });

    test('shows the landing in English and switches to Spanish from the footer', async ({ page }) => {
        await page.goto('/');
        await expect(page.locator('html')).toHaveAttribute('lang', 'en');
        await expect(page.getByText('14 OBS designs that update themselves')).toBeVisible();

        const switcher = page.getByRole('group', { name: 'Language' });
        await switcher.getByRole('button', { name: 'Español' }).click();

        await expect(page.getByText('14 diseños para OBS que se actualizan solos')).toBeVisible();
        await expect(page.locator('html')).toHaveAttribute('lang', 'es');
        await expect(
            page.getByRole('group', { name: 'Idioma' }).getByRole('button', { name: 'Español' }),
        ).toHaveAttribute('aria-pressed', 'true');

        // The cookie keeps it on the next visit, over the browser language.
        await page.reload();
        await expect(page.getByText('14 diseños para OBS que se actualizan solos')).toBeVisible();
    });
});
