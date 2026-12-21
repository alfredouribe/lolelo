# Constitución — [NOMBRE_PRODUCTO]

> Principios no negociables. Cualquier excepción requiere un Change Request aprobado que modifique este documento.
> Versión: 0.1.0

## 1. Seguridad

- **C-SEC-1** La Riot API key vive solo en `.env` del backend (`RIOT_API_KEY`). Nunca se envía al cliente, nunca aparece en logs, excepciones, Telescope, Sentry ni respuestas de error. El cliente HTTP de Riot redacta el header `X-Riot-Token` en cualquier log.
- **C-SEC-2** El navegador nunca llama a la Riot API. Todo dato de Riot pasa por el backend.
- **C-SEC-3** Las respuestas públicas (dominio `render`, landing preview) **no exponen** `user_id`, `puuid`, `email`, ids internos de `players` ni ids autoincrementales. El widget se identifica solo por `public_token`.
- **C-SEC-4** `public_token`: aleatorio criptográficamente seguro, ≥ 22 caracteres (usamos 32, base62), único, regenerable. Regenerarlo invalida el anterior de inmediato (incluida la caché).
- **C-SEC-5** HTML/CSS de usuario (Fase 2) se sanitiza en backend con lista blanca; el render solo usa `compiled_html` sanitizado, dentro de `<iframe sandbox>` sin `allow-scripts`, con CSP estricta. Nunca se ejecuta JS de usuario.
- **C-SEC-6** Rate limiting obligatorio: por IP en endpoints públicos y preview; por usuario en endpoints autenticados. Límites definidos en [contract.md](contract.md#rate-limits).
- **C-SEC-7** El dominio `render.[dominio]` no comparte cookies de sesión con el dominio principal (`SESSION_DOMAIN` sin punto inicial) y no tiene rutas autenticadas.
- **C-SEC-8** Autorización explícita con Policies para todo recurso de usuario (`Widget`; desde CR-002 los jugadores no tienen dueño). Un usuario nunca puede leer ni modificar recursos de otro (respuesta 404, no 403, para no confirmar existencia).
- **C-SEC-9** Cumplimiento de las políticas de desarrollador de Riot: producto registrado, production key antes del lanzamiento público y aviso legal de no afiliación visible en todas las páginas del dominio principal (footer).

## 2. Rendimiento del widget

- **C-PERF-1** El bundle JS del entry `render` pesa **< 60 KB gzip** (se verifica en CI con un size-limit). Sin Inertia, sin librerías de UI, sin TanStack Query.
- **C-PERF-2** La vista pública incluye los datos iniciales embebidos en el HTML (`<script type="application/json">`) para pintar sin esperar el primer fetch.
- **C-PERF-3** El endpoint de datos del widget responde desde caché (Redis) en p95 < 50 ms; **nunca** bloquea esperando a la Riot API: si la caché expiró, devuelve el último valor conocido marcado como `stale` y encola la sincronización.
- **C-PERF-4** Polling entre 30 y 60 s (valor dictado por el servidor en `pollIntervalSeconds`). Con backoff si hay errores.
- **C-PERF-5** Fondo transparente real (sin `background` en `html/body`) cuando la config lo pide, apto para Browser Source de OBS/Streamlabs.

## 3. Accesibilidad y UX

- **C-A11Y-1** Dashboard, editor y landing cumplen WCAG 2.1 AA: navegación por teclado, foco visible, labels en todos los inputs, contraste ≥ 4.5:1 en la UI propia.
- **C-A11Y-2** Toda vista con datos define estados de **carga**, **vacío** y **error** (descritos en cada spec).
- **C-A11Y-3** Responsive desde 360 px de ancho para dashboard/landing. El editor puede degradar a vista apilada en móvil.
- **C-A11Y-4** Los widgets respetan los colores elegidos por el usuario; la plataforma advierte (no bloquea) cuando el contraste texto/fondo es < 3:1.

## 4. Contrato y tipos

- **C-CON-1** Props de páginas Inertia y respuestas JSON son **DTOs de `spatie/laravel-data`** en `app/Data/`. Los controllers nunca devuelven modelos Eloquent crudos.
- **C-CON-2** Los tipos TS se **generan** (`php artisan typescript:transform`) en `resources/js/types/generated.ts`. Prohibido escribir a mano un tipo que exista como DTO. CI falla si los tipos generados no están al día.
- **C-CON-3** Convención de nombres en JSON/props: `camelCase`. **Única excepción**: `WidgetVariablesData`, cuyas claves son `snake_case` porque son la API pública del motor de templates (`{{session_wins}}`).
- **C-CON-4** Fechas en JSON: ISO 8601 en UTC (`2026-11-15T18:30:00Z`).
- **C-CON-5** El contrato se versiona con SemVer (`specs/CHANGELOG.md`). Campo nuevo opcional = minor; quitar/renombrar/cambiar tipo = major (requiere CR).

## 5. Convenciones de código

- **C-CODE-1** Idioma: código, identificadores, commits, nombres de ramas → inglés. Specs, UI y textos de producto → español con claves i18n (`es` por defecto, `en` preparado).
- **C-CODE-2** PHP: Laravel Pint (preset `laravel`), `declare(strict_types=1)` en clases nuevas, PHPStan/Larastan nivel 6 como objetivo.
- **C-CODE-3** TS: `strict: true`, ESLint + Prettier, sin `any` explícito salvo justificado con comentario.
- **C-CODE-4** Tests: Pest para backend (Feature por ruta + Unit para dominio), Vitest para lógica/componentes FE, Playwright para flujos críticos. **CI nunca llama a la Riot API real**: se usa `Http::fake()` / `FakeRiotClient`.
- **C-CODE-5** Commits: Conventional Commits (`feat(widgets): ...`). Una feature = una rama `feat/NNN-nombre`.
- **C-CODE-6** Responsabilidad de carpetas (ver §8 del brief):
  - Backend: `app/` (excepto `app/Data/`), `database/`, `routes/`, `config/`, `tests/Feature`, `tests/Unit`.
  - Frontend: `resources/js/` (excepto `resources/js/types/`), `resources/css/`, `tests/e2e/`.
  - Orquestador: `specs/`, `app/Data/` (incluye `Enums/` y `Fixtures/`).

## 6. Operación

- **C-OPS-1** Un solo VPS (Nginx + PHP-FPM + MySQL 8 + Redis), queue worker con Supervisor, cron para `schedule:run`. Desarrollo local con Laragon (Docker Compose opcional).
- **C-OPS-2** Toda llamada a Riot pasa por un rate limiter central que respeta los límites por app y por método (leyendo `X-App-Rate-Limit`, `X-Method-Rate-Limit` y `Retry-After`).
- **C-OPS-3** Logs estructurados; ningún dato personal (email) en logs de nivel info.

## 7. Privacidad

- **C-PRIV-1** Solo se guardan de Google: `name`, `email`, `avatar_url`, `google_id`.
- **C-PRIV-2** El usuario puede eliminar su cuenta; se borran en cascada sus widgets y sesiones. Los `players` (caché compartida sin dueño, CR-002) no se borran con el usuario; los limpia un job diario.
