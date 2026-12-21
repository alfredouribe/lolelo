import { expect, type Page, test } from '@playwright/test';

/**
 * Custom-code widget on the render domain (009, AC-009-12/13/14/16). Stub ?custom=1 serves the
 * compact-line starter plus hostile payloads, compiled and sanitized for real.
 */
const port = Number(process.env.E2E_PORT ?? 8010);
const renderHost = process.env.E2E_RENDER_DOMAIN ?? 'localhost';
const TOKEN = 'Xk3pQ9vLm2Rt7Yw8Za1Bc4De5Fg6Hj0N';
const url = `http://${renderHost}:${port}/w/${TOKEN}?custom=1`;

function watch(page: Page) {
    const seen = { dialogs: 0, csp: [] as string[], foreign: [] as string[] };
    page.on('dialog', (d) => {
        seen.dialogs++;
        void d.dismiss();
    });
    page.on('console', (m) => {
        if (m.type() === 'error' && /Content Security Policy|CORS/i.test(m.text())) seen.csp.push(m.text());
    });
    page.on('request', (r) => {
        const host = new URL(r.url()).hostname;
        if (
            !['localhost', '127.0.0.1', 'ddragon.leagueoflegends.com', 'raw.communitydragon.org'].includes(host) &&
            !r.url().startsWith('data:')
        ) {
            seen.foreign.push(r.url());
        }
    });
    return seen;
}

test('paints custom code in a sandboxed iframe and nothing hostile runs (AC-009-12/16)', async ({ page }) => {
    const seen = watch(page);
    const response = await page.goto(url);

    const csp = response?.headers()['content-security-policy'] ?? '';
    expect(csp).toContain("style-src 'self' 'unsafe-inline'");
    expect(csp).toContain('data:');
    expect(csp).toContain("script-src 'self'");

    const iframe = page.locator('#widget iframe');
    await expect(iframe).toHaveCount(1);
    await expect(iframe).toHaveAttribute('sandbox', '');

    const frame = page.frameLocator('#widget iframe');
    await expect(frame.locator('#w')).toContainText('Platino II');
    await expect(frame.locator('#w .line')).toHaveCSS('display', 'inline-flex');

    // The user's content lives only inside the iframe.
    expect(await page.locator('#widget > :not(iframe)').count()).toBe(0);

    const content = await (await iframe.elementHandle())!.contentFrame();
    const inside = await content!.evaluate(async () => {
        await document.fonts.ready;
        const dot = document.querySelector<HTMLImageElement>('img.dot');
        return {
            scripts: document.querySelectorAll('script, [onerror], [onload]').length,
            javascriptLinks: document.querySelectorAll('a[href^="javascript:"]').length,
            interLoaded: [...document.fonts].some(
                (f) => f.family.replace(/"/g, '') === 'Inter' && f.status === 'loaded',
            ),
            dataImage: dot ? dot.complete && dot.naturalWidth === 1 : false,
            backgrounds: [
                getComputedStyle(document.documentElement).backgroundColor,
                getComputedStyle(document.body).backgroundColor,
            ],
        };
    });

    expect(inside).toEqual({
        scripts: 0,
        javascriptLinks: 0,
        interLoaded: true,
        dataImage: true,
        backgrounds: ['rgba(0, 0, 0, 0)', 'rgba(0, 0, 0, 0)'],
    });

    await page.waitForTimeout(500);
    expect(seen.dialogs).toBe(0);
    expect(seen.foreign).toEqual([]);
    expect(seen.csp).toEqual([]);
});

test('template widgets keep the strict policy (AC-005-11)', async ({ page }) => {
    const response = await page.goto(`http://${renderHost}:${port}/w/${TOKEN}`);
    const csp = response?.headers()['content-security-policy'] ?? '';

    expect(csp).toContain("style-src 'self';");
    expect(csp).not.toContain('data:');
});

test('swaps to the new html without an empty frame when the data changes (AC-009-13)', async ({ page }) => {
    // Poll after 1 s instead of 45 s (Playwright's fake clock also holds back iframe load events).
    await page.route(url, async (route) => {
        const upstream = await route.fetch();
        const body = (await upstream.text()).replace('"pollIntervalSeconds":45', '"pollIntervalSeconds":1');
        await route.fulfill({ response: upstream, body });
    });
    await page.route('**/data*', async (route) => {
        const upstream = await route.fetch();
        const json = await upstream.json();
        json.customHtml = '<div class="line"><span class="rank">Oro I</span></div>';
        json.customHash = 'changed';
        await route.fulfill({ response: upstream, json });
    });

    await page.goto(url);
    const iframes = page.locator('#widget iframe');
    await expect(page.frameLocator('#widget iframe').first().locator('#w')).toContainText('Platino II');

    await expect(iframes).toHaveCount(1, { timeout: 5_000 });
    await expect(page.frameLocator('#widget iframe').locator('#w')).toHaveText('Oro I', { timeout: 5_000 });
    await expect(iframes).toHaveCount(1);
    await expect(iframes).toHaveCSS('visibility', 'visible');
});

test('serves the iframe fonts with CORS (AC-009-14)', async ({ request }) => {
    const response = await request.get(`http://${renderHost}:${port}/frame-fonts/inter-latin-400-normal.woff2`);

    expect(response.status()).toBe(200);
    expect(response.headers()['access-control-allow-origin']).toBe('*');
    expect(response.headers()['content-type']).toBe('font/woff2');
    expect((await request.get(`http://${renderHost}:${port}/frame-fonts/..%2F.env`)).status()).toBe(404);
});
