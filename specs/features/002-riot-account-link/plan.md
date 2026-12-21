# 002 — Plan técnico

> ⛔ **RETIRADA por [CR-002](../../change-requests/CR-002-players-inside-widgets.md) (2026-12-20).** No se implementa. La búsqueda de jugador por Riot ID + servidor pasa a 004 (AC-004-20..24); el cliente Riot y `players` a 003; la verificación por ícono (AC-002-10..14) al backlog de Fase 3. Este documento se conserva solo como referencia histórica.

## Migraciones
- `create_riot_accounts_table` según [data-model.md](../../data-model.md#riot_accounts), incluyendo la columna generada `verified_puuid` + `unique(verified_puuid)` (ver [D-02](../../decisions.md#d-02)):
  `$table->string('verified_puuid', 78)->nullable()->storedAs("CASE WHEN verified_at IS NULL THEN NULL ELSE puuid END")->unique();`

## Backend
- Modelo `RiotAccount` (casts: `platform` → `Platform`, `region` → `RiotRegion`, `last_sync_error` → `ErrorCode`, fechas) + `RiotAccountPolicy` (view/delete/verify: dueño).
- `App\Actions\Riot\LinkRiotAccount` — resuelve vía `RiotClient` (de 003): `getAccountByRiotId(region, gameName, tagLine)` → `getSummonerByPuuid(platform, puuid)`. Lanza excepciones de dominio (`RiotAccountNotFound`, `SummonerNotFoundOnPlatform`, `RiotRateLimited`, `RiotUnavailable`) que el controller traduce a errores de validación (D-09).
- `App\Actions\Riot\StartVerification`, `App\Actions\Riot\CheckVerification` (transacción + lock por puuid para la regla "un verificado").
- `App\Http\Controllers\RiotAccountController` — `index`, `store(LinkRiotAccountData)`, `destroy`.
- `App\Http\Controllers\RiotAccountVerificationController` — `store` (start), `check`.
- `App\Support\Riot\DataDragon::profileIconUrl(int $id)` (de 003).
- Mapper `RiotAccountData::fromModel()` → **no** en el DTO (orquestador); usar `App\Http\Presenters\RiotAccountPresenter` en backend que construye el DTO.
- Rate limiter `riot-link`.
- `lang/{es,en}/riot.php` con mensajes de error y flash.

## Frontend
- `Pages/RiotAccounts/Index.tsx`
  - `Components/riot/LinkAccountForm.tsx` (`useForm<LinkRiotAccountData>`, parser `parseRiotId("Nombre#TAG")`, selector de plataforma con labels de `platforms`).
  - `Components/riot/RiotAccountCard.tsx` (estado verificado/no/en curso, número de widgets, acciones).
  - `Components/riot/VerificationPanel.tsx` (ícono grande, pasos, countdown hacia `expiresAt`, botón "Ya lo cambié").
  - `Components/ConfirmDialog.tsx` (compartido con 004).
- `lib/riotId.ts` — `parseRiotId`, `formatRiotId` (+ Vitest).

## Tests
- Pest: store éxito / 404 account / 404 summoner / duplicado / límite / Riot 429-5xx (con `FakeRiotClient`); destroy cascada; verificación start/check/mismatch/expired/taken; policy 404; contrato de props.
- Vitest: `parseRiotId` (con `#`, sin tag, Unicode), `VerificationPanel` countdown.
- Playwright (stub): vincular → aparece en lista; abrir verificación.
