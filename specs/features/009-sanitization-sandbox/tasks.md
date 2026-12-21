# 009 — Tareas

> Orden: backend primero (no depende de OBS) → spike S-1 en OBS → render (`CustomFrame`), CSP y E2E.

## [SHARED]
- [x] **S-1 Spike en OBS real** (antes de implementar el render): `iframe sandbox` + `srcdoc` dentro de `render.show`; confirmar (a) si el `srcdoc` hereda la CSP del padre y qué `style-src` hace falta, (b) fuentes desde el iframe de origen opaco con CORS, (c) parpadeo del doble buffer al cambiar `srcdoc` cada 45 s, (d) fondo transparente. Resultado documentado en `docs/obs-checklist.md` y, si cambia algo, en esta spec. *(orquestador + dueño en OBS)* — AC-009-12/13/14, Q-009-2
- [x] Corpus de payloads `tests/Fixtures/xss/*.txt` (**257**: 124 OWASP/HTML, 35 mXSS, 30 SVG/MathML, 68 CSS ofuscado). *(orquestador)* — AC-009-15

## [BE]
- [x] Instalar `symfony/html-sanitizer` (^7.4) y `sabberworm/php-css-parser` (^9.5); `HtmlPolicy` con la lista blanca (etiquetas, atributos, SVG). — AC-009-01
- [x] Política de URLs (`src`, `url()`): hosts de Riot, `data:image` raster ≤ 32 KB, marcadores de 008. — AC-009-02
- [x] Warnings con línea/columna por cada elemento o atributo eliminado. — AC-009-04
- [x] `CssSanitizer`: at-rules permitidas, valores prohibidos, fuentes, prefijo `#w`, límites. — AC-009-05..09
- [x] `CompileCustomCode` (008 → sanitizar → `compiled_html`/`compiled_css`/`compiled_ast`). — AC-009-10
- [x] Re-sanitización del resultado en `render.data` con caché Redis por `(widget, code_revision, hash del HTML renderizado)`; test de p95 < 50 ms con caché caliente. — AC-009-11
- [x] `WidgetRenderData` custom (`customHtml`, `customCss`, `customHash`, `templateVersion = code_revision`). — AC-007-15
- [x] CSP de `render.show` para custom + CORS en `/fonts` (según S-1). — AC-009-14
- [x] Suite de payloads + fuzzing del CSS en CI. — AC-009-15

## [FE]
- [x] `CustomFrame` en el bundle `render`: `iframe sandbox` sin permisos, `srcdoc` armado según AC-009-12, doble buffer por `customHash`; size-limit sigue < 60 KB. — AC-009-12/13
- [x] Vitest de `CustomFrame` (no cambia si el hash es igual; intercambia al `load`).
- [x] Playwright: widget custom con payloads conocidos → nada se ejecuta, sin requests a hosts no permitidos. — AC-009-16

## Notas de implementación (2026-12-21, backend)
- **Código:** `app/CustomCode/` — `HtmlPolicy`, `AttributeValueSanitizer`, `UrlPolicy`, `CssSanitizer` (+ `SanitizedCss`), `Sentinels`, `SanitizeReport`, `SourcePosition`, `CompileCustomCode` (+ `CompiledCustomCode`), `CustomRenderCache`. Migración `2026_12_21_000001` (`compiled_css`, `compiled_ast`, `code_revision`; la tabla `widget_code_revisions` queda para 007). `WidgetFactory::custom()` compila como lo haría un guardado.
- **Elementos fuera de la lista:** los de AC-009-01 "con todo su contenido" se eliminan enteros, y la lista en código es más larga (también `option, area, map, title, head, audio, video, source, track, picture, canvas, dialog, xmp, plaintext, noembed, noframes` y en SVG `image, filter, mask, clipPath, pattern, marker, symbol, textPath, feImage`). Cualquier otra etiqueta desconocida (p. ej. `<article>`) se quita **conservando su contenido**, que se sanitiza igual; el editor lo avisa (`REMOVED_TAG`).
- **`aria-*` / `data-*`:** `symfony/html-sanitizer` no tiene comodines; se permiten uno a uno los nombres presentes en la entrada (`^(aria|data)-[a-z0-9_.-]{1,50}$`).
- **`data:image/svg+xml`:** la política de URLs propia de Symfony lo deja pasar; por eso `src` pasa además por `UrlPolicy` (`AttributeValueSanitizer`). En SVG, un valor con `url(` solo puede apuntar dentro del documento (`url(#id)`).
- **Salida en minúsculas:** el sanitizador escribe `viewbox`, `lineargradient`; el parser HTML del navegador restaura las mayúsculas de SVG al leerlo (probado en el test de SVG).
- **Centinelas:** cada `{{ }}` se cambia por una palabra (`lv{nonce}x{n}x`) en texto y atributos, por un número en `style` (para que `width: {{ winrate }}%` siga siendo una declaración válida) y por una URL permitida en `src`. Tras sanitizar se restauran los marcadores y el motor compila el resultado. Un marcador que desaparece con su elemento → warning `REMOVED_MARKER`; un bloque (`{{#if}}`…) que desaparece → **error** `BLOCK_REMOVED` (el resto del bloque quedaría desemparejado).
- **Línea/columna de warnings:** el `Scanner` de 008 ahora también lista las etiquetas y atributos que ve (`elements`). `SanitizeReport` recorre esa lista sobre el HTML con centinelas, aplica las mismas reglas de `HtmlPolicy` y traduce cada posición al template original con el mapa de `Sentinels`. Solo explica: si alguna vez no coincidiera con el sanitizador, la salida sigue siendo la del sanitizador.
- **CSS:** el parser da la columna como desplazamiento absoluto tras el nombre de la propiedad; se convierte a la columna de inicio en su línea. `</` se escribe `<\/` para que nada pueda cerrar el `<style>` del documento del iframe. Los warnings de CSS de un atributo `style` se ubican en ese atributo.
- **Caché de la re-sanitización (AC-009-11):** la clave usa el hash del **HTML renderizado** en vez del de las variables: `time_ago` cambia el texto con el reloj aunque las variables no cambien. TTL 1 h.
- **Códigos nuevos** (es/en en `lang/*/template.php`): warnings `REMOVED_ELEMENT`, `REMOVED_TAG`, `REMOVED_ATTRIBUTE`, `REMOVED_URL`, `REMOVED_MARKER`, `CSS_REMOVED_AT_RULE`, `CSS_REMOVED_SELECTOR`, `CSS_REMOVED_DECLARATION`, `CSS_POSITION_FIXED`; errores `BLOCK_REMOVED`, `TOO_DEEP_DOM`, `CSS_INVALID`, `CSS_TOO_MANY_RULES`, `CSS_TOO_MANY_KEYFRAMES` (y `TOO_LARGE` de 008 también para el CSS).
- **Interruptor global:** con `CUSTOM_CODE_ENABLED=false` los widgets custom se sirven como `disabled`.
- **Tests:** `tests/Feature/CustomCode/` — `XssCorpusTest` (cada payload por las dos capas, verificado con un parser HTML5 y uno CSS independientes, más idempotencia contra mXSS; fuzzing CSS de 1 000 entradas con semilla fija), `SanitizerRulesTest` (50 casos de AC-009-01..10), `CustomRenderTest` (render.data/show, caché, interruptor, AST manipulado, p95 `@group perf`).
- **Rendimiento** (PHP 8.3 Windows sin opcache): guardar 47 KB de HTML + 44 KB de CSS ≈ 0,5 s (solo al guardar o en la preview; un widget típico de 2–5 KB tarda decenas de ms); re-sanitizar en frío 63 KB renderizados ≈ 70 ms (una vez por cambio de contenido); render.data caliente p95 < 50 ms.
- **PHP 8.4:** ahí Symfony cambia de parser (`masterminds/html5` → `Dom\HTMLDocument` nativo). Producción usa 8.3; antes de subir de versión hay que correr esta suite en 8.4.

## Notas del render custom (2026-12-21, rama `feat/009-custom-frame`)
- **S-1 en Chromium de escritorio (Playwright), hecho:** (a) el `srcdoc` **sí hereda** la CSP de la página: sin `style-src 'unsafe-inline'` los dos `<style>` del iframe se bloquean; `frame-src` **no** hace falta (el iframe `srcdoc` carga con `default-src 'none'`). (b) Las fuentes desde el iframe (origen `null`) necesitan CORS. (d) Fondo transparente OK. (c) Doble buffer probado (E2E); el parpadeo real se mira en OBS. **Pasada del dueño en OBS: OK (2026-12-21)**: estilos, fuentes, transparencia, sin parpadeo y recarga al guardar (`docs/obs-checklist.md`, sección "Widgets de código"). No hace falta la alternativa `render.frame` (Q-009-2).
- **CSP por widget:** `ShowWidgetController` marca la petición (`RenderSecurityHeaders::CUSTOM`) y solo entonces la política suma `'unsafe-inline'` en `style-src` e `img-src data:` (UrlPolicy permite imágenes raster `data:`). Los widgets de plantilla siguen con la CSP estricta de 005. La página padre no contiene contenido del usuario.
- **Fuentes (desviación de AC-009-14):** en vez de agregar CORS a `/fonts` (servido por el servidor web, fuera de Laravel, también con `php artisan serve`), el iframe las pide a `/frame-fonts/{file}` (`frame.fonts`, `FrameFontController`): solo los `.woff2` de `public/fonts`, `Access-Control-Allow-Origin: *`, caché inmutable, en cualquier host (render y la preview del editor). Funciona igual en local y en producción sin tocar nginx.
- **`CustomFrames`** (`resources/js/render/custom/frames.ts`): DOM plano, sin Preact; iframe `sandbox=""` a pantalla completa (`position: fixed; inset: 0`), nuevo hash → iframe oculto → intercambio en `load`; mismo hash no toca nada. Estilos por CSSOM (no atributo `style`), así no dependen de `'unsafe-inline'`. Si el widget pasa de plantilla a código (o al revés) la página se recarga.
- **Stubs:** `/w/{TOKEN}?custom=1` sirve el starter "Línea compacta" con payloads hostiles, compilado y sanitizado de verdad.
- **E2E con reloj falso:** `page.clock` de Playwright retiene el `load` de los iframes; el test de intercambio acorta el intervalo de sondeo en lugar de usar el reloj.
