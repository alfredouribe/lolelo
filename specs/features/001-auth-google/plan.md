# 001 — Plan técnico

## Paquetes
- `laravel/socialite` (driver `google`).
- `inertiajs/inertia-laravel`, `tightenco/ziggy` (ya parte de Fase 0).

## Configuración
- `.env`: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI=${APP_URL}/auth/google/callback`.
- `config/services.php` → `google`.
- `SESSION_DOMAIN=null`, `SESSION_SECURE_COOKIE=true` en producción, `SESSION_DRIVER=redis`.

## Migraciones
- Modificar `0001_01_01_000000_create_users_table` (proyecto nuevo, sin datos): quitar `password`, `email_verified_at`; agregar `avatar_url` (nullable), `google_id` (unique), `locale` (default `es`). Quitar tabla `password_reset_tokens`.

## Backend
- `App\Http\Controllers\Auth\GoogleController` — `redirect()`, `callback()`.
- `App\Actions\Auth\UpsertGoogleUser` — lógica de AC-001-02/03/04 (testeable aislada).
- `App\Http\Controllers\Auth\LogoutController` (invokable).
- `App\Http\Controllers\ProfileController` — `edit`, `update(ProfileUpdateData)`, `destroy(ProfileDeleteData)`.
- `App\Http\Middleware\HandleInertiaRequests::share()` → `SharedPropsData::from(...)`.
- `App\Http\Middleware\SetLocale` — aplica `user.locale` (o `es`) a `App::setLocale`.
- Middleware `auth` con `redirectGuestsTo(fn () => route('home'))` en `bootstrap/app.php`.
- `lang/es/auth.php`, `lang/en/auth.php` (mensajes flash).
- Rate limiter `oauth`.

## Frontend
- `resources/js/app.tsx` (setup Inertia, Ziggy, i18n por `locale`).
- `Layouts/AppLayout.tsx` (header con `UserMenu`, footer con aviso legal Riot), `Layouts/GuestLayout.tsx`.
- `Components/GoogleSignInButton.tsx` (enlace `<a href={route('auth.google.redirect')}>`, no fetch — es una navegación completa).
- `Components/FlashToaster.tsx` (lee `flash` de shared props).
- `Pages/Profile/Edit.tsx`: formulario `useForm<ProfileUpdateData>`, sección "Zona peligrosa" con diálogo de confirmación (`ProfileDeleteData`).
- `i18n/es.ts`, `i18n/en.ts`, `i18n/index.ts` (`t(key, params)`).

## Tests
- Pest Feature: callback crea usuario / actualiza / vincula por email / state inválido (mock de `Socialite::driver('google')`); logout; guards de rutas; profile update/destroy; shared props con contrato (`SharedPropsData::validate` sobre la prop recibida).
- Vitest: `UserMenu`, `FlashToaster`, `t()`.
- Playwright: en modo stub, "Entrar con Google" → dashboard (login stub).
