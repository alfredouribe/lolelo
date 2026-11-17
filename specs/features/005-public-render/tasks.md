# 005 — Tareas

## [SHARED]
- [ ] Dominio local `render.lolelo.test` (Laragon / hosts / Docker) y `RENDER_DOMAIN` en `.env.example`. *(orquestador, Fase 0)*
- [ ] Stubs `render.show` / `render.data` con `WidgetFixtures::render($status)` (`?status=pending` para probar). *(orquestador, Fase 0)*
- [ ] Checklist manual OBS/Streamlabs (`docs/obs-checklist.md`). — AC-005-13

## [BE]
- [ ] `routes/render.php` + grupo `render` sin sesión/CSRF + restricción de dominio del resto de rutas. — BR-005-1
- [ ] `RenderSecurityHeaders` middleware + test. — AC-005-11
- [ ] `WidgetRenderer::forToken` con caché por token. — AC-005-03/04
- [ ] `ShowWidgetController` + `render/show.blade.php` con JSON escapado. — AC-005-01/06
- [ ] `WidgetDataController` + `Cache-Control: no-store`. — AC-005-03/06
- [ ] `ViewTracker` (throttle 60 s). — AC-005-09
- [ ] Test "sin datos privados" en show y data. — AC-005-08
- [ ] `WidgetTokenController` + invalidación de caché. — AC-005-10
- [ ] Limiter `render`. — AC-005-15

## [FE]
- [ ] Configurar entry `render` en Vite con Preact (alias) + size-limit en CI. — AC-005-12
- [ ] `main.tsx` (hidratar desde `#widget-data`). — AC-005-01/02
- [ ] `Widget.tsx` con estados ok/stale/pending/unavailable/disabled. — AC-005-04
- [ ] `poller.ts` (intervalo del servidor, backoff, 404, reload por versión) + Vitest. — AC-005-02/05/06
- [ ] Fondo transparente y auto-tamaño. — AC-005-07/14
- [ ] Botón "Regenerar URL" con confirmación en `ObsUrlPanel` (004). — AC-005-10
- [ ] Playwright: transparencia y actualización.
