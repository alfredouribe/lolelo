# 001 — Tareas

## [SHARED]
- [ ] Crear proyecto Google Cloud + OAuth client (dev y prod) y documentar en `docs/setup.md`. *(orquestador)*
- [ ] Stubs: `auth.google.redirect` inicia sesión con el usuario fixture; `profile.edit` devuelve `ProfileFixtures::page()`. *(orquestador, Fase 0)*

## [BE]
- [ ] Instalar Socialite, configurar `services.google` y variables `.env.example`. — AC-001-01
- [ ] Migración de `users` según data-model (quitar password, agregar google_id/avatar_url/locale). — AC-001-02, BR-001-4
- [ ] `UpsertGoogleUser` + tests unitarios (nuevo, existente, email existente). — AC-001-02/03/04
- [ ] `GoogleController::redirect/callback` con manejo de `InvalidStateException` y cancelación. — AC-001-01/05
- [ ] `LogoutController`. — AC-001-06
- [ ] Middleware `auth` → `home` con `intended` + flash. — AC-001-07
- [ ] `HandleInertiaRequests::share()` devolviendo `SharedPropsData`; test de contrato. — AC-001-11
- [ ] `SetLocale` middleware + `lang/{es,en}`. — AC-001-08
- [ ] `ProfileController` edit/update/destroy + tests (confirmación incorrecta, borrado en cascada). — AC-001-08/09/10
- [ ] Rate limiter `oauth`. — casos borde

## [FE]
- [ ] Setup Inertia + Ziggy + i18n `t()` con `es`/`en`. — AC-001-11
- [ ] `AppLayout` / `GuestLayout` con header (UserMenu / GoogleSignInButton) y footer con aviso legal Riot. — AC-001-12, C-SEC-9
- [ ] `FlashToaster` accesible (`role="status"`). — AC-001-05/08
- [ ] `Pages/Profile/Edit` con validación y estados de envío. — AC-001-08
- [ ] Diálogo de borrado con confirmación por email (foco atrapado, Esc cierra). — AC-001-09/10
- [ ] Vitest de UserMenu, FlashToaster, i18n.
- [ ] Playwright: login stub → dashboard → logout.
