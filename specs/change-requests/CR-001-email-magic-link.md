# CR-001 — Login / registro con email por enlace mágico

- **Autor:** orquestador
- **Fecha:** 2026-12-20
- **Feature(s) afectada(s):** 001-auth-google (y 006-landing por el formulario en la landing)
- **Estado:** propuesto — en pausa (2026-12-20: el dueño decide seguir con el stub)

## Motivo
El dueño del producto pide poder crear cuenta escribiendo el email a mano, sin depender de Google. El proyecto de Google Cloud y el OAuth client quedan para el final de la Fase 1; mientras tanto el producto debe poder usarse con login real (no solo el stub).

Con el contrato actual no se puede: BR-001-4 prohíbe registro sin Google y `users.google_id` es obligatorio.

Decisión del dueño (2026-12-20): **enlace mágico (magic link), sin contraseñas**. Así se mantiene el espíritu de BR-001-4 (no hay contraseñas ni recuperación de contraseña) y el email queda verificado por diseño.

## Cambio propuesto

### Flujo
1. El visitante escribe su email en la landing / header y pulsa "Enviar enlace".
2. `POST /auth/email` → siempre responde igual (302 `back` + flash `success` "Si el email es válido, te enviamos un enlace"), exista o no la cuenta (anti-enumeración).
3. Se envía un correo con un enlace de un solo uso, válido 15 min: `GET /auth/email/{token}`.
4. Al abrirlo: si no existe usuario con ese email se crea (`name` = parte local del email, editable en perfil; `avatar_url = null`; `google_id = null`; `locale = es`). Se inicia sesión (`remember = true`) y se redirige a `intended` o `dashboard`.
5. Token vencido, usado o inexistente → `home` con flash `error` "El enlace no es válido o ya expiró".

Vinculación con Google: si luego entra con Google un email que ya existe, aplica AC-001-04 tal cual (se vincula `google_id`). Si existe una cuenta de Google y pide enlace con el mismo email, entra a esa misma cuenta.

### Rutas (contract.md)
```
// después (nuevas)
| POST | /auth/email         | auth.email.send   | guest | 302 → back (flash success) | EmailLoginRequestData | 001 |
| GET  | /auth/email/{token} | auth.email.verify | guest | 302 → dashboard (o intended) | — | 001 |
```

### DTO nuevo (`app/Data/Auth/EmailLoginRequestData.php`)
```php
final class EmailLoginRequestData extends Data
{
    public function __construct(
        #[Required, Email, Max(255)]
        public string $email,
    ) {}
}
```
Sin cambios en `AuthUserData`, `SharedPropsData` ni `ProfilePageData` (no exponen `google_id`).

### Modelo de datos (data-model.md)
```
// antes
users.google_id   varchar(64)  NOT NULL  unique

// después
users.google_id   varchar(64)  NULL      unique   (MySQL admite varios NULL en un unique)

// nueva tabla
email_login_tokens
  id          bigint PK
  email       varchar(255)   index (normalizado: trim + minúsculas)
  token_hash  char(64)       unique (sha256 del token; el token en claro solo va en el correo)
  expires_at  timestamp
  used_at     timestamp NULL
  created_at  timestamp
```
Pedir un enlace nuevo invalida los anteriores sin usar del mismo email. Limpieza diaria (`model:prune`) de tokens con más de 24 h.

### Reglas de negocio (spec 001)
- **BR-001-4** (reescrita): no hay contraseñas ni recuperación de contraseña. Métodos de login: Google OAuth y enlace mágico por email. Se eliminan del esqueleto `password`, `email_verified_at` y `password_reset_tokens`.
- **BR-001-5** (nueva): el enlace es de un solo uso, expira a los 15 min y solo se guarda su hash.
- **C-PRIV-1** (constitución, ampliada): por enlace mágico solo se guarda `email` (y el `name` derivado).

### Criterios de aceptación nuevos
- **AC-001-13** *Given* un visitante, *When* envía un email válido, *Then* recibe el flash genérico y se envía un correo con enlace de un solo uso (15 min). Un email inválido → error de validación en `email`.
- **AC-001-14** *Given* un enlace válido de un email sin cuenta, *When* lo abre, *Then* se crea el usuario (`name` = parte local, `locale=es`, `google_id=null`), se inicia sesión y se redirige a `dashboard`.
- **AC-001-15** *Given* un enlace válido de un email con cuenta, *When* lo abre, *Then* inicia sesión en esa cuenta y se redirige a `intended` o `dashboard`.
- **AC-001-16** *Given* un enlace vencido, ya usado o inexistente, *When* lo abre, *Then* redirige a `home` con flash `error` y no inicia sesión.
- **AC-001-12** (modificado): sin sesión, el header muestra "Entrar con Google" **y** la opción "Entrar con email".

### Rate limits
```
| email-login | auth.email.send   | 5/min por IP y 3 cada 10 min por email |
| oauth       | auth.google.*, auth.email.verify | 20/min por IP |
```

### Google sin configurar (sin cambio de contrato)
Si `GOOGLE_CLIENT_ID` está vacío fuera de modo stub, `auth.google.redirect` vuelve a `home` con flash `error` "Login con Google no disponible" en vez de fallar.

### Stubs
- `POST /auth/email`: valida con el DTO y responde el flash genérico, sin enviar correo.
- `GET /auth/email/{token}`: cualquier token inicia sesión con el usuario fixture; el token `expired` simula AC-001-16.

## Impacto
- **Backend:** migración (`google_id` nullable + `email_login_tokens`), `EmailLoginToken` model, `SendEmailLoginLink` / `ConsumeEmailLoginToken` actions, `EmailLoginController`, mailable `EmailLoginLink` (es/en), rate limiter, tests. Correo en local: `MAIL_MAILER=log`. En prod hará falta un proveedor SMTP/API (pendiente de producto, no bloquea).
- **Frontend:** formulario `EmailLoginForm` (header y landing), estados de envío/éxito, textos i18n, Vitest + Playwright (login por email en stub).
- **SemVer:** **minor → v0.2.0** (rutas y DTO nuevos; la columna nullable no cambia ningún DTO ni tipo TS).
- **¿Rompe fixtures/stubs?** No. Solo se agregan dos rutas stub.
- **Orden de tareas de 001:** las tareas de Google (proyecto en Google Cloud, Socialite, `GoogleController`) pasan al final; el resto (migración, sesión, perfil, layouts) se hace primero junto con el enlace mágico.

## Alternativas consideradas
- **Email + contraseña:** obliga a revertir BR-001-4 y suma verificación de email y recuperación de contraseña. Descartada por el dueño.
- **Email + contraseña sin verificación ni recuperación:** más rápida, pero permite registrar emails ajenos y quien olvida la contraseña pierde la cuenta. Descartada.
- **URL firmada de Laravel sin tabla:** más simple, pero el enlace se podría reusar mientras no expire. Se prefiere la tabla para garantizar un solo uso.

## Resolución (la llena el orquestador)
_Pendiente de aprobación del dueño del producto._
