# 001 — Tareas

## [SHARED]
- [ ] Crear proyecto Google Cloud + OAuth client (dev y prod) y documentar en `docs/setup.md`. *(orquestador)*
- [x] Stubs: `auth.google.redirect` inicia sesión con el usuario fixture; `profile.edit` devuelve `ProfileFixtures::page()`. *(orquestador, Fase 0)*

## [BE]
- [ ] Instalar Socialite, configurar `services.google` y variables `.env.example`. — AC-001-01
- [x] Migración de `users` según data-model (quitar password, agregar google_id/avatar_url/locale). — AC-001-02, BR-001-4
- [ ] `UpsertGoogleUser` + tests unitarios (nuevo, existente, email existente). — AC-001-02/03/04
- [ ] `GoogleController::redirect/callback` con manejo de `InvalidStateException` y cancelación. — AC-001-01/05
- [x] `LogoutController`. — AC-001-06
- [x] Middleware `auth` → `home` con `intended` + flash. — AC-001-07
- [x] `HandleInertiaRequests::share()` devolviendo `SharedPropsData`; test de contrato. — AC-001-11
- [x] `SetLocale` middleware + `lang/{es,en}`. — AC-001-08
- [x] `ProfileController` edit/update/destroy + tests (confirmación incorrecta, borrado en cascada). — AC-001-08/09/10
- [x] Rate limiter `oauth` (definido en `AppServiceProvider`; se aplica a las rutas de Google cuando lleguen). — casos borde

## [FE]
- [x] Setup Inertia + Ziggy + i18n `t()` con `es`/`en`. — AC-001-11
- [x] `AppLayout` / `GuestLayout` con header (UserMenu / GoogleSignInButton) y footer con aviso legal Riot. — AC-001-12, C-SEC-9
- [x] `FlashToaster` accesible (`role="status"`). — AC-001-05/08
- [x] `Pages/Profile/Edit` con validación y estados de envío. — AC-001-08
- [x] Diálogo de borrado con confirmación por email (foco atrapado, Esc cierra). — AC-001-09/10
- [x] Vitest de UserMenu, FlashToaster, i18n.
- [x] Playwright: login stub → dashboard → logout.

> **2026-12-20:** por decisión del dueño, las 4 tareas de Google (Cloud, Socialite, `UpsertGoogleUser`, `GoogleController`) se dejan para el final de la Fase 1. Mientras tanto el login es el del stub (`APP_STUBS=true`). CR-001 (login por enlace mágico) queda propuesto, en pausa.
