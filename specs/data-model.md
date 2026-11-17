# Modelo de datos

> Versión 0.1.0 · Motor: MySQL 8 ([D-02](decisions.md#d-02)); tests en SQLite. Migraciones portables entre ambos.
> Convenciones: `snake_case`, timestamps `created_at/updated_at` en UTC, FKs con `cascadeOnDelete` salvo indicación.

## Diagrama

```
users 1───* riot_accounts 1───* rank_snapshots
  │              │ 1
  │              ├───* match_results
  │              │
  └──1───* widgets *───1 templates (nullable)
                 │ 1
                 └───* stream_sessions (Fase 2) ──> rank_snapshots (start_snapshot_id)
```

## users

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| id | bigint PK | | |
| name | varchar(255) | | De Google; editable. |
| email | varchar(255) | | Único. De Google. No editable en MVP. |
| avatar_url | varchar(2048) | sí | De Google. |
| google_id | varchar(64) | | **Único**. |
| locale | varchar(5) | | `es` (default) \| `en`. |
| remember_token | varchar(100) | sí | Estándar Laravel. |
| created_at / updated_at | timestamp | | |

Se elimina `password` y `email_verified_at` del esqueleto de Laravel (no hay contraseñas en MVP). Índices: `unique(email)`, `unique(google_id)`.

## riot_accounts

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| id | bigint PK | | Interno; nunca se expone en vistas públicas. |
| user_id | FK users | | cascade |
| puuid | varchar(78) | | Global en Riot. |
| game_name | varchar(32) | | Riot ID (parte nombre), tal como lo devuelve account-v1 (casing canónico). |
| tag_line | varchar(8) | | Sin `#`. |
| platform | varchar(5) | | Enum `Platform` (`LA1`, `LA2`, `NA1`, …). |
| region | varchar(10) | | Enum `RiotRegion` derivado de `platform`. Persistido por conveniencia. |
| profile_icon_id | int | sí | De summoner-v4 (*brief: `summoner_icon_id`*). |
| summoner_level | int | sí | De summoner-v4. |
| verification_icon_id | int | sí | Ícono que pedimos poner; null si no hay verificación en curso. |
| verification_requested_at | timestamp | sí | **Nuevo**. Para expirar la verificación (30 min). |
| verified_at | timestamp | sí | |
| last_synced_at | timestamp | sí | Último sync exitoso. |
| last_sync_error | varchar(32) | sí | Código `ErrorCode` del último sync fallido (p. ej. `RIOT_ACCOUNT_NOT_FOUND`). |
| created_at / updated_at | timestamp | | |

Índices:
- `unique(user_id, puuid)` — un usuario no vincula dos veces la misma cuenta (**cambio vs brief**, ver [D-07](decisions.md#d-07)).
- `index(puuid)` — para compartir caché y para la unicidad de verificación.
- `unique(verified_puuid)` — a lo sumo **una** fila verificada por `puuid`. `verified_puuid` es una columna generada stored: `CASE WHEN verified_at IS NULL THEN NULL ELSE puuid END` ([D-02](decisions.md#d-02)).

## rank_snapshots

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| id | bigint PK | | |
| riot_account_id | FK riot_accounts | | cascade |
| queue | varchar(20) | | Enum `Queue`: `RANKED_SOLO_5x5`, `RANKED_FLEX_SR`. |
| tier | varchar(12) | sí | null = sin clasificar en esa cola. |
| division | varchar(3) | sí | `I`–`IV`; null en Master+ o sin clasificar. |
| lp | smallint | | 0 si sin clasificar. |
| wins | int | | |
| losses | int | | |
| captured_at | timestamp | | |

Índice: `index(riot_account_id, queue, captured_at)`.
Regla: solo se inserta un snapshot si `(tier, division, lp, wins, losses)` difiere del último de esa cuenta+cola (evita filas basura con polling cada 60 s). Retención: 90 días (job de limpieza programado), conservando siempre el último por cuenta+cola.

## match_results (**nueva**, ver [D-06](decisions.md#d-06))

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| id | bigint PK | | |
| riot_account_id | FK riot_accounts | | cascade |
| match_id | varchar(32) | | p. ej. `LA1_1234567890`. |
| queue | varchar(20) | | Enum `Queue` (mapeado desde `queueId` 420/440). |
| win | boolean | | |
| remake | boolean | | true si `gameEndedInEarlySurrender`; se excluye de rachas. |
| champion_id | int | sí | Para widgets futuros (Fase 3). |
| played_at | timestamp | | `gameEndTimestamp`. |
| created_at | timestamp | | |

Índices: `unique(riot_account_id, match_id)`, `index(riot_account_id, queue, played_at)`.
Retención: últimas 100 por cuenta+cola.

## templates

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| id | bigint PK | | |
| slug | varchar(64) | | **Único**. Enum `TemplateSlug` para los de sistema. |
| name | varchar(100) | | Clave i18n o texto. |
| description | varchar(255) | sí | **Nuevo**. Para la galería de selección. |
| is_system | boolean | | true en Fase 1. |
| html | text | sí | Null para templates de sistema en Fase 1 ([D-04](decisions.md#d-04)). |
| css | text | sí | Ídem. |
| default_config | json | | Debe validar contra `WidgetConfigData`. |
| version | int | | Se incrementa si cambia el diseño; el render lo recibe para cache-busting. |
| created_at / updated_at | timestamp | | |

Seed: `compact-line`, `card`, `badge-only`, `vertical`.

## widgets

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| id | uuid PK | | Se expone al dueño (dashboard), nunca en render. |
| user_id | FK users | | cascade |
| riot_account_id | FK riot_accounts | | cascade ([D-08](decisions.md#d-08)) |
| template_id | FK templates | sí | null si es custom (Fase 2). `restrictOnDelete`. |
| name | varchar(60) | | |
| public_token | char(32) | | **Único**. base62 aleatorio. |
| queue | varchar(20) | | Enum `Queue`. |
| config | json | | `WidgetConfigData` serializado. |
| custom_html | text | sí | Fase 2. |
| custom_css | text | sí | Fase 2. |
| compiled_html | text | sí | Fase 2, ya sanitizado. |
| is_active | boolean | | default true. Inactivo → render responde estado `disabled`. |
| last_viewed_at | timestamp | sí | **Nuevo**. Actualizado (con throttling de 60 s) por el endpoint de datos; define si la cuenta está "activa" para el TTL de caché. |
| created_at / updated_at | timestamp | | |

Índices: `unique(public_token)`, `index(user_id)`, `index(riot_account_id)`.

## stream_sessions (Fase 2 — solo esquema tentativo)

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| id | bigint PK | | |
| widget_id | FK widgets (uuid) | | cascade |
| started_at | timestamp | | |
| ended_at | timestamp | sí | null = en curso. |
| start_snapshot_id | FK rank_snapshots | sí | `nullOnDelete`. |
| last_match_id_processed | varchar(32) | sí | |
| created_at / updated_at | timestamp | | |

Índice: `index(widget_id, ended_at)`. Se crea la migración en la feature 010, no en Fase 1.

## Tablas de infraestructura

`sessions`, `cache`, `jobs`, `failed_jobs`, `job_batches` del esqueleto Laravel. En producción caché/colas/rate-limit en Redis; las tablas `cache`/`jobs` quedan como fallback de desarrollo.

## Claves Redis

| Clave | Contenido | TTL físico |
|---|---|---|
| `stats:{puuid}:{queue}` | `WidgetVariablesData` base (sin sesión) + `fresh_until` | 24 h (se sirve stale) |
| `riot:account:{platform}:{gameName}#{tagLine}` (normalizado a minúsculas) | resolución Riot ID → puuid (landing preview) | 10 min |
| `ddragon:version` | versión actual de Data Dragon | 6 h |
| `riot:ratelimit:*` | ventanas del rate limiter | según ventana |
| `sync:lock:{puuid}` | lock de `ShouldBeUnique` | 120 s |
