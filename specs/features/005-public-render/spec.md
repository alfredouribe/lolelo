# 005 — Render público del widget

> Estado: **🚧 Implementada** (2026-12-20, rama `feat/005-public-render`; falta pasada manual en OBS) · Aprobada v0.1.0 (2026-11-16) · Fase 1 · Dueños: BE + FE · Depende de 003, 004

## Contexto y objetivo
La URL que el streamer pega en OBS/Streamlabs como Browser Source. Debe cargar rapidísimo, ser liviana (< 60 KB JS gz), tener fondo transparente real, actualizarse sola y no exponer ningún dato privado. Se sirve en `render.[dominio]` para aislarla del dominio con sesión.

## Historias de usuario
- **US-005-1** Como streamer, quiero pegar una URL en OBS y ver mi rango sin configurar nada más.
- **US-005-2** Como streamer, quiero que se actualice sola mientras stremeo.
- **US-005-3** Como streamer, si se filtró mi URL, quiero regenerarla para invalidar la anterior.

## Criterios de aceptación
- **AC-005-01** *Given* un token válido y widget activo, *When* GET `render.show`, *Then* responde HTML mínimo (Blade) con: `<div id="widget">`, los datos iniciales `WidgetRenderData` en `<script id="widget-data" type="application/json">` (escapado con `JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT`), el CSS de fuentes y el bundle `render`. Primer pintado sin fetch adicional (C-PERF-2).
- **AC-005-02** *When* el bundle arranca, *Then* pinta el template `templateSlug` con `config` y `variables`, y hace polling a `render.data` cada `pollIntervalSeconds` (tomado de la **última** respuesta).
- **AC-005-03** `render.data` responde `WidgetRenderData` en < 50 ms p95 leyendo solo de Redis (vía `StatsReader`, 003) y nunca bloquea en Riot (C-PERF-3). Cabeceras: `Cache-Control: no-store`.
- **AC-005-04** Estados:
  - `ok`/`stale` → pinta datos (stale sin indicador visible en el widget; solo `data-status` en el DOM para depurar).
  - `pending` → no pinta nada visible (transparente) y hace polling cada 5 s hasta tener datos.
  - `unavailable` → mantiene los últimos datos pintados si los hay; si nunca hubo, no pinta nada.
  - `disabled` (widget pausado) → no pinta nada; polling cada 300 s (para reaparecer al reactivarlo).
- **AC-005-05** Errores de red / 5xx en polling → conserva lo pintado, backoff exponencial (30 s → 60 s → 120 s → máx 300 s), y vuelve al intervalo normal al primer éxito.
- **AC-005-06** Token inexistente o regenerado → `render.show` 404 con HTML transparente mínimo (sin bundle); `render.data` 404 `ErrorData{code: WIDGET_NOT_FOUND}` y el cliente deja de hacer polling y borra el contenido.
- **AC-005-07** Fondo: si `config.transparentBackground`, `html, body { background: transparent }` y el contenedor sin fondo; si no, el contenedor usa `colors.background` (el `body` sigue transparente para que solo el widget tenga fondo).
- **AC-005-08** Respuesta pública sin `user_id`, `puuid`, email, ids internos ni `widget.id` (C-SEC-3). Test que inspecciona el JSON/HTML.
- **AC-005-09** Cada request a `render.data` actualiza `widgets.last_viewed_at` como máximo una vez cada 60 s (throttle en Redis), lo que activa el TTL de 60 s de 003.
- **AC-005-10** *Given* el dueño en `widgets.edit`, *When* pulsa "Regenerar URL" y confirma ("La URL actual dejará de funcionar en OBS"), *Then* POST `widgets.token.regenerate` asigna un token nuevo; el viejo responde 404 de inmediato; flash "Nueva URL generada" y la UI muestra la nueva `publicUrl`.
- **AC-005-11** Cabeceras de seguridad de `render.show`:
  `Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' https://ddragon.leagueoflegends.com https://raw.communitydragon.org; font-src 'self'; connect-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors *`
  `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`. Sin cookies (`Set-Cookie` ausente).
- **AC-005-12** El bundle `render` pesa < 60 KB gz (objetivo ≤ 20 KB, D-05); CI falla si se excede (size-limit).
- **AC-005-13** Funciona en el Browser Source de OBS (CEF/Chromium) y Streamlabs; sin APIs que CEF no soporte. Prueba manual documentada + Playwright en Chromium.
- **AC-005-14** El widget ajusta su tamaño al contenido (sin scrollbars, `overflow: hidden`), alineado según `config.align` dentro del viewport.
- **AC-005-16** *(CR-008)* Cada `brand.everySeconds` (alineado al reloj; 300 por defecto) el widget da media vuelta, muestra `brand.name · brand.host` durante `brand.showSeconds` (3 por defecto) y regresa. La cara de atrás copia el tamaño, la fuente y los colores del widget (plantillas) o es una pastilla neutra arriba a la izquierda (código, fuera del iframe). No gira si no hay nada en pantalla; con `prefers-reduced-motion` hace un fundido. No se puede apagar. No aparece en la preview del editor ni en la landing.
- **AC-005-15** Rate limit `render` (30/min por IP+token) → 429 `ErrorData{RATE_LIMITED}`; el cliente lo trata como error de red (backoff).

## Reglas de negocio
- **BR-005-1** El dominio render no tiene sesión, CSRF ni Inertia (D-10).
- **BR-005-2** El intervalo lo decide el servidor (30–60 s; default 45 s).
- **BR-005-3** Regenerar token no cambia `widget.id` ni la config.

## Casos borde y errores
- OBS deja la fuente cargada días → el polling sigue; si `templateVersion` cambia en una respuesta, el cliente hace `location.reload()` para cargar el bundle nuevo (cache-busting tras deploy).
- Deploy que cambia el hash del bundle → misma lógica: `render.data` incluye `templateVersion`; adicionalmente el HTML de `show` siempre referencia el manifest actual.
- Imágenes de Data Dragon que fallan → se oculta el `<img>` (onerror) sin romper el layout.
- Reloj del cliente desfasado → usar `serverTime` para cualquier tiempo relativo.
- Muchos viewers de la misma URL (el streamer comparte el link) → rate limit por IP+token, y la caché es por puuid.

## Fuera de alcance
Widget custom en iframe sandbox (009, Fase 2), WebSockets/SSE, animaciones de cambio de LP (candidato Fase 2), embed en sitios de terceros con tamaño responsive.

## Dependencias
- 003 (`StatsReader`), 004 (templates compartidos, widgets, presenter de URL).
- Contrato: `WidgetRenderData`, `ErrorData`, `WidgetStatus`.
- Rutas: `render.show`, `render.data`, `widgets.token.regenerate`.
- Infra: DNS/cert para `render.[dominio]`; en local `render.lolelo.test` (Laragon/hosts).

## Preguntas abiertas
- **Q-005-1** ¿Dominio definitivo? Necesario para cookies, CSP y Google OAuth. **→ Pendiente de producto (no bloquea la implementación).**
- **Q-005-2** ¿Permitimos `?preview=1`/parámetros en la URL (p. ej. forzar fondo oscuro para probar en navegador)? *Propuesta: `?bg=checker` solo visual, sin afectar datos.* **→ Resuelta 2026-11-16: se acepta la propuesta.**
