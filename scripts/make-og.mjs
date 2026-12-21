/* global process, document */
// Regenerates public/og.png (1200×630, AC-006-09) from the landing hero.
// Usage: start the app with a build (no Vite dev server), then
//   node scripts/make-og.mjs http://127.0.0.1:8000/
// Rerun it when the product name or the hero copy changes (Q-006-2).
import { chromium } from '@playwright/test';

const url = process.argv[2] ?? 'http://127.0.0.1:8000/';
const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1200, height: 630 } });
await page.goto(url, { waitUntil: 'networkidle' });
await page.evaluate(() => {
    document.querySelector('p.bg-amber-400')?.remove(); // stub banner
    document.querySelector('header .ml-auto')?.remove(); // sign-in button
    document.querySelector('footer')?.remove();
    document.querySelector('main section .flex.flex-wrap.items-center.gap-3')?.remove(); // CTA row
    document.querySelectorAll('main > div > div > :not(:first-child)').forEach((el) => el.remove()); // below the hero
    document.querySelector('main').style.paddingTop = '72px';
    document.querySelector('main > div').style.maxWidth = '1080px';
});
await page.waitForTimeout(300);
await page.screenshot({ path: 'public/og.png' });
await browser.close();
