import { defineConfig, devices } from '@playwright/test';

/**
 * E2E (C-CODE-4). Runs against `php artisan serve` with APP_STUBS=true by default,
 * so it never calls the real Riot API. At the close of each feature the orchestrator
 * runs it against the real backend (APP_STUBS=false) — see specs/README.md.
 * First time: npx playwright install chromium
 */
const port = Number(process.env.E2E_PORT ?? 8010);

export default defineConfig({
    testDir: 'tests/e2e',
    fullyParallel: true,
    retries: process.env.CI ? 2 : 0,
    reporter: process.env.CI ? 'github' : 'list',
    use: {
        baseURL: `http://127.0.0.1:${port}`,
        trace: 'on-first-retry',
        // Spanish browser by default; the landing follows it (CR-007). English cases set their own.
        locale: 'es-MX',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    webServer: {
        command: `php artisan serve --host=127.0.0.1 --port=${port}`,
        url: `http://127.0.0.1:${port}/up`,
        reuseExistingServer: !process.env.CI,
        // File sessions/cache: stub mode needs no database (Laragon MySQL may be stopped).
        env: {
            APP_STUBS: process.env.APP_STUBS ?? 'true',
            SESSION_DRIVER: process.env.SESSION_DRIVER ?? 'file',
            CACHE_STORE: process.env.CACHE_STORE ?? 'file',
            // The render domain must differ from baseURL's host (main routes 404 there): widgets at localhost.
            RENDER_DOMAIN: process.env.E2E_RENDER_DOMAIN ?? 'localhost',
        },
    },
});
