# 009 — Plan técnico

## Backend
```
app/CustomCode/
  HtmlPolicy.php        # HtmlSanitizerConfig de symfony/html-sanitizer: allowElement(...) por etiqueta, atributos, URL policy
  UrlPolicy.php         # hosts de Riot, data:image raster ≤ 32 KB, centinelas de 008 (icon_url/emblem_url)
  CssSanitizer.php      # sabberworm/php-css-parser: recorre RuleSets/AtRules; prefija selectores con #w; elimina lo prohibido
  SanitizeReport.php    # warnings con línea/columna (se calculan diffeando el árbol de entrada vs salida por ruta de nodo)
  CompileCustomCode.php # acción: 008 compila → HtmlPolicy sobre el template con centinelas → CssSanitizer → CompileResult
  CustomRenderCache.php # render.data: Renderer(008) + re-sanitizar → Cache::remember("custom:{id}:{rev}:{sha1(vars)}", 1 h)
```
- **Por qué centinelas:** el sanitizador ve un HTML normal; los marcadores de 008 se sustituyen por centinelas de texto (que el sanitizador conserva) y por una URL centinela permitida en `src` (`https://ddragon.leagueoflegends.com/__lolelo_var_N__`); tras sanitizar se restauran los marcadores. Un marcador que el sanitizador eliminó (porque su atributo se fue) produce warning.
- **Línea/columna de warnings:** `symfony/html-sanitizer` no informa qué quitó; `SanitizeReport` compara el DOM antes/después (mismo parser HTML5) y ubica cada nodo/atributo perdido con las posiciones del parser de entrada.
- `WidgetRenderer` (005) delega en `CustomRenderCache` cuando `template_id` es null; `customCss` solo en `render.show`.
- `RenderSecurityHeaders`: rama custom con la CSP de AC-009-14 (valores finales tras el spike S-1). Ruta `/fonts/*`: CORS `*` vía middleware o reglas de Nginx (`deploy/nginx/common.conf`).

## Frontend (entry `render`)
```
resources/js/render/
  custom/document.ts   # buildSrcdoc(html, css, fontsOrigin): string  (AC-009-12) — compartido con la preview de 007
  custom/CustomFrame.tsx  # dos <iframe sandbox="">; carga el nuevo srcdoc en el oculto, swap en onLoad; compara customHash
  Widget.tsx           # templateSlug === null → <CustomFrame/>
```
- `document.ts` se importa también desde el dashboard (007) para que preview y OBS armen el mismo documento.
- Presupuesto: + ~1,5 KB gz al bundle render.

## Spike S-1 (antes de `CustomFrame`)
Página de prueba local en el dominio render con un widget custom fijo; en OBS (Windows) se mide: herencia de CSP en `srcdoc`, carga de fuentes, parpadeo del swap a 1 s de intervalo durante 5 min, transparencia. Resultado → `docs/obs-checklist.md` y ajuste de AC-009-14.

## Tests
- Pest: cada regla de AC-009-01..09 con casos mínimos; corpus `tests/Fixtures/xss/` (cada payload: la salida no contiene `<script`, `on\w+=`, `javascript:`, `url(` no permitida, ni hosts externos); fuzzing CSS con 1 000 entradas aleatorias semilla fija; caché de re-sanitización.
- Vitest: `buildSrcdoc` (CSP presente, `#w`, sin scripts); `CustomFrame` (sin cambio si hash igual; swap tras `load`).
- Playwright: widget custom de fixture con payloads → `window.__pwned` indefinido, sin requests externos (route interception).
