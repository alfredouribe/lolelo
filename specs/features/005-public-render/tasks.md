# 005 — Tareas

## [SHARED]
- [x] Dominio local `render.lolelo.test` (Laragon / hosts / Docker) y `RENDER_DOMAIN` en `.env.example`. *(orquestador, Fase 0)*
- [x] Stubs `render.show` / `render.data` con `WidgetFixtures::render($status)` (`?status=pending` para probar). *(orquestador, Fase 0)*
- [ ] Checklist manual OBS/Streamlabs (`docs/obs-checklist.md`): documento escrito, falta la pasada en OBS real. — AC-005-13

## [BE]
- [x] `routes/render.php` + grupo `render` sin sesión/CSRF + restricción de dominio del resto de rutas. — BR-005-1
- [x] `RenderSecurityHeaders` middleware + test. — AC-005-11
- [x] `WidgetRenderer::forToken` con caché por token. — AC-005-03/04
- [x] `ShowWidgetController` + `render/show.blade.php` con JSON escapado. — AC-005-01/06
- [x] `WidgetDataController` + `Cache-Control: no-store`. — AC-005-03/06
- [x] `ViewTracker` (throttle 60 s). — AC-005-09
- [x] Test "sin datos privados" en show y data. — AC-005-08
- [x] `WidgetTokenController` + invalidación de caché. — AC-005-10
- [x] Limiter `render`. — AC-005-15

## [FE]
- [x] Configurar entry `render` en Vite con Preact (alias) + size-limit en CI. — AC-005-12
- [x] `main.tsx` (hidratar desde `#widget-data`). — AC-005-01/02
- [x] `Widget.tsx` con estados ok/stale/pending/unavailable/disabled. — AC-005-04
- [x] `poller.ts` (intervalo del servidor, backoff, 404, reload por versión) + Vitest. — AC-005-02/05/06
- [x] Fondo transparente y auto-tamaño. — AC-005-07/14
- [x] Botón "Regenerar URL" con confirmación en `ObsUrlPanel` (004). — AC-005-10
- [x] Playwright: transparencia y actualización.

## Notas de implementación (2026-12-20)
- **Dominio local:** además de `render.lolelo.test` (Laragon + hosts), con `php artisan serve` sirve `RENDER_DOMAIN=127.0.0.1` y `APP_URL=http://localhost:8000`: hosts distintos, cookies separadas. `PublicToken::url()` conserva el puerto de `APP_URL`. Playwright usa `RENDER_DOMAIN=localhost` (su baseURL es 127.0.0.1).
- **Restricción del dominio principal:** en vez de envolver `web.php` en `Route::domain(app.domain)` (rompía la generación de URLs de Ziggy/redirects con puerto), el middleware `RejectRenderDomain` va primero en el grupo `web` y responde 404 si el host es el de render (sin llegar a crear sesión).
- **Caché por token:** `WidgetSnapshot` (widget + template + los campos del jugador que usa `StatsReader`) 60 s en caché; se invalida en `Widget::saved/deleted` y cuando cambia `players.last_sync_error`. Con caché caliente `render.data` no hace queries (test).
- **`last_viewed_at`** se toca también en `render.show` (no solo en `render.data`): OBS carga `show` primero y así el TTL corto de 003 arranca sin esperar el primer polling. Se escribe con query builder (`toBase()`), sin eventos ni `updated_at`.
- **CSP en desarrollo:** con `public/render.hot` y `APP_ENV=local` se añaden `http:`/`ws:` (el origen de Vite suele ser `http://[::1]:5174`, que CSP no admite como host).
- **Estados:** `unavailable` conserva los últimos datos pintados; `pending`/`disabled` no pintan nada; 404 detiene el polling y vacía el widget; cambio de `templateVersion` → `location.reload()`.
