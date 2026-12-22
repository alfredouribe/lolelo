import { expect, type Page, test } from '@playwright/test';

/**
 * Public widget (005) on the render domain. Stub mode: WidgetFixtures::TOKEN serves
 * WidgetFixtures::render(?status). The render domain is `localhost` here (playwright.config.ts).
 */
const port = Number(process.env.E2E_PORT ?? 8010);
const renderHost = process.env.E2E_RENDER_DOMAIN ?? 'localhost';
const TOKEN = 'Xk3pQ9vLm2Rt7Yw8Za1Bc4De5Fg6Hj0N';
const widgetUrl = (query = '') => `http://${renderHost}:${port}/w/${TOKEN}${query}`;

function collectCspViolations(page: Page): string[] {
    const violations: string[] = [];
    page.on('console', (msg) => {
        if (msg.type() === 'error' && /Content Security Policy/i.test(msg.text())) violations.push(msg.text());
    });
    return violations;
}

test('paints the widget on a transparent page within the CSP (AC-005-07/11)', async ({ page }) => {
    const violations = collectCspViolations(page);
    const response = await page.goto(widgetUrl());

    expect(response?.headers()['content-security-policy']).toContain("default-src 'none'");
    await expect(page.locator('[data-template="compact-line"]')).toBeVisible();
    await expect(page.locator('[data-status="ok"]')).toBeAttached();

    const backgrounds = await page.evaluate(() => [
        getComputedStyle(document.documentElement).backgroundColor,
        getComputedStyle(document.body).backgroundColor,
    ]);
    expect(backgrounds).toEqual(['rgba(0, 0, 0, 0)', 'rgba(0, 0, 0, 0)']);

    const overflow = await page.evaluate(() => getComputedStyle(document.body).overflow);
    expect(overflow).toBe('hidden');
    expect(violations).toEqual([]);
});

test('shows nothing while pending and paints when data arrives (AC-005-02/04)', async ({ page }) => {
    await page.clock.install();
    let served = 0;
    await page.route('**/data*', async (route) => {
        served++;
        const upstream = await route.fetch({ url: route.request().url().replace('status=pending', 'status=ok') });
        await route.fulfill({ response: upstream });
    });

    await page.goto(widgetUrl('?status=pending'));
    await expect(page.locator('[data-status="pending"]')).toBeAttached();
    await expect(page.locator('[data-template]')).toHaveCount(0);

    await page.clock.runFor(5_500); // pending polls every 5 s

    await expect(page.locator('[data-template="compact-line"]')).toBeVisible();
    expect(served).toBe(1);
});

test('stops and clears when the token is gone (AC-005-06)', async ({ page }) => {
    await page.clock.install();
    await page.route('**/data*', (route) =>
        route.fulfill({ status: 404, contentType: 'application/json', body: '{"code":"WIDGET_NOT_FOUND"}' }),
    );

    await page.goto(widgetUrl());
    await expect(page.locator('[data-template="compact-line"]')).toBeVisible();

    await page.clock.runFor(46_000);

    await expect(page.locator('#widget')).toBeEmpty();
});

test('answers an empty 404 for an unknown token', async ({ page }) => {
    const response = await page.goto(`http://${renderHost}:${port}/w/${'a'.repeat(32)}`);
    expect(response?.status()).toBe(404);
    await expect(page.locator('script')).toHaveCount(0);
});

test('?bg=checker paints a checkerboard to test in a browser (Q-005-2)', async ({ page }) => {
    await page.goto(widgetUrl('?bg=checker'));
    await expect(page.locator('[data-template="compact-line"]')).toBeVisible();
    const image = await page.evaluate(() => getComputedStyle(document.body).backgroundImage);
    expect(image).toContain('conic-gradient');
});

test('turns around now and then and shows the site signature (CR-008)', async ({ page }) => {
    // Two seconds before a 5-minute mark (also a 30-second mark, the local test value).
    await page.clock.install({ time: new Date('2026-12-21T12:04:58Z') });
    await page.goto(widgetUrl('?template=card'));
    await expect(page.locator('[data-template="card"]')).toBeVisible();
    await expect(page.locator('[data-brand]')).toHaveCount(0);

    await page.clock.runFor(2_700);
    const face = page.locator('[data-brand]');
    await expect(face).toBeVisible();
    await expect(face).toContainText('·');

    // Gone after the hold (at most 10 s locally) and the turn back.
    await page.clock.runFor(12_000);
    await expect(face).toHaveCount(0);
});
