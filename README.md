# lolelo

Widgets de estadísticas de League of Legends para streams (Browser Source de OBS/Streamlabs). Laravel 12 + PHP 8.3 + Inertia 2 + React 19, desarrollado con **Spec-Driven Development**: nada se implementa sin una spec aprobada en [`specs/`](specs/).

> **Estado del proyecto:** ver el [tablero de estado](specs/README.md#tablero-de-estado).
> Fase 0 terminada: contrato v0.1.0 aprobado, herramientas listas y **modo stub** con todas las rutas del contrato. Las features (001–006) aún no están implementadas: lo que ves en el navegador son datos de ejemplo.

---

## Requisitos

| Herramienta | Versión | En Laragon |
|---|---|---|
| PHP | 8.3 (`pdo_mysql`, `pdo_sqlite`, `mbstring`, `intl`) | `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64` |
| Composer | 2.x | `C:\laragon\bin\composer` |
| Node.js | 20.19+ o 22.12+ (lo pide Vite 7) | `C:\laragon\bin\nodejs` |
| MySQL | 8.x | Laragon trae 8.4 (usuario `root`, sin contraseña) |
| Redis | opcional en local | Laragon: Menú → Redis → Start |

Abre la **terminal de Laragon** (botón *Terminal*): ya trae `php`, `composer` y `node` en el PATH. En otra terminal agrégalos antes:

```powershell
# PowerShell
$env:PATH = "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64;C:\laragon\bin\composer;$env:PATH"
```

```bash
# Git Bash
export PATH="/c/laragon/bin/php/php-8.3.30-Win32-vs16-x64:/c/laragon/bin/composer:$PATH"
```

---

## Instalación (primera vez)

1. En Laragon: **Start All** (arranca MySQL).
2. Crea la base de datos `lolelo` (HeidiSQL desde Laragon, o):
   ```bash
   php -r "(new PDO('mysql:host=127.0.0.1','root',''))->exec('CREATE DATABASE IF NOT EXISTS lolelo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');"
   ```
3. Instala todo:
   ```bash
   composer setup
   ```
   Hace: `composer install` → copia `.env.example` a `.env` → `key:generate` → `migrate` → `npm install` → `npm run build`.
4. **Sin Redis corriendo**, edita `.env`: `CACHE_STORE=database` y `QUEUE_CONNECTION=database`.
5. Para el dominio de widgets, agrega al archivo `C:\Windows\System32\drivers\etc\hosts` (como administrador):
   ```
   127.0.0.1 render.lolelo.test
   ```
   (Laragon ya crea `lolelo.test` automáticamente.)

---

## Correr en local

### Opción A — Virtual host de Laragon (recomendada)

Con Laragon iniciado, la app vive en **<http://lolelo.test>** (`APP_URL=http://lolelo.test` en `.env`). Para hot reload de JS/CSS:

```bash
npm run dev   # levanta los dos servidores de Vite: app (5173) y render (5174)
```

Sin `npm run dev` se usan los assets compilados de `npm run build`.

### Opción B — `composer dev`

```bash
composer dev
```

Levanta en una sola terminal: `php artisan serve` (<http://localhost:8000>), `queue:listen`, `pail` (logs en vivo) y los dos Vite. `Ctrl+C` detiene todo. Con esta opción usa `APP_URL=http://localhost:8000`.

### Modo stub (`APP_STUBS=true`, viene así en `.env.example`)

Todas las rutas del [contrato](specs/contract.md) responden con datos de ejemplo de `app/Data/Fixtures/`, sin Google ni Riot:

| URL | Qué ves |
|---|---|
| `/` | Landing |
| `/auth/google/redirect` | "Login" directo con el usuario de ejemplo → dashboard |
| `/dashboard` · `/dashboard?empty=1` | Dashboard con widgets / vacío |
| `/riot-accounts` · `/profile` · `/widgets/create` | Resto de páginas |
| `http://render.lolelo.test/w/Xk3pQ9vLm2Rt7Yw8Za1Bc4De5Fg6Hj0N` | Widget público (`?status=stale\|pending\|unavailable\|disabled`) |

Las páginas que aún no existen en `resources/js/Pages/` muestran un marcador con el nombre de la página y sus props. Todos los interruptores están en la cabecera de [routes/stubs.php](routes/stubs.php). El modo stub nunca se activa con `APP_ENV=production`.

Comprobación rápida: `GET /up` responde `200` si la app está viva.

---

## Tests y calidad

| Comando | Qué hace |
|---|---|
| `vendor/bin/pest` | Tests backend (Unit, Feature, Contract) — SQLite en memoria |
| `vendor/bin/phpstan analyse` | Larastan nivel 6 |
| `vendor/bin/pint` | Formatea PHP (`--test` solo verifica) |
| `npm test` | Vitest |
| `npm run typecheck` | `tsc` del entry app (React) y del entry render (Preact) |
| `npm run lint` · `npm run format` | ESLint · Prettier |
| `npm run test:e2e` | Playwright en modo stub (primera vez: `npx playwright install chromium`) |
| `npm run build && npm run size` | Compila y verifica que el widget pese < 60 KB gz |

CI (`.github/workflows/ci.yml`) corre todo lo anterior, Pest también contra MySQL 8, y falla si los tipos TS generados no están al día.

---

## Contrato y tipos TypeScript

Los DTOs de `app/Data/` son el contrato entre backend y frontend. Los tipos TS **se generan**, nunca se escriben a mano:

```bash
php artisan typescript:transform   # → resources/js/types/generated.ts
```

Córrelo cada vez que cambie algo en `app/Data/` y commitea el resultado. En tests, `assertInertiaPropsMatch(DTO::class)` y `assertJsonMatchesDto(DTO::class)` verifican que una respuesta cumple su DTO.

---

## Estructura

```
app/Data/                DTOs del contrato, Enums/ y Fixtures/ (solo los edita el orquestador)
routes/stubs.php         Rutas del contrato con fixtures (APP_STUBS=true)
resources/js/app.tsx     Entry `app`: Inertia + React (dashboard, editor, landing)
resources/js/Pages/      Páginas Inertia (las que faltan → _Placeholder.tsx)
resources/js/render/     Entry `render`: widget público para OBS, build aparte con Preact
resources/js/types/      Tipos TS generados (no editar a mano)
tests/Contract/          Tests de contrato (rutas ↔ DTOs)
tests/Support/           Aserciones de contrato
deploy/                  deploy.sh + plantillas Nginx / Supervisor / cron
specs/                   Fuente de verdad: constitución, contrato, modelo de datos, features
```

Builds: `vite.config.ts` (app) y `vite.render.config.ts` (render → `public/build-render`). **No** agregues un `tsconfig.json` dentro de `resources/js/render/` (ver [000-foundations](specs/features/000-foundations/tasks.md)).

## Cómo se trabaja (SDD)

1. Lee la [constitución](specs/constitution.md) y la spec de la feature antes de tocar código.
2. Solo se implementan specs en estado **✅ Aprobada** del [tablero](specs/README.md#tablero-de-estado).
3. Cambios al contrato → Change Request en [`specs/change-requests/`](specs/change-requests/).
4. Código, commits y ramas en inglés (`feat/NNN-nombre`, Conventional Commits). Specs y UI en español.

## Deploy

Un VPS (Nginx + PHP-FPM + MySQL 8 + Redis, C-OPS-1). Plantillas en [`deploy/`](deploy/); en el servidor: `./deploy/deploy.sh main`.
