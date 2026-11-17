# 009 — Sanitización y sandbox (BORRADOR)

> Estado: **Borrador — no aprobado** · Fase 2 · **Bloqueante para liberar 007**

## Contexto y objetivo
El HTML/CSS de usuario es contenido no confiable que se muestra en OBS de terceros y potencialmente en la galería pública. Debe ser imposible ejecutar JS, exfiltrar datos o cargar recursos arbitrarios.

## Reglas (de §7 del brief, no negociables)
- **HTML** — sanitización en backend con lista blanca (propuesta: `symfony/html-sanitizer` o HTML Purifier):
  - Etiquetas permitidas: `div, span, p, img, strong, em, b, i, small, br, ul, ol, li, h1–h6, section, header, footer, figure, figcaption, svg` (subset: `svg, path, g, circle, rect, line, polyline, polygon, text`).
  - Prohibidas: `script, iframe, object, embed, form, input, button, link, meta, style` (el CSS va aparte), `base`, `a` (sin navegación desde OBS).
  - Atributos: `class, id, style` (pasa por el sanitizador de CSS), `src` (solo imágenes de dominios permitidos o `data:image/*`), `alt, width, height, aria-*, data-*` (sin `data-` con URLs).
  - Sin atributos `on*`, sin `javascript:`, sin `data:` salvo `data:image/(png|jpeg|gif|webp|svg+xml)`; SVG `data:` se sanitiza también.
- **CSS** — sanitizador propio sobre un parser real (no regex):
  - Bloquear `@import`, `@charset` externos, `expression()`, `behavior`, `-moz-binding`, `url()` fuera de la lista (CDN propio, `ddragon.leagueoflegends.com`, `raw.communitydragon.org`).
  - Permitir `@keyframes`, `@media`, `@font-face` solo con fuentes del CDN propio.
  - Tamaño máximo 50 KB; máximo N reglas (p. ej. 2000).
  - Prefijar todos los selectores con el contenedor del widget.
- **Render** — el contenido custom se pinta en `<iframe sandbox srcdoc="…">` **sin** `allow-scripts` ni `allow-same-origin`, dentro de `render.[dominio]`, con CSP propia (`default-src 'none'; img-src` lista; `style-src 'unsafe-inline'` solo dentro del iframe; `font-src` CDN propio).
- Se guardan el original (`custom_html`, `custom_css`) y el compilado (`compiled_html`); el render **solo** usa el compilado.
- Actualización de datos sin JS en el iframe: el padre (bundle render, confiable) recompila el template con nuevas variables y reemplaza `srcdoc`, o usa `postMessage` no aplicable sin scripts → **propuesta: reemplazo de `srcdoc` con doble buffer para evitar parpadeo**.

## Criterios de aceptación (borrador)
- Suite de payloads XSS (OWASP cheat sheet + mXSS conocidos + SVG) que el sanitizador neutraliza; corre en CI.
- Fuzzing básico del sanitizador CSS.
- Revisión de seguridad externa antes de habilitar la galería (Fase 3).

## Preguntas abiertas
- ¿Sanitizar también en el cliente para la preview (DOMPurify) o compilar siempre en backend? *Propuesta: preview en iframe sandbox igual; compilado del backend en cada guardado.*
- ¿El parpadeo de `srcdoc` es aceptable en OBS? Requiere prueba técnica (spike).
