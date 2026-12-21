# Glosario

| Término | Definición |
|---|---|
| **Usuario** | Persona con cuenta en [NOMBRE_PRODUCTO] (login con Google en el MVP). |
| **Jugador** (`player`) | Cuenta de League of Legends que sigue un widget, identificada por su **Riot ID** + **plataforma**. Es una caché interna y compartida **sin dueño** (CR-002): nadie "vincula" cuentas, el usuario solo escribe el Riot ID al crear el widget. |
| **Riot ID** | `gameName#tagLine` (p. ej. `Faker#KR1`). Reemplaza al antiguo "summoner name". |
| **PUUID** | Identificador global y permanente de una cuenta Riot. Nunca se expone en respuestas públicas. |
| **Plataforma** (platform) | Shard de LoL donde vive el invocador: `LA1` (LAN), `LA2` (LAS), `NA1`, `BR1`, `EUW1`, `EUN1`, `KR`, `JP1`, `OC1`, `TR1`, `RU`, `ME1`, `SG2`, `TW2`, `VN2`. Se usa en rutas `https://{platform}.api.riotgames.com` (summoner-v4, league-v4). |
| **Región** (region / routing value) | Cluster regional de Riot: `americas`, `europe`, `asia`, `sea`. Se usa en account-v1 y match-v5 (`https://{region}.api.riotgames.com`). Cada plataforma mapea a una región. |
| **Cola** (queue) | Modalidad clasificatoria: `RANKED_SOLO_5x5` (Solo/Dúo) o `RANKED_FLEX_SR` (Flex). Un widget muestra una cola. |
| **Tier / División / LP** | Rango: tier (`IRON`…`CHALLENGER`), división (`I`–`IV`, no aplica en Master+), League Points. |
| **Snapshot** (`rank_snapshot`) | Fotografía del rango de una cuenta en una cola en un instante (`tier, division, lp, wins, losses, captured_at`). Solo se inserta si cambió algo respecto al último. |
| **Resultado de partida** (`match_result`) | Registro mínimo de una partida clasificada ya procesada (id, cola, victoria/derrota, fecha). Sirve para calcular rachas y sesiones. |
| **Sincronización** (sync) | Proceso en cola que consulta la Riot API, actualiza la cuenta, inserta snapshots/resultados y refresca la caché. |
| **Caché de stats** | Entrada Redis con las variables calculadas de una cuenta+cola. Tiene `fresh_until` (TTL lógico) y se sirve aunque esté vencida (`stale`). |
| **Template** | Diseño base de un widget. En Fase 1 solo existen **templates de sistema** (`compact-line`, `card`, `badge-only`, `vertical`), implementados como componentes del entry `render` y parametrizados por la config. |
| **Config del widget** | JSON validado (`WidgetConfigData`) con campos visibles, colores, fuente, tamaño, alineación, fondo transparente e idioma de etiquetas. |
| **Widget** | Instancia de un template (o código custom en Fase 2) que sigue a un **jugador** + cola + config, con un `public_token` (su URL pública). |
| **Public token** | Cadena aleatoria de 32 caracteres que identifica un widget en el dominio `render`. Regenerable. |
| **URL pública / Browser Source** | `https://render.[dominio]/w/{public_token}`. Se pega en OBS/Streamlabs como Browser Source. |
| **Vista pública / render** | Página mínima servida en `render.[dominio]` que pinta el widget y hace polling. |
| **Variables** | Lista blanca de valores que un widget puede mostrar (`tier`, `lp`, `winrate`, …). Ver [contract.md §Variables](contract.md#widgetvariablesdata). |
| **Racha** (streak) | Número con signo de victorias (+) o derrotas (−) consecutivas en la cola del widget, calculado en backend desde `match_results`. |
| **Sesión de stream** (Fase 2) | Intervalo desde que el streamer pulsa "iniciar sesión" hasta que la termina o expira por inactividad. Permite W/L y LP de la sesión. |
| **Verificación** | *(Fase 3, CR-002)* Prueba de propiedad de una cuenta de LoL cambiando el ícono de invocador. No existe en Fase 1. |
| **Preview sin cuenta** | Demo en la landing: un visitante escribe un Riot ID y ve un template con sus datos reales. No persiste nada. |
| **Stubs** | Rutas que devuelven fixtures del contrato cuando `APP_STUBS=true`, para que el frontend trabaje sin backend real. |
| **Fixture** | Instancia de ejemplo de un DTO (`app/Data/Fixtures/`). |
| **Change Request (CR)** | Propuesta formal de cambio al contrato (`specs/change-requests/CR-NNN.md`). |
| **Data Dragon / CommunityDragon** | CDNs de assets estáticos de LoL (íconos, emblemas). La versión de Data Dragon se cachea en backend. |
