# 006 — Plan técnico

## Backend
- `App\Http\Controllers\LandingController` → `LandingPageData` (`platforms`, `defaultPlatform = LA1`, templates de DB, `sampleVariables` = variables de demostración estáticas definidas en `config/landing.php`, **no** de un jugador real).
- `App\Http\Controllers\TryPreviewController` (JSON) → `TryPreviewRequestData` → `App\Actions\Landing\BuildTryPreview`:
  1. `Cache::remember("riot:account:{platform}:{riotId}", 600, accountByRiotId)`.
  2. `Cache::remember("try:stats:{puuid}:{queue}", 300, summoner + league)`.
  3. `VariablesBuilder` con `streak = 0`.
  4. Responde `TryPreviewResponseData` con `TemplateSummaryData.defaultConfig`.
- Excepciones de dominio → `ErrorData` con status de contract.md (handler en `bootstrap/app.php` para rutas JSON).
- Limiter `try-preview` (por minuto y por día) + regla BR-006-3 en `RiotRateLimiter::hasHeadroom()`.
- `LegalController` o `Route::inertia('/legal/terms', 'Legal/Terms')`.

## Frontend
```
Pages/Landing.tsx
Pages/Legal/Terms.tsx, Privacy.tsx
Components/landing/
  Hero.tsx  TryItForm.tsx  TryItResult.tsx  TemplateShowcase.tsx  Features.tsx  Faq.tsx
lib/tryDraft.ts        # sessionStorage borrador post-login (AC-006-07)
```
- `TryItForm` usa `fetch` + TanStack Query `useMutation` con header `X-XSRF-TOKEN` (cookie de Laravel).
- `TemplateShowcase` reutiliza el registry de `render/templates`.
- Imagen OG estática en `public/og.png`.

## Tests
- Pest: try.preview ok / 404 / 422 / 429 (minuto y día) / 503 / sin persistencia (`assertDatabaseCount`) / caché (Riot llamado una vez en 2 requests) / headroom.
- Vitest: `TryItForm` estados, `tryDraft`.
- Playwright (stub): probar Riot ID → ver preview → cambiar template → CTA login.
- Lighthouse CI (opcional) sobre `home`.
