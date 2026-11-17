# 005 — Plan técnico

## Rutas y middleware
- `routes/render.php`, registrado en `bootstrap/app.php`:
  ```php
  ->withRouting(..., then: function () {
      Route::domain(config('app.render_domain'))
          ->middleware('render')   // grupo mínimo: sin StartSession, sin VerifyCsrfToken, sin Inertia
          ->group(base_path('routes/render.php'));
  })
  ```
- Grupo `render`: `throttle:render`, `RenderSecurityHeaders` (CSP + headers AC-005-11).
- Las rutas del dominio principal se restringen a `config('app.domain')` para que `render.*` no sirva el dashboard.

## Backend
- `App\Http\Controllers\Render\ShowWidgetController` → `view('render.show', ['data' => WidgetRenderData, 'json' => ...])`.
- `App\Http\Controllers\Render\WidgetDataController` → `WidgetRenderData` JSON.
- `App\Render\WidgetRenderer::forToken(string $token): ?WidgetRenderData` — busca widget (cache 60 s por token, invalidada al regenerar/editar), arma `config`, llama `StatsReader`, calcula `pollIntervalSeconds`.
- `App\Render\ViewTracker::touch(Widget)` — throttle 60 s con `Cache::add`.
- `App\Http\Controllers\WidgetTokenController` (dominio principal) → regenera token, invalida caché del token viejo.
- `resources/views/render/show.blade.php` — HTML mínimo: `@vite('resources/js/render/main.tsx')`, sin `@inertia`.

## Frontend — entry `render`
```
resources/js/render/
  main.tsx          # lee #widget-data, monta <Widget/>, arranca poller
  Widget.tsx        # registry[templateSlug] + estados (AC-005-04)
  poller.ts         # setTimeout encadenado, backoff, 404 stop, reload por templateVersion
  templates/        # (de 004)
```
- `vite.config.ts`: dos inputs (`resources/js/app.tsx`, `resources/js/render/main.tsx`); alias `react` → `preact/compat` **solo** para el entry render (build separado `vite build --config vite.render.config.ts` si los alias por entry no son viables en un solo build).
- `size-limit` en `package.json` sobre el chunk del entry render: límite 60 KB gz (alerta a 20 KB).

## Tests
- Pest: show 200 con JSON embebido escapado; data ok/stale/pending/unavailable/disabled; 404 token; sin datos privados (assert sobre claves prohibidas); headers CSP y sin `Set-Cookie`; `last_viewed_at` throttled; regenerar token invalida el viejo; rate limit.
- Vitest: `poller` (intervalos, backoff, 404 stop, reload por versión) con fake timers; `Widget` estados.
- Playwright: abrir `/w/{token}` con stubs, verificar fondo transparente (screenshot sobre fondo de color), actualización tras cambiar fixture.
- Manual: checklist OBS (Windows) + Streamlabs en `docs/obs-checklist.md`.
