# 003 — Sincronización de datos de Riot

> Estado: **✅ Aprobada v0.2.0** (v0.1.0 del 2026-11-16 + CR-002 del 2026-12-20) · Fase 1 · Dueño: BE (FE solo consume `players.lookup` y el botón "Actualizar" del widget)

## Contexto y objetivo
Los widgets muestran rango, LP, W/L, winrate y racha casi en tiempo real, sin que el navegador toque la Riot API y sin exceder los límites de la API key. Esta feature define el cliente Riot, el rate limiter, los jobs, la caché y el cálculo de variables.

## Historias de usuario
- **US-003-1** Como streamer, quiero que mi widget refleje mi LP poco después de terminar una partida.
- **US-003-2** Como streamer, quiero forzar una actualización si veo datos viejos.
- **US-003-3** Como operador, quiero que la app nunca sea baneada por exceder los límites de Riot.

## Criterios de aceptación
- **AC-003-01** *Given* un jugador (`players`), *When* corre `SyncPlayerJob`, *Then* se consultan: summoner-v4 by-puuid (nivel, ícono), account-v1 by-puuid (Riot ID actual, BR-003-5), league-v4 entries by-puuid (ambas colas), y match-v5 ids by-puuid para cada cola con `count=20` desde la última partida conocida; solo se descargan los detalles de matches nuevos.
- **AC-003-02** *Given* el resultado del sync, *Then* se inserta un `rank_snapshot` por cola **solo si** cambió `(tier, division, lp, wins, losses)`, se insertan `match_results` nuevos, se actualiza `last_synced_at`, se limpia `last_sync_error`, y se escribe en Redis `stats:{puuid}:{queue}` para ambas colas con `fresh_until = now + TTL`.
- **AC-003-03** *Given* que el jugador tuvo una vista de alguno de sus widgets en los últimos 5 min (`widgets.last_viewed_at`), *Then* TTL = 60 s; si no, TTL = 10 min. Ambos en `config/riot.php`.
- **AC-003-04** *Given* un lector (render 005, preview 004) pide variables, *When* la entrada de caché está fresca, *Then* se devuelve con `status = ok`; *When* está vencida, *Then* se devuelve igual con `status = stale` y se despacha el sync (deduplicado); *When* no existe, *Then* `status = pending`, `variables = null` y se despacha el sync.
- **AC-003-05** `SyncPlayerJob` es `ShouldBeUnique` por puuid (lock 120 s): N widgets/lectores simultáneos producen un solo sync.
- **AC-003-06** *Given* Riot responde 429, *Then* el rate limiter respeta `Retry-After`, el job se libera (`release`) con ese delay, y la caché anterior se sigue sirviendo como `stale`.
- **AC-003-07** *Given* Riot responde 5xx / timeout (5 s), *Then* 3 reintentos con backoff (10 s, 30 s, 60 s); al agotarlos se guarda `last_sync_error = RIOT_UNAVAILABLE`. Si no hay caché previa, los lectores reciben `status = unavailable`.
- **AC-003-08** *Given* summoner-v4/account-v1 responde 404 para un PUUID guardado, *Then* `last_sync_error = RIOT_ACCOUNT_NOT_FOUND`, no se reintenta, y el dashboard lo muestra en la tarjeta de cada widget de ese jugador ("No encontramos a Nombre#TAG; edita el widget").
- **AC-003-09** El rate limiter central limita **por app** (lee `X-App-Rate-Limit`, p. ej. `20:1,100:120`) y **por método** (`X-Method-Rate-Limit`) por plataforma/región, usando Redis. Antes de cada llamada reserva cupo; si no hay, lanza `RiotRateLimited` con el tiempo de espera (el job se libera, el request síncrono responde error).
- **AC-003-10** *Given* un usuario pulsa "Actualizar" en un widget propio, *When* POST `widgets.sync`, *Then* se despacha el sync de su jugador ignorando `fresh_until` (sigue deduplicado), flash "Actualizando…"; máx 1/min por jugador (limiter `widgets-sync`).
- **AC-003-11** *Given* GET `players.lookup?gameName&tagLine&platform&queue&locale`, *Then* resuelve el Riot ID (account-v1 + summoner-v4, con la caché `riot:account:*` de 10 min), crea o actualiza la fila en `players` y responde `PlayerLookupData` según AC-003-04, sin actualizar `last_viewed_at`. Riot ID inexistente o sin invocador en esa plataforma → 404 `RIOT_ACCOUNT_NOT_FOUND`; Riot caído → 503.
- **AC-003-12** Cálculos (backend):
  - `games = wins + losses`; `winrate = round(wins / games * 100, 1)` o null si games = 0.
  - `streak`: recorrer `match_results` de la cola por `played_at` desc excluyendo `remake`; contar consecutivos del mismo resultado; positivo si victorias, negativo si derrotas; 0 si no hay partidas.
  - `rank_label`: `"{tier} {division}"` traducido; Master/Grandmaster/Challenger sin división; null tier → "Sin clasificar".
  - `queue_label`: "Solo/Dúo" / "Flexible" (es), "Solo/Duo" / "Flex" (en).
  - `icon_url`: Data Dragon con versión cacheada; `emblem_url`: CommunityDragon por tier.
  - `session_*`: null (Fase 2).
- **AC-003-13** Data Dragon: la versión actual (`/api/versions.json`, primer elemento) se cachea 6 h (`ddragon:version`); si falla se usa la última conocida o `config('riot.ddragon_fallback_version')`.
- **AC-003-14** La API key nunca aparece en logs ni excepciones (header redactado). Test explícito.
- **AC-003-15** Job programado diario `PruneRiotDataJob`: snapshots > 90 días (conservando el último por jugador+cola), `match_results` más allá de 100 por jugador+cola, y `players` sin widgets con más de 30 días sin búsquedas.

## Reglas de negocio
- **BR-003-1** Caché, snapshots y partidas son **por jugador** (`players`, compartido): diez widgets del mismo jugador, de uno o varios usuarios, producen un solo sync. La clave de caché sigue siendo `stats:{puuid}:{queue}`.
- **BR-003-2** Las variables en caché se guardan sin localizar (tier/division crudos); `rank_label`/`queue_label` se calculan al leer según el locale pedido.
- **BR-003-3** Ninguna lectura pública espera a la Riot API (C-PERF-3).
- **BR-003-4** CI nunca llama a la API real: `RiotClient` es una interfaz con `HttpRiotClient` y `FakeRiotClient`.
- **BR-003-5** *(antes BR-002-6)* Si Riot cambia el Riot ID de un PUUID (el jugador se renombró), el sync actualiza `game_name/tag_line` en `players`; los widgets siguen funcionando.

## Casos borde y errores
- Cuenta sin entrada en league-v4 para una cola → variables con tier null, wins/losses 0.
- Remakes → `remake = true`, no cuentan para racha.
- Partidas de otras colas (ARAM, normales) → no se descargan (filtro `queue` en match-v5 ids).
- Cambio de temporada (reset de rango) → snapshot nuevo con tier null o colocación; racha sigue basada en partidas.
- Jugador renombrado → se actualiza el Riot ID en `players` y en caché (BR-003-5).
- Riot devuelve un tier desconocido (nuevo tier futuro) → log error, se trata como sin clasificar hasta CR.
- Cientos de widgets activos del mismo jugador → un solo sync por TTL.
- Dev key (20 req/s, 100 req/2 min) → con ~6 llamadas por sync, ~16 syncs / 2 min (jugadores distintos). **Production key obligatoria antes del lanzamiento.**

## Fuera de alcance
Historial de partidas en widget, mastery, campeón más jugado (Fase 3), LP por partida (la API no lo da), sesiones (010), webhooks/push.

## Dependencias
- Ninguna feature previa. Es la primera de la Fase 1 tras 001 (CR-002 retiró 002).
- Contrato: `WidgetVariablesData`, `PlayerData`, `PlayerLookupQueryData`, `PlayerLookupData`, `ErrorCode`.
- Rutas: `players.lookup`, `widgets.sync`.
- Externo: Riot Developer Portal (key de desarrollo → production key).

## Preguntas abiertas
- **Q-003-1** ¿Cuál es el límite real de la production key que obtendremos? Define cuántos jugadores activos soportamos (dimensionar). **→ Pendiente de producto (no bloquea la implementación).**
- **Q-003-2** ¿Snapshots/match_results por `riot_account` (duplica filas si varios usuarios vinculan la misma cuenta) o por `puuid` (tabla `riot_players`)? *Propuesta Fase 1: por riot_account, simple; revisar en Fase 3.* **→ Resuelta 2026-11-16: se acepta la propuesta.** **→ Superada por CR-002 (2026-12-20): todo es por jugador en `players`, sin duplicados.**
- **Q-003-3** ¿Usar el `hotStreak` de league-v4 como respaldo si match-v5 falla? *Propuesta: no; streak = último valor conocido.* **→ Resuelta 2026-11-16: se acepta la propuesta.**
