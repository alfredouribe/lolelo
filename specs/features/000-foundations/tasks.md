# 000 — Fundaciones (Fase 0) — Tareas del orquestador

## Hecho (v0.1.0, pendiente de aprobación)
- [x] `specs/constitution.md`, `glossary.md`, `data-model.md`, `decisions.md`, `contract.md`, `CHANGELOG.md`, plantilla de CR.
- [x] Specs completas 001–006; borradores 007–010 + backlog Fase 3.
- [x] Esqueleto Laravel 12.72 (bajado desde 13.42 para alinear con Prixma) + `spatie/laravel-data` 4.23 + `spatie/laravel-typescript-transformer` 3.3.
- [x] DTOs del contrato en `app/Data/` y enums en `app/Data/Enums/`.
- [x] `TypeScriptTransformerServiceProvider` → `resources/js/types/generated.ts`.
- [x] Fixtures en `app/Data/Fixtures/` (verificados: todos serializan; los DTOs de request validan y rechazan entradas inválidas).

## Pendiente antes de lanzar los agentes (tras aprobación)
- [ ] `git init`, rama `main`, tag `contract-v0.1.0`.
- [ ] Inertia 2 + React 19 + TS + Tailwind 4 + Ziggy; Vite con 2 entries (`app`, `render`) y alias Preact para `render`.
- [ ] `routes/stubs.php` (cargado si `APP_STUBS=true` y `APP_ENV != production`) con todas las rutas del contrato devolviendo fixtures.
- [ ] Docker Compose dev: `php` (8.3-fpm + pdo_mysql + redis), `nginx`, `mysql:8`, `redis:7`, `queue` worker, `scheduler`. Dominios `lolelo.test` y `render.lolelo.test`.
- [ ] `.env.example` completo (DB mysql, Redis, `RENDER_DOMAIN`, `RIOT_API_KEY`, `GOOGLE_*`, `APP_STUBS`).
- [ ] Pest (+ plugin Laravel), Larastan; Vitest; Playwright; ESLint + Prettier (+ Prettier para `generated.ts`).
- [ ] Test de contrato base: helper `assertInertiaPropsMatch(DTO::class)` que valida props con el DTO.
- [ ] CI (GitHub Actions): Pint, Larastan, Pest, `typescript:transform` + `git diff --exit-code resources/js/types`, `tsc --noEmit`, ESLint, Vitest, build + size-limit del entry render.
- [ ] Script de deploy (`deploy.sh`) y plantillas Supervisor/Nginx/cron en `deploy/`.
