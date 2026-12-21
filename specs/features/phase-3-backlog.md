# Fase 3 — Backlog (BORRADOR)

> No aprobado. Cada ítem se convertirá en una feature `NNN-nombre` con spec completa antes de implementarse.

| Tema | Notas | Dependencias |
|---|---|---|
| **Galería comunitaria** | Publicar widgets custom (y configs de template), clonar, likes, reportar. Solo jugadores **verificados** (ver "Verificación de propiedad" abajo). Moderación manual inicial. | 007, 008, 009 (revisión de seguridad externa) |
| **Login con Twitch** | Socialite Twitch; vincular a usuario existente por email o desde el perfil. Habilita "stream online" para sesiones automáticas (010). | 001 |
| **Riot Sign-On (RSO)** | Solo si Riot aprueba el producto. Verificaría la cuenta en un paso, reemplazando la verificación por ícono. | Verificación |
| **Verificación de propiedad** *(movida desde 002 por CR-002)* | El dueño de un widget prueba que el jugador es suyo cambiando su ícono de invocador a uno que le pedimos (íconos 0–28, 30 min de vigencia, sin caché al comprobar). Un solo usuario verificado por `puuid`. Insignia "verificada" para la galería. Diseño original en `features/002-riot-account-link/spec.md` (AC-002-10..14). | 004 |
| **Plan premium** | Stripe y/o Mercado Pago (LATAM). Incluye: modo código, quitar marca de agua (si se agrega), widgets ilimitados (> 20), temas premium. Precios en moneda local. | 004, 007 |
| **Widgets extra** | Últimas N partidas (campeón + W/L), campeón más jugado de la temporada, maestría. Requiere `champion_id` (ya guardado en `match_results`) y nuevas variables en lista blanca. | 003, 008 |
| **i18n inglés completo** | Landing y textos legales en inglés; detección por `Accept-Language`. | 006 |
| **Tablas por puuid** | Revisar Q-003-2 si crece la duplicación de snapshots. | 003 |
