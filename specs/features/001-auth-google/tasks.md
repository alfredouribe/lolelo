# 001 — Tareas

## [SHARED]
- [x] Crear proyecto Google Cloud + OAuth client (dev y prod) y documentar en `docs/setup.md`. *(orquestador + dueño; cliente de **dev** creado 2026-12-21; el de prod se agrega con el dominio del deploy)*
- [x] Stubs: `auth.google.redirect` inicia sesión con el usuario fixture; `profile.edit` devuelve `ProfileFixtures::page()`. *(orquestador, Fase 0)*

## [BE]
- [x] Instalar Socialite, configurar `services.google` y variables `.env.example`. — AC-001-01
- [x] Migración de `users` según data-model (quitar password, agregar google_id/avatar_url/locale). — AC-001-02, BR-001-4
- [x] `UpsertGoogleUser` + tests unitarios (nuevo, existente, email existente). — AC-001-02/03/04
- [x] `GoogleController::redirect/callback` con manejo de `InvalidStateException` y cancelación. — AC-001-01/05
- [x] `LogoutController`. — AC-001-06
- [x] Middleware `auth` → `home` con `intended` + flash. — AC-001-07
- [x] `HandleInertiaRequests::share()` devolviendo `SharedPropsData`; test de contrato. — AC-001-11
- [x] `SetLocale` middleware + `lang/{es,en}`. — AC-001-08
- [x] `ProfileController` edit/update/destroy + tests (confirmación incorrecta, borrado en cascada). — AC-001-08/09/10
- [x] Rate limiter `oauth` (definido en `AppServiceProvider`, aplicado a `auth.google.*` junto con `guest`). — casos borde

## [FE]
- [x] Setup Inertia + Ziggy + i18n `t()` con `es`/`en`. — AC-001-11
- [x] `AppLayout` / `GuestLayout` con header (UserMenu / GoogleSignInButton) y footer con aviso legal Riot. — AC-001-12, C-SEC-9
- [x] `FlashToaster` accesible (`role="status"`). — AC-001-05/08
- [x] `Pages/Profile/Edit` con validación y estados de envío. — AC-001-08
- [x] Diálogo de borrado con confirmación por email (foco atrapado, Esc cierra). — AC-001-09/10
- [x] Vitest de UserMenu, FlashToaster, i18n.
- [x] Playwright: login stub → dashboard → logout.

> **2026-12-20:** por decisión del dueño, las 4 tareas de Google (Cloud, Socialite, `UpsertGoogleUser`, `GoogleController`) se dejan para el final de la Fase 1. Mientras tanto el login es el del stub (`APP_STUBS=true`). CR-001 (login por enlace mágico) queda propuesto, en pausa.

## Notas de implementación (2026-12-21, Google)
- `laravel/socialite` ^5.33; `config/services.php` → `google`. El driver de Google ya pide `openid profile email` por defecto, no se agregan más.
- `App\Actions\Auth\UpsertGoogleUser`: si el email nuevo de Google ya lo usa otra cuenta, se conserva el anterior (evita violar el índice único).
- `GoogleController::callback`: cancelación (`?error=…` o sin `code`), `state` inválido, Google caído o respuesta sin email → `home` con flash `auth.google_failed`; el log solo guarda la clase de la excepción.
- Tests en `tests/Feature/Auth/GoogleAuthTest.php` (Socialite simulado). Verificado además contra el cliente real: el redirect sale a Google con el client_id y la URI de `.env`. El ida y vuelta completo con una cuenta lo prueba el dueño.
