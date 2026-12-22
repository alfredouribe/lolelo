# Decisiones de arquitectura (orquestador)

> Cada decisión puede revisarse vía Change Request. Las marcadas (✅ aprobada 2026-11-16) son desviaciones o elecciones que el brief no cerraba.

## D-01 — Laravel 12 + PHP 8.3 (alineado con Prixma)
Versiones alineadas con el proyecto Prixma (2026-11-16): `laravel/framework ^12.0`, `php ^8.2` en composer (runtime 8.3, el de Laragon), PHPUnit 11, Vite 7 + `laravel-vite-plugin` 2. Producción: PHP 8.3.

## D-02 — MySQL 8 como base de datos (✅ aprobada 2026-11-16)
Alineado con Prixma y con el entorno local (Laragon trae MySQL 8; no requiere `pdo_pgsql` ni Docker para desarrollar). Columnas JSON con el tipo `json` nativo. *(La columna generada `verified_puuid` para "un solo verificado por puuid" se retiró con CR-002; si la verificación vuelve en Fase 3, se reusa la misma técnica.)* Tests: SQLite en memoria (`phpunit.xml`); CI corre además la suite contra MySQL 8.

## D-03 — Tipos TS en un módulo plano
`spatie/laravel-typescript-transformer` v3 con `FlatModuleWriter` → `resources/js/types/generated.ts`. Se importa explícitamente: `import type { WidgetConfigData } from '@/types/generated'`. Enums PHP → uniones de string literales TS. Arrays tipados con docblock `/** @var list<X> */`. **Ojo:** enums cuyo nombre corto coincide con una clase global (`Locale` de intl, alias de facade `Queue`) deben importarse con alias (`use App\Data\Enums\Locale as LocaleEnum;`) en los docblocks, o el transformer genera `undefined[]`. CI ejecuta `php artisan typescript:transform` y falla si hay diff (`git diff --exit-code resources/js/types`).

## D-04 — Templates de sistema como componentes en Fase 1 (✅ aprobada 2026-11-16)
El motor de variables con HTML/CSS (008) es Fase 2. Para no adelantarlo, en Fase 1 los 4 templates de sistema son componentes React/Preact en `resources/js/render/templates/{slug}.tsx`, parametrizados por `WidgetConfigData` + `WidgetVariablesData`. El editor del dashboard importa los mismos componentes para la preview (una sola implementación). La fila en `templates` guarda slug, nombre, `default_config` y `version`; `html/css` quedan null. En Fase 2 se puede decidir migrar los de sistema a HTML+CSS del motor (dogfooding) o mantenerlos.

## D-05 — Preact en el entry `render`
Para cumplir < 60 KB gz con holgura, el entry `render` usa **Preact** (≈ 4 KB) con `preact/compat` como alias de `react` solo en ese entry. Los templates se escriben con API compatible React (sin hooks exóticos) para que el dashboard (React 19) los importe tal cual. Presupuesto objetivo: ≤ 20 KB gz.

## D-06 — Tabla `match_results` y rachas vía match-v5 (✅ aprobada 2026-11-16)
La Riot API no da rachas (league-v4 solo da `hotStreak: bool`). Para cumplir la variable `streak` en Fase 1, el sync consulta `match-v5 /by-puuid/{puuid}/ids?queue={420|440}&count=20&type=ranked` y descarga **solo** los matches nuevos (inmutables), guardando el resultado mínimo en `match_results`. Coste: 1 llamada por sync + 1 por partida nueva. La misma tabla habilita la feature 010 (sesiones). LP por partida no existe en la API: el LP de sesión se calcula por diferencia entre snapshots (con conversión tier/división → LP absoluto).

## D-07 — Unicidad `(user_id, puuid)` en vez de puuid único (✅ aprobada 2026-11-16 · ⛔ reemplazada por CR-002, 2026-12-20)
> **Reemplazada:** ya no hay vínculo usuario–cuenta. `players` es una caché compartida con `unique(puuid, platform)`; la verificación pasa a Fase 3.

Si el puuid fuera único global, cualquiera podría "secuestrar" la cuenta de un streamer vinculándola primero (sin verificar). Permitimos que varios usuarios vinculen la misma cuenta Riot sin verificar; **solo uno puede tenerla verificada**. Al verificarse un usuario, las vinculaciones de otros usuarios con el mismo puuid se mantienen pero no pueden verificarse. La caché de stats se indexa por puuid, así que vincular la misma cuenta N veces no multiplica las llamadas a Riot.

## D-08 — Borrar cuenta Riot borra sus widgets (✅ aprobada 2026-11-16 · ⛔ reemplazada por CR-002, 2026-12-20)
> **Reemplazada:** el usuario no borra jugadores. `widgets.player_id` es `restrictOnDelete`; los `players` sin widgets se limpian con un job diario.

`widgets.riot_account_id` con cascade. La UI muestra "Se eliminarán N widgets" y pide confirmación. Alternativa: bloquear el borrado si hay widgets.

## D-09 — Errores de acciones Inertia como errores de validación
Las acciones Inertia (POST/PUT/DELETE) que fallan por reglas de negocio o por Riot devuelven errores de validación de Laravel (redirect back + bag de errores) con mensajes traducidos, p. ej. `errors.gameName = "No encontramos esa cuenta en LA1"`. Los endpoints JSON devuelven `ErrorData` (`{ code, message, retryAfter }`). Validación en JSON: 422 estándar de Laravel `{ message, errors }`.

## D-10 — Subdominio de render vía `Route::domain()`
Config `app.render_domain` (`RENDER_DOMAIN`, p. ej. `render.lolelo.test` en local). Rutas de render en `routes/render.php` registradas con `Route::domain(config('app.render_domain'))` y middleware mínimo (sin sesión, sin CSRF, sin Inertia). La sesión del dominio principal usa `SESSION_DOMAIN=null` (cookie host-only) para no filtrarse al subdominio.

## D-11 — Caché stale-while-revalidate, sin bloqueo
El endpoint del widget lee `stats:{puuid}:{queue}`. Si `now > fresh_until` despacha `SyncPlayerJob` (`ShouldBeUnique` por puuid) y responde el valor viejo con `status: "stale"`. Si no existe ninguna entrada (primera vez), responde `status: "pending"`, `variables: null` y `pollIntervalSeconds: 5` para que el primer pintado llegue rápido. TTL lógico: 60 s si algún widget de esa cuenta tuvo una vista en los últimos 5 min (`last_viewed_at`), 10 min si no. Configurable en `config/riot.php`.

## D-12 — Fuentes auto-hospedadas
Las fuentes de los widgets (`FontFamily`) se sirven como woff2 (subset latin) desde el propio dominio de render. Evita depender de Google Fonts en la CSP y en OBS.

## D-13 — i18n en frontend
Textos de UI en `resources/js/i18n/{es,en}.ts` (clave → string) con un helper `t()` mínimo. Mensajes generados en backend (validación, flash) en `lang/{es,en}/*.php`. El locale activo viaja en las shared props de Inertia. El entry `render` incluye solo el diccionario de etiquetas de rango/cola (pequeño).

## D-14 — Fixtures como factories estáticos de DTO
`app/Data/Fixtures/*Fixtures.php` con métodos estáticos que devuelven DTOs válidos. Las rutas stub (`routes/stubs.php`, cargadas solo si `APP_STUBS=true`) los devuelven con las mismas URIs y nombres de ruta que las reales. Los tests de contrato del backend también los usan como "ejemplo de forma".

## D-15 — Ziggy para rutas en el frontend
`tightenco/ziggy` expone las rutas nombradas al frontend (`route('widgets.edit', id)`), evitando URLs hardcodeadas. Es la convención de los starter kits de Laravel + Inertia.

## D-16 — Redis vía `predis` (✅ 2026-11-16, Fase 0)
El PHP de Laragon no trae la extensión `phpredis`; usamos `predis/predis ^3.5` (misma versión que Prixma) con `REDIS_CLIENT=predis`. Producción puede cambiar a `phpredis` solo con la variable de entorno. Redis es caché + colas + locks (`ShouldBeUnique`) según C-PERF-3; en local hay que arrancarlo desde Laragon (Menú → Redis).

## D-17 — Paleta ShowmElo como tokens propios (✅ 2026-12-21, CR-010)
Paleta oficial: Obsidian `#0D0D14`, Graphite `#17171F`, Violet `#9B5DFF`, Lavender `#C9B5FF`, White. En
`resources/css/app.css` (`@theme`) viven como escalas `ink-*` (neutros con tinte, 950 = Obsidian, 900 =
Graphite) y `brand-*` (500 = Violet, 300 = Lavender); los demás tonos son derivados. La interfaz no usa
`amber-*` ni `neutral-*`. Botones: `bg-brand-500` + `text-ink-950` (4.98:1); el blanco sobre Violet no pasa AA.
Las plantillas de widget conservan sus propios colores: son del producto, no de la marca.

## D-18 — Inertia SSR solo en páginas públicas (✅ 2026-12-21, CR-011)
`home`, `legal.terms` y `legal.privacy` se renderizan en el servidor (Node, `php artisan inertia:start-ssr`,
puerto local 13714, bajo Supervisor) para que el título del hero pinte sin esperar al JS y los buscadores
reciban HTML. `App\Inertia\PublicPagesSsrGateway` decide por nombre de ruta y corta en 0,5 s de conexión /
2 s en total: si el proceso no está, la página se pinta en el cliente como antes. El panel y el editor no usan
SSR (dependen de `window`, no los indexa nadie). Alternativas descartadas: HTML del hero duplicado en Blade
(se desincroniza) y SSR en todo el sitio (más superficie y riesgo sin beneficio).
