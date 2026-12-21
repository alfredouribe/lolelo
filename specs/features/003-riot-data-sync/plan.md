# 003 — Plan técnico

## Configuración — `config/riot.php`
```php
return [
    'api_key' => env('RIOT_API_KEY'),
    'timeout' => 5,
    'ttl' => ['active' => 60, 'idle' => 600],      // segundos (AC-003-03)
    'active_window' => 300,                         // last_viewed_at reciente
    'stale_physical_ttl' => 86400,
    'verification_icons' => range(0, 28),
    'verification_expires_minutes' => 30,
    'ddragon_fallback_version' => '16.22.1',
    'match_ids_count' => 20,
    'default_app_limits' => '20:1,100:120',         // hasta leer headers reales
];
```

## Migraciones
- `create_rank_snapshots_table`, `create_match_results_table` según data-model.

## Componentes backend
```
app/Riot/
  Contracts/RiotClient.php          # interfaz
  HttpRiotClient.php                # Http::withHeaders(['X-Riot-Token'=>...])->timeout()
  FakeRiotClient.php                # en tests (bind en TestCase)
  RateLimiter/RiotRateLimiter.php   # ventanas Redis por app/método, parse de headers
  Dto/ (internos, NO contrato)      # AccountDto, SummonerDto, LeagueEntryDto, MatchDto
  Exceptions/ RiotNotFound, RiotRateLimited(retryAfter), RiotUnavailable
app/Support/Riot/DataDragon.php     # versión cacheada, URLs de ícono/emblema
app/Stats/
  StatsCache.php                    # get(puuid, queue): CachedStats|null ; put(...)
  StatsReader.php                   # read(Player, Queue, Locale): [WidgetStatus, ?WidgetVariablesData]; despacha sync
  VariablesBuilder.php              # CachedStats + Locale → WidgetVariablesData (labels, urls)
  StreakCalculator.php
app/Jobs/SyncPlayerJob.php          # ShouldBeUnique(uniqueId = puuid), tries 4, backoff [10,30,60]
app/Jobs/PruneRiotDataJob.php
app/Models/Player.php               # + factory; tabla players (CR-002)
app/Actions/Players/ResolvePlayer.php   # Riot ID + platform → Player (account-v1 + summoner-v4, caché riot:account:*); lo usan players.lookup y WidgetUpsert (004)
app/Http/Controllers/PlayerLookupController.php   # players.lookup
app/Http/Controllers/WidgetSyncController.php     # widgets.sync (WidgetPolicy)
```

### Métodos del cliente
| Método | Endpoint | Routing |
|---|---|---|
| `accountByRiotId(region, gameName, tagLine)` | `/riot/account/v1/accounts/by-riot-id/{gameName}/{tagLine}` | región (americas/europe/asia; `sea` usa `asia` para account-v1) |
| `accountByPuuid(region, puuid)` | `/riot/account/v1/accounts/by-puuid/{puuid}` | región |
| `summonerByPuuid(platform, puuid)` | `/lol/summoner/v4/summoners/by-puuid/{puuid}` | plataforma |
| `leagueEntriesByPuuid(platform, puuid)` | `/lol/league/v4/entries/by-puuid/{puuid}` | plataforma |
| `matchIdsByPuuid(region, puuid, queueId, count, startTime?)` | `/lol/match/v5/matches/by-puuid/{puuid}/ids` | región |
| `match(region, matchId)` | `/lol/match/v5/matches/{matchId}` | región |

> ✅ Verificado 2026-12-20 con la dev key: `league-v4 entries/by-puuid` responde en KR, LA1 y SG2; account-v1 para jugadores de `sea` se consulta en `asia` y match-v5 en `sea`.

### Forma de la caché (`stats:{puuid}:{queue}`, JSON)
```json
{ "fresh_until": 1763231460, "synced_at": "2026-11-15T18:30:00Z",
  "game_name": "Kaiser", "tag_line": "LAN", "level": 342, "icon_id": 4568,
  "tier": "PLATINUM", "division": "II", "lp": 57, "wins": 120, "losses": 98, "streak": 3 }
```

### Flujo del job
1. `summonerByPuuid` + `accountByPuuid` → actualiza `players`.
2. `leagueEntriesByPuuid` → por cola, compara con último snapshot e inserta si cambió.
3. Por cola: `matchIdsByPuuid(startTime = último played_at)` → filtra los ya guardados → `match()` por cada nuevo (máx 10 por sync; el resto en el siguiente) → `match_results`.
4. `StreakCalculator` por cola → `StatsCache::put` ambas colas con TTL según actividad.
5. Errores → ver AC-003-06/07/08.

## Frontend (mínimo)
- Botón "Actualizar" en la tarjeta del widget (dashboard, 004) → POST `widgets.sync`; deshabilitado 60 s tras usarlo.
- Mostrar `lastSyncedAt` relativo y `lastSyncError` traducido.

## Tests
- Unit: `StreakCalculator` (remakes, vacíos, alternados), `VariablesBuilder` (Master sin división, unranked, locales), `RiotRateLimiter` (parse de headers, espera), `DataDragon` (fallback).
- Feature: job con `FakeRiotClient` (snapshot solo si cambia, matches nuevos solamente, 404/429/5xx), `StatsReader` ok/stale/pending/unavailable, unicidad del job (`Queue::fake` + `assertPushed` una vez), redacción de API key en logs, endpoints `widgets.sync` (policy + rate limit) y `players.lookup` (ok / 404 / 503 / rate limit).
