# 003 — Tareas

> Reescritas el 2026-12-20 por CR-002: todo es por **jugador** (`players`, caché compartida sin dueño). Las antiguas tareas `⇠002` ya no se adelantan; son la base de esta feature.

## [SHARED]
- [ ] Registrar la app en el Riot Developer Portal; obtener dev key; iniciar solicitud de production key (lleva semanas). *(dueño del producto)* — riesgo R-1
- [x] Stubs `players.lookup` (`PlayerFixtures`, `?case=` / `?status=` / `gameName=notfound`) y `widgets.sync`. *(orquestador, CR-002)*

## [BE]
- [ ] `config/riot.php` + `.env.example` (`RIOT_API_KEY`). — AC-003-03
- [ ] Interfaz `RiotClient` + `HttpRiotClient` (account-v1, summoner-v4, league-v4, match-v5) con timeout y redacción del header. — AC-003-01/14
- [ ] Excepciones de dominio + mapeo de status HTTP. — AC-003-06/07/08
- [ ] `RiotRateLimiter` (app + método, Redis, `Retry-After`) + Unit tests. — AC-003-09
- [ ] `FakeRiotClient` con escenarios (ok, 404, 429, 500) y bind en tests. — BR-003-4
- [ ] `DataDragon` (versión cacheada + fallback, URLs). — AC-003-13
- [ ] Migraciones `players`, `rank_snapshots`, `match_results` + modelos y factories. — data-model, AC-003-02
- [ ] `ResolvePlayer` (Riot ID + plataforma → `Player`, caché `riot:account:*` 10 min). — AC-003-11
- [ ] `StreakCalculator` + Unit tests. — AC-003-12
- [ ] `StatsCache` (forma JSON, TTL lógico/físico). — AC-003-02/03
- [ ] `VariablesBuilder` (labels es/en, URLs) + Unit tests. — AC-003-12, BR-003-2
- [ ] `StatsReader` (ok/stale/pending/unavailable + dispatch). — AC-003-04
- [ ] `SyncPlayerJob` (unique por puuid, backoff, release en 429, errores, renombre BR-003-5). — AC-003-01/02/05/06/07/08
- [ ] `PlayerLookupController` (`PlayerLookupQueryData` → `PlayerLookupData`) + limiter `players-lookup`. — AC-003-11
- [ ] `WidgetSyncController` + limiter `widgets-sync`. *(la ruta se registra cuando 004 cree `widgets`)* — AC-003-10
- [ ] `PruneRiotDataJob` + schedule diario (snapshots, partidas, players huérfanos). — AC-003-15
- [ ] Test de redacción de API key en logs. — AC-003-14

## [FE]
- [ ] Hook `usePlayerLookup(gameName, tagLine, platform, queue, locale)` (fetch + estados, refetch 30 s mientras hay preview) para el editor de 004. — AC-003-11
- [ ] Componente `SyncStatus`: `lastSyncedAt` relativo y `lastSyncError` traducido (lo usa la tarjeta del widget en 004). — AC-003-08
- [ ] Botón "Actualizar" con cooldown 60 s (lo monta la tarjeta del widget en 004). — AC-003-10
