# 002 — Vinculación de cuentas Riot

> ⛔ **RETIRADA por [CR-002](../../change-requests/CR-002-players-inside-widgets.md) (2026-12-20).** No se implementa. La búsqueda de jugador por Riot ID + servidor pasa a 004 (AC-004-20..24); el cliente Riot y `players` a 003; la verificación por ícono (AC-002-10..14) al backlog de Fase 3. Este documento se conserva solo como referencia histórica.

> Estado: **⛔ Retirada** (aprobada v0.1.0 el 2026-11-16; retirada por CR-002 el 2026-12-20)

## Contexto y objetivo
Un widget muestra los datos de una cuenta de LoL. El usuario vincula una o varias cuentas (smurfs, regiones) escribiendo su Riot ID y plataforma. Opcionalmente prueba que es dueño de la cuenta cambiando su ícono de invocador (necesario para la galería en Fase 3).

## Historias de usuario
- **US-002-1** Como streamer, quiero vincular mi cuenta escribiendo `Nombre#TAG` y eligiendo mi servidor.
- **US-002-2** Como streamer con smurfs, quiero vincular varias cuentas y ver la lista.
- **US-002-3** Como streamer, quiero eliminar una cuenta que ya no uso.
- **US-002-4** Como streamer, quiero verificar que la cuenta es mía para obtener la insignia de verificada.

## Criterios de aceptación
- **AC-002-01** *Given* un usuario en `riot-accounts.index`, *When* la página carga, *Then* ve sus cuentas (`RiotAccountData[]`) con ícono, Riot ID, plataforma, nivel, estado (verificada / no verificada / verificación en curso) y número de widgets; y un formulario de vinculación con selector de plataforma (`platforms`), con LA1 preseleccionado si el usuario no tiene cuentas.
- **AC-002-02** *Given* un Riot ID y plataforma válidos, *When* envía el formulario, *Then* el backend resuelve PUUID con account-v1 (región de la plataforma), obtiene `profile_icon_id` y `summoner_level` con summoner-v4 (plataforma), crea la fila con `game_name/tag_line` en el casing canónico de Riot, encola un sync inicial (003) y redirige con flash "Cuenta vinculada".
- **AC-002-03** *Given* el usuario escribe el tag con `#` inicial o pega `Nombre#TAG` completo en el campo nombre, *When* envía, *Then* el FE separa/normaliza antes de enviar (el BE además recorta y quita `#`).
- **AC-002-04** *Given* el Riot ID no existe, *When* envía, *Then* error en `gameName`: "No encontramos la cuenta {riotId}".
- **AC-002-05** *Given* el Riot ID existe pero no tiene invocador en esa plataforma (summoner-v4 404), *When* envía, *Then* error en `platform`: "Esa cuenta no tiene invocador en {plataforma}".
- **AC-002-06** *Given* el usuario ya vinculó ese PUUID, *When* envía, *Then* error en `gameName` con código `RIOT_ACCOUNT_ALREADY_LINKED`.
- **AC-002-07** *Given* el usuario ya tiene `maxRiotAccounts` (10) cuentas, *When* envía, *Then* error general `riot` (`RIOT_ACCOUNT_LIMIT_REACHED`) y el FE deshabilita el formulario mostrando el motivo.
- **AC-002-08** *Given* Riot responde 429 o 5xx, *When* envía, *Then* error general `riot` "Riot no responde, intenta en unos minutos" y no se crea nada.
- **AC-002-09** *Given* una cuenta con N widgets, *When* el usuario pulsa eliminar, *Then* el FE muestra un diálogo "Se eliminarán N widgets y sus URLs dejarán de funcionar"; al confirmar, DELETE elimina cuenta, widgets y snapshots y redirige con flash.
- **AC-002-10** *Given* una cuenta no verificada con `canVerify = true`, *When* pulsa "Verificar", *Then* POST `verification.start` asigna `verification_icon_id` al azar entre los íconos gratuitos (0–28) distinto del actual, guarda `verification_requested_at`, y la UI muestra el ícono a poner, instrucciones y cuenta regresiva de 30 min (`expiresAt`).
- **AC-002-11** *Given* una verificación en curso, *When* pulsa "Ya lo cambié", *Then* POST `verification.check` consulta summoner-v4 **sin caché**; si `profileIconId == verification_icon_id` → `verified_at = now`, limpia la verificación, flash "Cuenta verificada".
- **AC-002-12** *Given* el ícono no coincide, *When* verifica, *Then* error `VERIFICATION_ICON_MISMATCH` ("Aún vemos otro ícono. Los cambios pueden tardar hasta 1 min en reflejarse") y la verificación sigue vigente.
- **AC-002-13** *Given* la verificación expiró (> 30 min), *When* verifica, *Then* error `VERIFICATION_EXPIRED` y se ofrece reiniciar (nuevo ícono).
- **AC-002-14** *Given* otro usuario ya verificó ese PUUID, *Then* `canVerify = false`, el botón se reemplaza por el texto "Otra cuenta ya verificó este invocador", y `verification.start/check` responden `VERIFICATION_TAKEN`.
- **AC-002-15** Estados de UI: **carga** (skeleton de la lista al navegar; botón con spinner durante envío), **vacío** ("Aún no vinculas ninguna cuenta" + formulario destacado), **error** (mensajes por campo + banner general).
- **AC-002-16** Un usuario no puede ver, borrar ni verificar cuentas de otro: 404.

## Reglas de negocio
- **BR-002-1** Unicidad `(user_id, puuid)`; varios usuarios pueden vincular el mismo PUUID; solo uno puede tenerlo verificado (D-07).
- **BR-002-2** `region` = `platform.region()` (enum).
- **BR-002-3** Íconos de verificación: IDs 0–28 (gratuitos por defecto para todas las cuentas). Configurable en `config/riot.php`.
- **BR-002-4** Expiración de la verificación: 30 minutos.
- **BR-002-5** Los widgets pueden usar cuentas no verificadas en Fase 1; la UI las marca como "No verificada".
- **BR-002-6** Si Riot cambia el Riot ID de un PUUID (el jugador se renombró), el sync de 003 actualiza `game_name/tag_line`; el vínculo se mantiene.
- **BR-002-7** Máximo 10 cuentas por usuario (`LimitsData.maxRiotAccounts`).

## Casos borde y errores
- Riot ID con caracteres Unicode (ñ, acentos, coreano) → se envía URL-encoded; comparación de duplicados por PUUID, no por texto.
- Doble clic en "Vincular" → el FE deshabilita el botón; el BE es idempotente por la unicidad.
- Verificar una cuenta ya verificada → no-op con flash informativo.
- Eliminar una cuenta con verificación en curso → se elimina sin más.
- El usuario cambió su ícono pero summoner-v4 aún cachea el anterior → mensaje AC-002-12.

## Fuera de alcance
RSO (Fase 3), vincular por summoner name antiguo, importar cuentas desde Twitch.

## Dependencias
- 001 (auth). 003: `RiotClient` (account-v1, summoner-v4) y `SyncRiotAccountJob`.
- Contrato: `RiotAccountsPageData`, `RiotAccountData`, `RiotAccountVerificationData`, `LinkRiotAccountData`, `PlatformOptionData`, `LimitsData`.
- Rutas: `riot-accounts.index|store|destroy|verification.start|verification.check`.

## Preguntas abiertas
- **Q-002-1** ¿Bloquear el borrado si la cuenta tiene widgets en vez de borrar en cascada? *(D-08 propone cascada con confirmación.)* **→ Resuelta 2026-11-16: se acepta la propuesta.**
- **Q-002-2** Cuando un usuario verifica un PUUID que otros tienen vinculado sin verificar, ¿se les notifica o se les desvincula? *Propuesta: nada en Fase 1.* **→ Resuelta 2026-11-16: se acepta la propuesta.**
- **Q-002-3** ¿Confirmamos el rango 0–28 como íconos gratuitos? Riot no documenta una lista oficial; validar con cuentas reales antes del lanzamiento. **→ Pendiente de producto (no bloquea la implementación).**
