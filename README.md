# lolelo

Widgets de estadísticas de League of Legends para streams (Browser Source de OBS/Streamlabs). Laravel 12 + PHP 8.3, desarrollado con **Spec-Driven Development**: nada se implementa sin una spec aprobada en [`specs/`](specs/).

> **Estado del proyecto:** ver el [tablero de estado](specs/README.md#tablero-de-estado).
> Hoy el repo es el **esqueleto de Fase 0**: Laravel + DTOs del contrato (`app/Data/`) + tipos TS generados. Todavía no hay Inertia/React, PostgreSQL, Redis ni Docker (están en [000-foundations](specs/features/000-foundations/tasks.md)).

---

## Requisitos

| Herramienta | Versión | En Laragon |
|---|---|---|
| PHP | 8.3 (extensiones: `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`) | `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64` |
| Composer | 2.x | `C:\laragon\bin\composer` |
| Node.js | 20.19+ o 22.12+ (lo pide Vite 7) | `C:\laragon\bin\nodejs` |

Abre la **terminal de Laragon** (botón *Terminal*): ya trae `php`, `composer` y `node` en el PATH. En otra terminal (PowerShell, Git Bash, VS Code) agrégalos antes:

```powershell
# PowerShell
$env:PATH = "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64;C:\laragon\bin\composer;$env:PATH"
```

```bash
# Git Bash
export PATH="/c/laragon/bin/php/php-8.3.30-Win32-vs16-x64:/c/laragon/bin/composer:$PATH"
```

Comprueba con `php -v` (debe decir 8.3.x) y `composer -V`.

---

## Instalación (primera vez)

```bash
composer setup
```

Ese script hace todo:

1. `composer install`
2. Copia `.env.example` → `.env` (si no existe)
3. `php artisan key:generate`
4. `php artisan migrate --force` (SQLite en `database/database.sqlite`)
5. `npm install` + `npm run build`

<details>
<summary>Paso a paso manual (si algo falla)</summary>

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

Si `migrate` se queja de que no existe la base de datos, crea el archivo vacío `database/database.sqlite` y vuelve a correrlo.
</details>

---

## Correr en local

### Opción A — `composer dev` (recomendada)

```bash
composer dev
```

Levanta en paralelo, con logs de colores en una sola terminal:

| Proceso | Qué hace |
|---|---|
| `server` | `php artisan serve` → <http://localhost:8000> |
| `queue` | `php artisan queue:listen` (jobs en la tabla `jobs`) |
| `logs` | `php artisan pail` (logs en vivo) |
| `vite` | `npm run dev` (hot reload de CSS/JS) |

`Ctrl+C` detiene todo.

### Opción B — Virtual host de Laragon

1. En Laragon: *Start All* (Laragon crea `http://lolelo.test` apuntando a `public/`).
2. En `.env`: `APP_URL=http://lolelo.test`.
3. Para hot reload de assets: `npm run dev` en otra terminal. Sin eso, usa los assets compilados de `npm run build`.

Comprobación rápida: `GET /up` responde `200` si la app está viva.

---

## Tests y calidad

```bash
composer test          # = php artisan config:clear + php artisan test (PHPUnit 11)
vendor/bin/pint        # formatea PHP (preset laravel)
vendor/bin/pint --test # solo verifica, sin modificar
```

> La constitución exige Pest + Larastan; se instalan en Fase 0 (aún pendiente).

---

## Contrato y tipos TypeScript

Los DTOs de `app/Data/` son el contrato entre backend y frontend. Los tipos TS **se generan**, nunca se escriben a mano:

```bash
php artisan typescript:transform   # → resources/js/types/generated.ts
```

Córrelo siempre que cambie algo en `app/Data/` y commitea el resultado (CI fallará si `resources/js/types` no está al día).

---

## Comandos útiles

| Comando | Para qué |
|---|---|
| `php artisan migrate:fresh` | Borra y recrea la BD local |
| `php artisan optimize:clear` | Limpia cachés de config, rutas y vistas |
| `php artisan about` | Versiones y configuración actual |
| `npm run build` | Compila assets para producción en `public/build/` |

---

## Estructura

```
app/Data/             DTOs del contrato, Enums/ y Fixtures/ (solo los edita el orquestador)
resources/js/types/   Tipos TS generados (no editar a mano)
specs/                Fuente de verdad: constitución, contrato, modelo de datos, features
  README.md           Índice + tablero de estado + proceso SDD
  features/NNN-*/     spec.md · plan.md · tasks.md por feature
```

## Cómo se trabaja (SDD)

1. Lee la [constitución](specs/constitution.md) y la spec de la feature antes de tocar código.
2. Solo se implementan specs en estado **✅ Aprobada** del [tablero](specs/README.md#tablero-de-estado).
3. Cambios al contrato → Change Request en [`specs/change-requests/`](specs/change-requests/).
4. Código, commits y ramas en inglés (`feat/NNN-nombre`, Conventional Commits). Specs y UI en español.
