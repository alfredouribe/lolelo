# CR-002 — El jugador vive dentro del widget (sin "vincular cuentas")

- **Autor:** orquestador
- **Fecha:** 2026-12-20
- **Feature(s) afectada(s):** 002-riot-account-link (se retira), 003-riot-data-sync, 004-widgets-templates, 005-public-render, 006-landing-preview
- **Estado:** aplicado (v0.2.0)

## Motivo
El dueño del producto observa que la gente desconfía de "vincular cuentas", aunque aquí no hay login de Riot ni contraseña y solo se leen datos públicos. Quiere que el usuario no vincule nada: cada widget tiene su URL pública y apunta a un jugador.

> hago un widget para cuenta1#123, widget2 para cuenta2#1233

Con el contrato actual el flujo obliga a pasar por la pantalla "Cuentas de LoL" (002): vincular, verificar con el ícono y luego elegir la cuenta en el widget.

## Cambio propuesto

### Producto
- **Se elimina la pantalla "Cuentas de LoL"** (`riot-accounts.*`). La feature 002 se retira; lo útil (buscar por Riot ID + servidor) pasa a 004.
- **Crear/editar widget:** el usuario escribe `Nombre#TAG`, elige el servidor y pulsa "Buscar". Ve la vista previa con sus datos reales, elige template y estilo, y guarda. Cada widget guarda a qué jugador sigue; varios widgets pueden seguir al mismo jugador o a jugadores distintos.
- **Cambiar de jugador** = editar el widget y buscar otro Riot ID. La URL pública (`/w/{token}`) no cambia.
- **Verificación por ícono** → backlog de Fase 3 (junto con la galería pública, que es lo único que la necesita).
- Texto de confianza bajo el buscador: "Solo usamos datos públicos de Riot. No pedimos tu contraseña ni acceso a tu cuenta."

### Modelo de datos
```
// antes
riot_accounts (user_id, puuid, …, verification_icon_id, verification_requested_at, verified_at, verified_puuid)
  unique(user_id, puuid) · unique(verified_puuid)
widgets.riot_account_id   FK riot_accounts  cascade
rank_snapshots.riot_account_id · match_results.riot_account_id

// después
players                     ← tabla interna y compartida, SIN dueño
  id, puuid, game_name, tag_line, platform, region,
  profile_icon_id, summoner_level, last_synced_at, last_sync_error, timestamps
  unique(puuid, platform)
widgets.player_id         FK players  restrictOnDelete
rank_snapshots.player_id · match_results.player_id   (cascade desde players)
```
- Buscar un Riot ID crea o actualiza su fila en `players` (es caché, no una "cuenta del usuario").
- Un usuario que borra su cuenta borra sus widgets; los `players` quedan. Limpieza diaria: se borran los `players` sin widgets y sin consultas en 30 días.
- De paso resuelve Q-003-2: snapshots y partidas quedan por jugador y no se duplican por usuario.
- `users` no cambia.

### Rutas
```
// se eliminan
GET    /riot-accounts                                    riot-accounts.index
POST   /riot-accounts                                    riot-accounts.store
DELETE /riot-accounts/{riotAccount}                      riot-accounts.destroy
POST   /riot-accounts/{riotAccount}/verification         riot-accounts.verification.start
POST   /riot-accounts/{riotAccount}/verification/check   riot-accounts.verification.check
POST   /riot-accounts/{riotAccount}/sync                 riot-accounts.sync
GET    /riot-accounts/{riotAccount}/variables            riot-accounts.variables

// nuevas
GET    /players/lookup         players.lookup   ✔  JSON PlayerLookupData   query PlayerLookupQueryData
POST   /widgets/{widget}/sync  widgets.sync     ✔  302 back + flash        —
```

### DTOs
```php
// se eliminan
RiotAccountData, RiotAccountVerificationData, RiotAccountSummaryData,
RiotAccountsPageData, LinkRiotAccountData, VariablesPreviewQueryData, VariablesPreviewData

// nuevos
PlayerData            { riotId, gameName, tagLine, platform: Platform, region: RiotRegion,
                        level: ?int, iconUrl: ?string, lastSyncedAt: ?string, lastSyncError: ?ErrorCode }
PlayerLookupQueryData { gameName, tagLine, platform: Platform, queue: Queue, locale: ?Locale }
                        // reglas de gameName/tagLine iguales a las de LinkRiotAccountData
PlayerLookupData      { player: PlayerData, status: WidgetStatus, variables: ?WidgetVariablesData }

// cambian
WidgetSummaryData   riotAccount: RiotAccountSummaryData  →  player: PlayerData
WidgetDetailData    riotAccountId: int                   →  player: PlayerData
WidgetFormPageData  riotAccounts: RiotAccountSummaryData[]  →  platforms: PlatformOptionData[], defaultPlatform: Platform
DashboardPageData   − riotAccounts
LimitsData          − maxRiotAccounts, − riotAccountsCount
WidgetUpsertData    riotAccountId: int  →  gameName: string, tagLine: string, platform: Platform
TryPreviewRequestData   sin cambios de campos; "mismas reglas que PlayerLookupQueryData"
```
`WidgetUpsertData` resuelve el Riot ID al guardar (usa la caché si se acaba de buscar). Errores del bag: `gameName` ← `RIOT_ACCOUNT_NOT_FOUND`; `platform` ← existe pero sin invocador en ese servidor; general `riot` ← `RIOT_RATE_LIMITED`, `RIOT_UNAVAILABLE`.

`players.lookup` errores JSON: 404 `RIOT_ACCOUNT_NOT_FOUND`, 429 `RATE_LIMITED`, 503 `RIOT_UNAVAILABLE` / `RIOT_RATE_LIMITED`.

### Enums
- `ErrorCode` − `RIOT_ACCOUNT_ALREADY_LINKED`, − `RIOT_ACCOUNT_LIMIT_REACHED`, − `VERIFICATION_NOT_STARTED`, − `VERIFICATION_EXPIRED`, − `VERIFICATION_ICON_MISMATCH`, − `VERIFICATION_TAKEN`.

### Rate limits
```
− riot-link
  variables      → players-lookup   players.lookup   30/min por usuario
  riot-sync      → widgets.sync     1/min por jugador
```

### Decisiones y constitución
- **D-07** (unicidad `(user_id, puuid)` + un solo verificado): **reemplazada**. Ya no hay vínculo usuario–cuenta.
- **D-08** (borrar cuenta Riot borra widgets): **reemplazada**. Los jugadores no los borra el usuario; `widgets.player_id` es `restrictOnDelete`.
- **C-SEC-8**: queda solo `WidgetPolicy` (desaparece `RiotAccountPolicy`).
- **C-SEC-3**: sin cambios. El render sigue sin exponer `puuid` ni ids internos; `PlayerData` solo se envía al dueño del widget.

## Impacto
- **Backend:** el `RiotClient` y el sync de 003 se mantienen, pero por `player` en vez de `riot_account`. 004 absorbe la búsqueda y la resolución del Riot ID. Se borra todo lo de verificación. Hoy no hay código de 002–004, así que el costo es solo de specs.
- **Frontend:** no se construye la pantalla de cuentas ni el panel de verificación. El editor de widgets gana el buscador `PlayerSearch` (Riot ID + servidor + vista previa). El enlace "Cuentas de LoL" del header desaparece solo, porque la ruta ya no existe.
- **Specs a reescribir:** 002 (marcada como retirada y fusionada en 004), 003 (`riot_account` → `player`), 004 (buscador y nuevos DTOs), 005 y 006 (referencias), data-model, contract, decisions, phase-3-backlog (verificación), glosario.
- **Fixtures/stubs:** se actualizan los fixtures y `routes/stubs.php` (se quitan las rutas de cuentas y se agregan `players.lookup` y `widgets.sync`); se regeneran los tipos TS. Ninguna pantalla construida usa lo que se elimina.
- **Fase 1 resultante:** 001 ✅ (salvo Google) → 003 → 004 → 005 → 006. Una feature menos.
- **SemVer:** el cambio rompe compatibilidad (quita rutas y DTOs). Como el contrato sigue en 0.x y no hay consumidores en producción, se publica como **v0.2.0**, según la convención de SemVer para 0.x. CR-001 (enlace mágico, en pausa) pasaría a ser 0.3.0 si se retoma.

## Alternativas consideradas
- **Mantener 002 con otro nombre ("Mis jugadores")** y aclarar que solo se usan datos públicos. Requiere menos cambios, pero sigue existiendo un paso de "agregar cuenta" antes de crear el widget, que es justo lo que genera desconfianza.
- **Buscar sin guardar nada.** Imposible para el widget de OBS: la URL pública necesita saber qué jugador consultar en cada refresco. Esto sí existe en la landing ("Pruébalo con tu cuenta").
- **Guardar puuid/Riot ID como columnas en `widgets`** (sin tabla `players`). Más simple, pero duplica caché, snapshots y rachas por widget; diez widgets del mismo jugador consultarían a Riot diez veces.

## Resolución (la llena el orquestador)
**Aprobado** por el dueño del producto el 2026-12-20 ("dale"). Aplicado en el contrato **v0.2.0**: DTOs, enums, fixtures, stubs y tipos TS regenerados; specs 001, 002 (retirada), 003, 004, 006 y 010, data-model, contract, decisions (D-02, D-07, D-08), constitution (C-SEC-3, C-SEC-8, C-PRIV-2), glosario, backlog de Fase 3 y CHANGELOG.
