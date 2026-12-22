# 006 — Tareas

## [SHARED]
- [x] Copy de la landing, nombre del producto, textos legales y aviso Riot exacto. *(producto)* — Q-006-2, AC-006-10/11 — nombre ShowmElo (CR-010); textos legales completos (CR-011, sin revisión de abogado).
- [x] Stubs `home` (`LandingFixtures::page()`) y `try.preview` (`LandingFixtures::tryPreview()`, `?fail=404|429|503`). *(orquestador, Fase 0)*

## [BE]
- [x] `LandingController` + `config/landing.php` (sampleVariables) + contrato. — AC-006-01
- [x] `BuildTryPreview` con cachés y timeout total 6 s. — AC-006-04, BR-006-2
- [x] `TryPreviewController` + mapeo de errores a `ErrorData`. — AC-006-05
- [x] Limiter `try-preview` (min + día) y `hasHeadroom()`. — AC-006-06, BR-006-3
- [x] Rutas `legal.*`. — AC-006-10
- [x] Tests Pest de todos los casos.

## [FE]
- [x] `Landing` layout + Hero + Features + FAQ + footer legal. — AC-006-01/08/11
- [x] ~~`TemplateShowcase` con `sampleVariables`.~~ — AC-006-01 — retirada por CR-003 (la nube la reemplaza).
- [x] `TryItForm` (parseo Riot ID, plataforma, cola, template, estados). — AC-006-02/05/12
- [x] `TryItResult` con cambio de template local. — AC-006-03
- [x] `tryDraft` + "Continuar donde quedaste" en dashboard. — AC-006-07
- [x] Páginas `Legal/Terms`, `Legal/Privacy`. — AC-006-10
- [x] SEO/OG + revisión Lighthouse. — AC-006-09 — CR-011: móvil Performance 89–91, Accessibility/Best Practices/SEO 100 (ver notas).
- [x] Playwright (stub) del flujo de prueba.
- [x] Hero con nube orbital: `cloud/orbit.ts` (matemática pura), `deck.ts`, `CardCloud`, `CloudPreviewDialog`, `HeroCloud`; `Shell` con slot `hero`; `TryItForm` con template controlado. — CR-003, AC-006-01/13–17
- [x] Tests de la nube (Vitest: órbita, mazo, modal → formulario; Playwright: tarjeta → modal → Escape → probar). — CR-003

## Notas de implementación (2026-12-20)
- **Textos (Q-006-2):** copy de la landing y páginas legales son **borradores** escritos por ingeniería a partir de lo que la app guarda de verdad (C-PRIV-1, CR-002). Las legales muestran el aviso "Texto provisional"; faltan nombre del producto y `[CORREO_DE_CONTACTO]`. El aviso de Riot en el footer ya existía (C-SEC-9).
- **Sin TanStack Query:** `TryItForm` usa `fetch` + cookie `XSRF-TOKEN` (`lib/tryPreview.ts`), igual que `players.lookup`; una dependencia para un solo formulario no compensaba.
- **Cachés de `try.preview`:** la cuenta usa la misma clave que `ResolvePlayer` (`riot:account:…`, 10 min); stats en `try:stats:{platform}:{puuid}:{queue}` 5 min. El timeout total de 6 s se controla entre llamadas (cada llamada a Riot ya tiene su propio timeout de 5 s).
- **BR-006-3:** `RiotRateLimiter::hasHeadroom($host, 0.2)` solo se consulta antes de llamadas que no están en caché.
- **Borrador post-login (AC-006-07):** `sessionStorage` → banner en el dashboard → `/widgets/create?draft=1` precarga Riot ID, servidor, cola y template y busca el jugador. No se crea nada solo.
- **SEO:** meta description y Open Graph se renderizan en `app.blade.php` (los crawlers no ejecutan JS). `public/og.png` se genera con `node scripts/make-og.mjs <url>`; **regenerarla cuando haya nombre de producto**.
- **Lighthouse móvil (home):** Accessibility 96, SEO 100, Best Practices 100. Performance **63 sin compresión** (`php artisan serve`) y **82 con gzip** (proxy local); LCP 4,4 s porque la página se pinta en el cliente (153 KB gz de React + Inertia). Para ≥ 90: compresión en el servidor de producción (obligatoria) **e Inertia SSR** (decisión de infraestructura pendiente).
- **CR-003 (2026-12-21):** sin dependencias JS nuevas (chunk `Landing` 8,7 KB gz); solo `@fontsource/instrument-serif` (latin 400 italic). Velocidades medidas en Chromium: ~16 px/300 ms en reposo, ~220 px/300 ms durante el scroll, de vuelta a la base en < 1,2 s. Respecto al prompt se ajustaron `damping` 0.92 → 0.9 y el suavizado 0.1 → 0.2 para cumplir "< 1 s". Lighthouse **pendiente de volver a medir** (no hay Lighthouse local).
- `app.tsx`: el glob de páginas excluye `__tests__` (antes se empaquetaban los tests y Vitest en chunks muertos).

## Notas CR-011 (2026-12-21)
- **SSR:** `App\Inertia\PublicPagesSsrGateway` solo manda a SSR `home`, `legal.terms` y `legal.privacy` (conexión 0,5 s, total 2 s); si falla, la página se pinta en el cliente. Bundle `bootstrap/ssr` (`npm run build`), proceso `inertia:start-ssr` bajo Supervisor (`deploy/supervisor/lolelo-ssr.conf`). En tests está apagado (`phpunit.xml`).
- **Hidratación:** `useMediaQuery` usa `useSyncExternalStore` (en el servidor es `false`); `useNearViewport` arranca en `false`.
- **Rendimiento:** la nube se monta tras `load` + `requestIdleCallback` (respaldo 1,5 s) y de 2 en 2 vistas previas; las miniaturas del selector de plantillas se montan al acercarse al viewport; `content-visibility: auto` bajo el hero; el título del hero usa Inter (latin 400, `swap`, precargada) en vez de las fuentes de los widgets (`block`); `fitName` agrupa lecturas y escrituras en un solo `requestAnimationFrame`.
- **Lighthouse 12.8 móvil, con gzip (proxy local sobre `artisan serve`, TTFB ~545 ms):** `home` es Performance 89–91 (FCP 2,4 s, LCP 2,8 s, TBT 70–170 ms), en 92, `/legal/privacy` 98; escritorio 99. Accessibility, Best Practices y SEO 100 en todas. En producción (nginx, HTTP/2) debería quedar igual o mejor.
- **Textos de los JSON-LD FAQ:** `lang/{es,en}/landing.php` (`faq`) debe ser idéntico a `resources/js/i18n` (lo verifica `tests/Feature/Seo/SeoTest.php`).
