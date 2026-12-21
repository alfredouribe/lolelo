# 001 — Auth con Google

> Estado: **🚧 En implementación** (aprobada v0.1.0 el 2026-11-16; Google al final de la Fase 1) · Fase 1 · Dueños: BE + FE

## Contexto y objetivo
Los streamers necesitan una cuenta para crear y administrar widgets. En el MVP el único método de login es Google OAuth (sin contraseñas), con sesión estándar de Laravel. Google no aporta datos de LoL: la cuenta de juego se vincula en 002.

## Historias de usuario
- **US-001-1** Como visitante, quiero entrar con mi cuenta de Google con un clic para no crear otra contraseña.
- **US-001-2** Como usuario, quiero cerrar sesión desde cualquier página.
- **US-001-3** Como usuario, quiero ver y editar mi nombre visible y el idioma de la interfaz.
- **US-001-4** Como usuario, quiero eliminar mi cuenta y todos mis datos.

## Criterios de aceptación
- **AC-001-01** *Given* un visitante en la landing, *When* pulsa "Entrar con Google", *Then* es redirigido a Google con scopes `openid email profile` y un `state` anti-CSRF.
- **AC-001-02** *Given* un usuario nuevo que aprueba en Google, *When* vuelve al callback, *Then* se crea `users` con `name, email, avatar_url, google_id, locale=es`, se inicia sesión (`remember = true`) y se redirige a `dashboard`.
- **AC-001-03** *Given* un usuario existente (mismo `google_id`), *When* vuelve al callback, *Then* se actualizan `avatar_url` (y `email` si cambió) sin tocar `name` ni `locale`, y se redirige a la URL `intended` o a `dashboard`.
- **AC-001-04** *Given* un `google_id` nuevo cuyo email ya existe en `users`, *When* vuelve al callback, *Then* se vincula `google_id` a ese usuario (Google verifica emails) y se inicia sesión.
- **AC-001-05** *Given* el usuario cancela en Google o el `state` no coincide, *When* vuelve al callback, *Then* se redirige a `home` con flash `error` "No se pudo iniciar sesión con Google" y no se crea usuario.
- **AC-001-06** *Given* un usuario autenticado, *When* hace POST `logout`, *Then* se invalida la sesión, se regenera el token CSRF y se redirige a `home`.
- **AC-001-07** *Given* un visitante sin sesión, *When* entra a cualquier ruta con auth (`dashboard`, `widgets.*`, `players.lookup`, `profile.*`), *Then* se redirige a `home` guardando `intended`, con flash "Inicia sesión para continuar".
- **AC-001-08** *Given* un usuario en `profile.edit`, *When* cambia nombre (1..60) y/o locale y guarda, *Then* se persiste, se muestra flash de éxito y la UI cambia de idioma sin recargar manualmente.
- **AC-001-09** *Given* un usuario en `profile.edit`, *When* escribe su email exacto en el campo de confirmación y confirma el borrado, *Then* se eliminan en cascada el usuario y sus widgets (los `players` son caché compartida, CR-002); se cierra sesión y se redirige a `home` con flash.
- **AC-001-10** *Given* la confirmación no coincide con el email, *When* intenta borrar, *Then* error de validación en `confirmation` y no se borra nada.
- **AC-001-11** Todas las páginas Inertia reciben `SharedPropsData` con `auth.user` (o null) y `locale`.
- **AC-001-12** El header muestra avatar + nombre con menú (Perfil, Cerrar sesión) cuando hay sesión; botón "Entrar con Google" cuando no.

## Reglas de negocio
- **BR-001-1** Solo se guardan `name, email, avatar_url, google_id` de Google (C-PRIV-1).
- **BR-001-2** `locale` inicial: `es`. (Fase 3 podría inferirlo de `Accept-Language`.) Los visitantes ven la UI en `es`, salvo la landing, que sigue al navegador ([CR-007](../../change-requests/CR-007-browser-language.md), AC-006-18).
- **BR-001-3** La sesión vive solo en el dominio principal (cookie host-only), nunca en `render.*` (C-SEC-7).
- **BR-001-4** No hay registro con email/contraseña ni recuperación de contraseña en el MVP. Se eliminan del esqueleto las columnas `password`, `email_verified_at` y la tabla `password_reset_tokens`.

## Casos borde y errores
- Google devuelve usuario sin avatar → `avatar_url = null`; la UI muestra iniciales.
- Google caído / timeout en el intercambio de código → flash error, log warning (sin datos personales).
- Usuario borra su cuenta con widgets activos en OBS → sus URLs públicas responden 404 a partir de ese momento.
- Rate limit `oauth` excedido → 429 con página de error simple.
- Usuario autenticado entra a `/auth/google/redirect` → redirect a `dashboard`.

## Fuera de alcance
Login con Twitch y RSO (Fase 3), 2FA, cambio de email, exportación de datos.

## Dependencias
- Contrato: `SharedPropsData`, `AuthUserData`, `ProfilePageData`, `ProfileUpdateData`, `ProfileDeleteData`.
- Rutas: `auth.google.redirect`, `auth.google.callback`, `logout`, `dashboard`, `profile.*`.
- Externo: proyecto en Google Cloud con OAuth consent screen (requiere URLs de política de privacidad y términos → páginas `legal.*` de 006).

## Preguntas abiertas
- **Q-001-1** ¿Se requiere aceptar términos/privacidad explícitamente en el primer login (checkbox) o basta con el aviso "Al continuar aceptas…"? *Propuesta: aviso bajo el botón.* **→ Resuelta 2026-11-16: se acepta la propuesta.**
- **Q-001-2** ¿Borrado de cuenta inmediato o con periodo de gracia (soft delete 30 días)? *Propuesta: inmediato en MVP.* **→ Resuelta 2026-11-16: se acepta la propuesta.**
