# 003 — Tareas

> Reescritas el 2026-12-20 por CR-002: todo es por **jugador** (`players`, caché compartida sin dueño). Las antiguas tareas `⇠002` ya no se adelantan; son la base de esta feature.

## [SHARED]
- [ ] Registrar la app en el Riot Developer Portal; obtener dev key; iniciar solicitud de production key (lleva semanas). *(dueño del producto)* — riesgo R-1
- [x] Stubs `players.lookup` (`PlayerFixtures`, `?case=` / `?status=` / `gameName=notfound`) y `widgets.sync`. *(orquestador, CR-002)*

## [BE]
- [x] `config/riot.php` + `.env.example` (`RIOT_API_KEY`). — AC-003-03
- [x] Interfaz `RiotClient` + `HttpRiotClient` (account-v1, summoner-v4, league-v4, match-v5) con timeout y redacción del header. — AC-003-01/14
- [x] Excepciones de dominio + mapeo de status HTTP. — AC-003-06/07/08
- [x] `RiotRateLimiter` (app + método, Redis, `Retry-After`) + Unit tests. — AC-003-09
- [x] `FakeRiotClient` con escenarios (ok, 404, 429, 500) y bind en tests. — BR-003-4
- [x] `DataDragon` (versión cacheada + fallback, URLs). — AC-003-13
- [x] Migraciones `players`, `rank_snapshots`, `match_results` + modelos y factories. — data-model, AC-003-02
- [x] `ResolvePlayer` (Riot ID + plataforma → `Player`, caché `riot:account:*` 10 min). — AC-003-11
- [x] `StreakCalculator` + Unit tests. — AC-003-12
- [x] `StatsCache` (forma JSON, TTL lógico/físico). — AC-003-02/03
- [x] `VariablesBuilder` (labels es/en, URLs) + Unit tests. — AC-003-12, BR-003-2
- [x] `StatsReader` (ok/stale/pending/unavailable + dispatch). — AC-003-04
- [x] `SyncPlayerJob` (unique por puuid, backoff, release en 429, errores, renombre BR-003-5). — AC-003-01/02/05/06/07/08
- [x] `PlayerLookupController` (`PlayerLookupQueryData` → `PlayerLookupData`) + limiter `players-lookup`. — AC-003-11
- [ ] `WidgetSyncController` + limiter `widgets-sync`. *(→ se hace en 004: necesita el modelo `Widget` y `WidgetPolicy`)* — AC-003-10
- [x] `PruneRiotDataJob` + schedule diario (snapshots y partidas; la limpieza de `players` huérfanos va en 004, que crea `widgets`). — AC-003-15
- [x] Test de redacción de API key en logs. — AC-003-14

## [FE]
- [x] Hook `usePlayerLookup(gameName, tagLine, platform, queue, locale)` (fetch + estados, refetch 30 s mientras hay preview) para el editor de 004. — AC-003-11
- [x] Componente `SyncStatus`: `lastSyncedAt` relativo y `lastSyncError` traducido (lo usa la tarjeta del widget en 004). — AC-003-08
- [x] Botón "Actualizar" con cooldown 60 s (lo monta la tarjeta del widget en 004). — AC-003-10

> **2026-12-20 — estado:** implementado y probado con `FakeRiotClient` (BR-003-4). Pendiente:
> 1. **Key de Riot** (dueño del producto) para verificar contra la API real: routing de account-v1 para `sea`, `league-v4 entries/by-puuid` en todas las plataformas y headers reales de rate limit.
> 2. `widgets.sync` y la limpieza de `players` huérfanos → 004.
> 3. TTL "activo" (AC-003-03): `PlayerActivity::recentlyViewed()` devuelve `false` hasta que 005 registre `widgets.last_viewed_at`; mientras tanto todos los jugadores usan el TTL inactivo (10 min).
>
> Detalles de implementación: la caché es `stats:{platform}:{puuid}:{queue}` (la plataforma entra en la clave porque el rango depende de ella); el rate limiter además sincroniza sus contadores con `X-App-Rate-Limit-Count` / `X-Method-Rate-Limit-Count`, para que cuenten también las llamadas hechas antes de conocer los límites.
