# 010 — Sesión de stream (BORRADOR)

> Estado: **Borrador — no aprobado** · Fase 2 · Depende de 003 (`match_results`, snapshots)

## Contexto y objetivo
Diferenciador: mostrar "Hoy: 5V 2D, +64 LP" desde que empezó el stream.

## Historias de usuario
- Como streamer, quiero pulsar "Iniciar sesión de stream" y que el widget empiece a contar W/L y LP desde cero.
- Como streamer, quiero iniciar/terminar la sesión desde un hotkey de OBS sin abrir la web.
- Como streamer, quiero que la sesión se cierre sola si dejé de jugar.

## Criterios de aceptación (borrador)
- Botón "Iniciar sesión" en el editor/dashboard: crea `stream_sessions` con `started_at = now` y `start_snapshot_id` = último snapshot de la cola del widget (forzando un sync antes si está stale).
- URL de control secreta por widget (`/s/{control_token}/start|stop`, token distinto al público) para usar como Browser Source "interactuable" o con plugins de hotkey/Stream Deck; responde 204.
- `session_wins` / `session_losses`: `match_results` de la cola con `played_at >= started_at` (sin remakes).
- `session_lp_delta`: LP absoluto actual − LP absoluto del snapshot inicial, con conversión tier/división (`tierIndex*400 + divisionIndex*100 + lp`; Master+ con base fija). Promociones/descensos incluidos.
- Reset automático: si no hay partidas nuevas en N horas (default 6, configurable por widget), la sesión se cierra; la próxima partida tras el cierre **no** abre una nueva automáticamente (*pregunta abierta*).
- Variables `session_*` pasan de null a número mientras haya sesión activa; sin sesión → null (los templates las ocultan).
- Nuevos campos `WidgetField`: `session` (bloque W/L + LP de sesión).

## Cambios de contrato esperados
- `WidgetDetailData.session: StreamSessionData | null` (`startedAt`, `wins`, `losses`, `lpDelta`).
- Rutas `widgets.session.start|stop` (Inertia) y `control.start|stop` (dominio render, por control token).
- `WidgetField` += `session`.

## Preguntas abiertas
- ¿Auto-inicio de sesión al detectar la primera partida tras X horas de inactividad?
- ¿Sesión por widget o por cuenta Riot (varios widgets mostrando la misma sesión)? *Propuesta: por cuenta+cola, compartida entre widgets.* — implicaría cambiar `stream_sessions.widget_id` → `riot_account_id`.
- ¿Integración con el evento "stream online" de Twitch (Fase 3, con login de Twitch)?
