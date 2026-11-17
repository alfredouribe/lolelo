# 003 — Tareas

> Las tareas marcadas `⇠002` se ejecutan al inicio de 002 porque la vinculación las necesita.

## [SHARED]
- [ ] Registrar la app en el Riot Developer Portal; obtener dev key; iniciar solicitud de production key (lleva semanas). *(orquestador)* — riesgo R-1
- [ ] Stub `riot-accounts.variables` → `VariablesFixtures::ranked()` / `unranked()` según cuenta. *(orquestador, Fase 0)*

## [BE]
- [ ] `⇠002` `config/riot.php` + `.env.example` (`RIOT_API_KEY`). — AC-003-03
- [ ] `⇠002` Interfaz `RiotClient` + `HttpRiotClient` (account-v1, summoner-v4) con timeout y redacción del header. — AC-003-14
- [ ] `⇠002` Excepciones de dominio + mapeo de status HTTP. — AC-003-06/07/08
- [ ] `⇠002` `RiotRateLimiter` (app + método, Redis, `Retry-After`) + Unit tests. — AC-003-09
- [ ] `⇠002` `FakeRiotClient` con escenarios (ok, 404, 429, 500) y bind en tests. — BR-003-4
- [ ] `HttpRiotClient`: league-v4 by-puuid, match-v5 ids y detalle. — AC-003-01
- [ ] `DataDragon` (versión cacheada + fallback, URLs). — AC-003-13
- [ ] Migraciones `rank_snapshots`, `match_results` + modelos. — AC-003-02
- [ ] `StreakCalculator` + Unit tests. — AC-003-12
- [ ] `StatsCache` (forma JSON, TTL lógico/físico). — AC-003-02/03
- [ ] `VariablesBuilder` (labels es/en, URLs) + Unit tests. — AC-003-12, BR-003-2
- [ ] `StatsReader` (ok/stale/pending/unavailable + dispatch). — AC-003-04
- [ ] `SyncRiotAccountJob` (unique, backoff, release en 429, errores). — AC-003-01/02/05/06/07/08
- [ ] `RiotAccountSyncController` + limiter `riot-sync`. — AC-003-10
- [ ] `RiotAccountVariablesController` (`VariablesPreviewQueryData` → `VariablesPreviewData`) + limiter `variables`. — AC-003-11
- [ ] `PruneRiotDataJob` + schedule diario. — AC-003-15
- [ ] Test de redacción de API key en logs. — AC-003-14

## [FE]
- [ ] Botón "Actualizar" con cooldown en `RiotAccountCard`. — AC-003-10
- [ ] Mostrar `lastSyncedAt` relativo y `lastSyncError` traducido. — AC-003-08
- [ ] Hook `useVariablesPreview(accountId, queue, locale)` (TanStack Query, refetch 30 s) para el editor de 004. — AC-003-11
