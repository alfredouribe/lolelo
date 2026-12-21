# 002 — Tareas

> ⛔ **RETIRADA por [CR-002](../../change-requests/CR-002-players-inside-widgets.md) (2026-12-20).** No se implementa. La búsqueda de jugador por Riot ID + servidor pasa a 004 (AC-004-20..24); el cliente Riot y `players` a 003; la verificación por ícono (AC-002-10..14) al backlog de Fase 3. Este documento se conserva solo como referencia histórica.

## [SHARED]
- [ ] Stubs `riot-accounts.*` con `RiotAccountFixtures::page()` / `emptyPage()` (query `?empty=1`). *(orquestador, Fase 0)*

## [BE]
- [ ] **(adelantado de 003)** `RiotClient` base: account-v1 by-riot-id, summoner-v4 by-puuid, rate limiter, excepciones de dominio, `FakeRiotClient`. Ver tareas 003 marcadas `⇠002`. — AC-002-02..08
- [ ] Migración `riot_accounts` + columna generada `verified_puuid` + índice único. — BR-002-1
- [ ] Modelo `RiotAccount` con casts + factory + `RiotAccountPolicy`. — AC-002-16
- [ ] `RiotAccountPresenter` → `RiotAccountData` / `RiotAccountSummaryData`. — AC-002-01
- [ ] `RiotAccountController@index` con `RiotAccountsPageData` + test de contrato. — AC-002-01
- [ ] `LinkRiotAccount` action (normalización, account-v1, summoner-v4, límite, duplicado). — AC-002-02..08
- [ ] `RiotAccountController@store` traduciendo excepciones a errores de validación + dispatch sync inicial. — AC-002-02..08
- [ ] `RiotAccountController@destroy` con cascada. — AC-002-09
- [ ] `StartVerification` (ícono aleatorio ≠ actual, expiración 30 min). — AC-002-10, BR-002-3/4
- [ ] `CheckVerification` (sin caché, lock por puuid, mismatch/expired/taken). — AC-002-11..14
- [ ] Rate limiter `riot-link`, `lang/{es,en}/riot.php`.
- [ ] Tests Pest de todos los ACs con `FakeRiotClient`.

## [FE]
- [ ] `lib/riotId.ts` + Vitest. — AC-002-03
- [ ] `LinkAccountForm` con errores por campo y banner general. — AC-002-02..08
- [ ] `RiotAccountCard` con estados (verificada / no / en curso / error de sync). — AC-002-01
- [ ] `ConfirmDialog` reutilizable + flujo de borrado con conteo de widgets. — AC-002-09
- [ ] `VerificationPanel` con countdown y reintento. — AC-002-10..14
- [ ] Estados carga/vacío/error. — AC-002-15
- [ ] Playwright (stub): vincular, borrar, iniciar verificación.
