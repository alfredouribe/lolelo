# 009 — Sanitización y sandbox

> Estado: **🚧 En implementación** — backend listo (2026-12-21), falta spike S-1 → render · Aprobada 2026-12-21, v0.3.0 · Fase 2 · **Bloqueante para publicar 007 en producción** · Dueños: BE (principal) + FE (render) · Depende de 005, 008 · Contrato: [CR-004](../../change-requests/CR-004-custom-code.md)

## Contexto y objetivo
El HTML/CSS de usuario es contenido no confiable que se muestra en el OBS de cualquiera que abra la URL (y en el futuro, en una galería pública). Debe ser imposible ejecutar JS, exfiltrar datos, cargar recursos arbitrarios o romper la página que lo contiene. Hay tres capas independientes; si falla una, las otras dos siguen protegiendo:

1. **Sanitización al guardar** (lista blanca) del template y del CSS.
2. **Re-sanitización del resultado** con valores ya sustituidos (defensa en profundidad, cacheada).
3. **Aislamiento en el render:** `<iframe sandbox>` sin scripts ni mismo origen, con CSP propia.

## Historias de usuario
- **US-009-1** Como streamer, quiero que mi diseño se vea igual en OBS que en la preview.
- **US-009-2** Como plataforma, necesito que ningún widget pueda ejecutar código ni rastrear a quien lo ve.
- **US-009-3** Como streamer, si algo de mi código se elimina, quiero saber qué y dónde.

## Criterios de aceptación

### HTML
- **AC-009-01** Sanitización en backend con `symfony/html-sanitizer` y lista blanca:
  - Etiquetas: `div, span, p, img, strong, em, b, i, small, br, hr, ul, ol, li, h1–h6, section, header, footer, figure, figcaption`, y SVG en línea: `svg, g, path, circle, ellipse, rect, line, polyline, polygon, text, tspan, defs, linearGradient, radialGradient, stop`.
  - Atributos globales: `class, id, title, style, aria-*, data-*`. En `img`: `src, alt, width, height, loading`. En SVG: los de presentación geométricos y de pintura (`viewBox, d, cx, cy, r, x, y, width, height, fill, stroke, stroke-width, transform, offset, stop-color, …`; lista exacta en el código, revisada en tests).
  - Se eliminan, con todo su contenido: `script, style, iframe, frame, object, embed, form, input, button, select, textarea, link, meta, base, a, template, slot, noscript, foreignObject, use, animate*, set`.
  - Se eliminan todos los `on*`, `href`, `xlink:href`, `srcset`, `formaction`, y cualquier atributo fuera de la lista.
- **AC-009-02** URLs en `src`: solo `https://ddragon.leagueoflegends.com/…`, `https://raw.communitydragon.org/…`, las variables `{{ icon_url }}` / `{{ emblem_url }}` (008) y `data:image/(png|jpeg|gif|webp);base64,…` ≤ 32 KB cada una. Sin `data:image/svg+xml` (vector de XSS en algunos contextos); el SVG va en línea, que sí se sanitiza.
- **AC-009-03** `style` en atributos: pasa por el sanitizador de CSS (AC-009-05/06) en modo declaraciones.
- **AC-009-04** Cada elemento o atributo eliminado produce un *warning* con línea, columna y mensaje legible ("Se eliminó `<script>` (línea 12): no se permite JavaScript"). Guardar con warnings **sí** se permite: se guarda el original y el compilado sin lo eliminado; el editor muestra los warnings (007).

### CSS
- **AC-009-05** Sanitizador propio sobre un parser real (`sabberworm/php-css-parser`), nunca regex. Se permiten reglas de estilo, `@media`, `@keyframes`, `@supports`. Se eliminan `@import`, `@font-face`, `@namespace`, `@charset`, `@page`, `@layer` y cualquier at-rule desconocida.
- **AC-009-06** Valores prohibidos (se elimina la declaración, con warning): `expression(`, `behavior`, `-moz-binding`, `javascript:`, `url()` fuera de la lista de AC-009-02, `image-set()` / `-webkit-image-set()` con URLs no permitidas, `position: fixed` (se convierte en `absolute`).
- **AC-009-07** Fuentes: solo las 5 familias self-hosted de los widgets (D-12: Inter, Montserrat, Poppins, Roboto Mono, Bebas Neue) más genéricas (`sans-serif`, `serif`, `monospace`, `system-ui`). Otras familias se conservan en el texto pero caen al genérico (no se cargan de fuera).
- **AC-009-08** Aislamiento de selectores: todo selector se prefija con `#w` (el contenedor del widget); `html`, `body` y `:root` se reescriben a `#w`. Selectores que no se pueden prefijar con seguridad → se eliminan con warning.
- **AC-009-09** Límites: CSS ≤ 50 KB, ≤ 2 000 reglas, ≤ 200 `@keyframes`. HTML ≤ 50 KB, profundidad DOM ≤ 32. Excederlos es **error** (no se guarda).

### Resultado y render
- **AC-009-10** Al guardar: el motor (008) compila; luego se sanitiza el template (con los marcadores de 008 intactos) y el CSS. Se guardan `custom_html`/`custom_css` (originales, para el editor) y `compiled_html`/`compiled_css` (sanitizados, AST de 008 incluido). El render **solo** usa lo compilado (C-SEC-5).
- **AC-009-11** Defensa en profundidad: el HTML final de `render.data` (ya con valores) se vuelve a pasar por el sanitizador HTML. El resultado se cachea en Redis por `(widget, code_revision, hash del HTML renderizado)` (no de las variables: `time_ago` cambia el texto con el reloj) para no sanitizar en cada poll; `render.data` sigue < 50 ms p95 (AC-005-03) con caché caliente.
- **AC-009-12** Render en OBS: el bundle `render` (confiable) pinta el widget custom en un `<iframe sandbox="" srcdoc="…">`, **sin** `allow-scripts` ni `allow-same-origin`, que ocupa todo el viewport del Browser Source (el streamer posiciona con su propio CSS; sin scripts no se puede medir el contenido). El `srcdoc` es: `<!doctype html>`, `<meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'; img-src https://ddragon.leagueoflegends.com https://raw.communitydragon.org data:; font-src {origen render}">`, el CSS compilado en `<style>`, las `@font-face` de las 5 familias apuntando al origen render, y `<div id="w">{html}</div>`. Fondo transparente.
- **AC-009-13** Actualización sin parpadeo: cuando `render.data` trae un `customHash` distinto, el bundle carga el nuevo `srcdoc` en un **segundo** iframe oculto y lo intercambia al dispararse `load` (doble buffer). Si el hash no cambió, no toca nada.
- **AC-009-14** CSP de `render.show` para widgets custom: la de AC-005-11 más `frame-src 'self'` y `style-src 'self' 'unsafe-inline'` **solo** si el spike (tarea S-1) confirma que el `srcdoc` la hereda; las fuentes de `/fonts` responden `Access-Control-Allow-Origin: *` (el iframe tiene origen opaco). La página padre nunca contiene contenido del usuario fuera del iframe.
- **AC-009-15** Suite de seguridad en CI: ≥ 150 payloads (OWASP XSS Filter Evasion, mXSS conocidos, SVG/MathML, CSS: `expression`, `url()` con escapes `\75\72\6c`, comentarios, `@import` ofuscado) que deben quedar neutralizados. Más un test de fuzzing del sanitizador CSS (entradas aleatorias: nunca excepción no controlada, nunca `url(` no permitida en la salida).
- **AC-009-16** Test E2E (Playwright, Chromium): un widget custom con payloads conocidos se renderiza sin ejecutar nada (`window.__pwned` sigue sin definir, sin requests a hosts no permitidos).

## Reglas de negocio
- **BR-009-1** Lista blanca siempre; ante la duda, se elimina.
- **BR-009-2** Cambios en las listas (ampliar etiquetas, dominios o propiedades) requieren CR y que la suite de AC-009-15 siga pasando.
- **BR-009-3** La galería pública (Fase 3) no se habilita sin revisión de seguridad externa.

## Casos borde y errores
- HTML mal formado (etiquetas sin cerrar) → el parser lo normaliza; el warning lo indica si cambió la estructura.
- Comentarios HTML condicionales (`<!--[if IE]>`) → se eliminan todos los comentarios.
- Entidades y mayúsculas para evadir (`<ScRiPt>`, `&#106;avascript:`) → cubiertas en la suite.
- CEF de OBS antiguo sin algún feature → el spike S-1 fija la versión mínima soportada (documentada en `docs/obs-checklist.md`).

## Fuera de alcance
Galería pública, imágenes subidas por usuarios, sanitización en el cliente (DOMPurify): la preview usa también el compilado del backend (007).

## Dependencias
- 005 (render, CSP, bundle), 008 (motor y marcadores), contrato [CR-004](../../change-requests/CR-004-custom-code.md).

## Preguntas abiertas
- **Q-009-1** ¿Sanitizar también en el cliente para la preview? **→ Resuelta 2026-12-21: no; el motor es solo backend, la preview pide el compilado.**
- **Q-009-2** ¿El cambio de `srcdoc` parpadea en OBS? **→ Resuelta 2026-12-21: no parpadea con el doble buffer (S-1 en OBS del dueño).** Antes: se decide con el spike S-1 (doble buffer); si parpadea aun así, la alternativa es servir el documento del iframe desde una ruta propia (`render.frame`) con su propia CSP.**
