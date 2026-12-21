# 000 — Fundaciones (Fase 0) — Tareas del orquestador

## Hecho (v0.1.0, aprobado 2026-11-16)
- [x] `specs/constitution.md`, `glossary.md`, `data-model.md`, `decisions.md`, `contract.md`, `CHANGELOG.md`, plantilla de CR.
- [x] Specs completas 001–006; borradores 007–010 + backlog Fase 3.
- [x] Esqueleto Laravel 12.72 (bajado desde 13.42 para alinear con Prixma) + `spatie/laravel-data` 4.23 + `spatie/laravel-typescript-transformer` 3.3.
- [x] DTOs del contrato en `app/Data/` y enums en `app/Data/Enums/`.
- [x] `TypeScriptTransformerServiceProvider` → `resources/js/types/generated.ts`.
- [x] Fixtures en `app/Data/Fixtures/` (verificados: todos serializan; los DTOs de request validan y rechazan entradas inválidas).

## Hecho tras la aprobación (2026-11-16)
- [x] `git init`, rama `main`, tag `contract-v0.1.0`.
- [x] Inertia 2 + React 19 + TS + Tailwind 4 + Ziggy; dos builds de Vite: `vite.config.ts` (`app`, React) y `vite.render.config.ts` (`render`, Preact vía `@preact/preset-vite`).
  - Páginas Inertia que aún no existen caen en `Pages/_Placeholder.tsx` (muestra nombre + props), así todas las rutas stub son navegables.
  - **Ojo (D-04/D-05):** no poner un `tsconfig.json` dentro de `resources/js/render/`: esbuild aplica el tsconfig más cercano a cualquier importador y los templates se compilarían como Preact también en el dashboard. El typecheck de Preact vive en `tsconfig.render.json` (raíz) y solo cubre `render/main.tsx`.
- [x] `routes/stubs.php` (registrado desde `bootstrap/app.php` si `App\Support\Stubs::enabled()`: `APP_STUBS=true` y `APP_ENV != production`). 26 rutas del contrato (24 dominio principal + 2 render) con fixtures; las acciones validan con el DTO de request. Interruptores solo-stub documentados en la cabecera del archivo (`?empty=1`, `?case=`, `?status=`…).
- [x] ~~Docker Compose dev~~ → **reemplazado por Laragon** (MySQL 8.4 + Redis locales, D-02). Docker no está instalado y ya no es necesario. `render.lolelo.test` requiere entrada en `hosts` (ver README).
- [x] `.env.example` completo (MySQL, Redis con `predis` — D-16, `APP_STUBS`, `RENDER_DOMAIN`, `RIOT_API_KEY`, `GOOGLE_*`, locale `es`).
- [x] Pest 3 (+ plugin Laravel), Larastan nivel 6; Vitest + Testing Library; Playwright (Chromium); ESLint 9 + Prettier (`generated.ts` excluido de Prettier y ESLint: es código generado y CI compara byte a byte).
- [x] Test de contrato base: macros `assertInertiaPropsMatch(DTO::class, 'Component')` y `assertJsonMatchesDto(DTO::class)` en `tests/Support/ContractAssertions.php` (round-trip DTO: mismas claves, sin extras/faltantes, enums como string). Probadas contra 4 tipos de deriva en `tests/Unit/ContractAssertionsTest.php`. `tests/Contract/StubRoutesTest.php` cubre todas las rutas stub.
- [x] CI (`.github/workflows/ci.yml`): Pint, Larastan, Pest (SQLite + MySQL 8.4), `typescript:transform` + `git diff --exit-code resources/js/types`, `tsc`, ESLint, Prettier, Vitest, build + size-limit del entry render, E2E Playwright en modo stub.
- [x] `deploy/deploy.sh` y plantillas `deploy/nginx.conf`, `deploy/supervisor.conf`, `deploy/cron`. *(2026-12-20: reemplazadas por `deploy/nginx/`, `deploy/php-fpm/`, `deploy/supervisor/` + runbook `docs/deploy/README.md`, para un VPS compartido con otros sitios.)*

## Hallazgos durante Fase 0
- `User` usaba los atributos `#[Fillable]`/`#[Hidden]` de Laravel 13, que en Laravel 12 no existen y se ignoran en silencio (`password` quedaba visible al serializar). Corregido a `$fillable`/`$hidden`. Lo detectó Larastan.
- Un `Data` devuelto desde un POST responde 201; el contrato pide 200 → `response()->json($dto)` (nota añadida en contract.md).

## Estado verificado (2026-11-16)
Pest 72 ✓ · Larastan 0 errores · Pint ✓ · `tsc` (app + render) ✓ · ESLint ✓ · Prettier ✓ · Vitest 1 ✓ · Playwright 1 ✓ · build ✓ · entry render **4.7 KB gz** (límite 60) · tipos generados sin diff.
