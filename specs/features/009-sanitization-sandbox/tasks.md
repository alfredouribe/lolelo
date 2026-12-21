# 009 — Tareas

## [SHARED]
- [ ] **S-1 Spike en OBS real** (antes de implementar el render): `iframe sandbox` + `srcdoc` dentro de `render.show`; confirmar (a) si el `srcdoc` hereda la CSP del padre y qué `style-src` hace falta, (b) fuentes desde el iframe de origen opaco con CORS, (c) parpadeo del doble buffer al cambiar `srcdoc` cada 45 s, (d) fondo transparente. Resultado documentado en `docs/obs-checklist.md` y, si cambia algo, en esta spec. *(orquestador + dueño en OBS)* — AC-009-12/13/14, Q-009-2
- [ ] Corpus de payloads `tests/Fixtures/xss/*.txt` (≥ 150: OWASP, mXSS, SVG/MathML, CSS ofuscado). *(orquestador)* — AC-009-15

## [BE]
- [ ] Instalar `symfony/html-sanitizer` y `sabberworm/php-css-parser`; `HtmlPolicy` con la lista blanca (etiquetas, atributos, SVG). — AC-009-01
- [ ] Política de URLs (`src`, `url()`): hosts de Riot, `data:image` raster ≤ 32 KB, marcadores de 008. — AC-009-02
- [ ] Warnings con línea/columna por cada elemento o atributo eliminado. — AC-009-04
- [ ] `CssSanitizer`: at-rules permitidas, valores prohibidos, fuentes, prefijo `#w`, límites. — AC-009-05..09
- [ ] `CompileCustomCode` (008 → sanitizar → `compiled_html`/`compiled_css`/`compiled_ast`). — AC-009-10
- [ ] Re-sanitización del resultado en `render.data` con caché Redis por `(widget, code_revision, hash variables)`; test de p95 < 50 ms con caché caliente. — AC-009-11
- [ ] `WidgetRenderData` custom (`customHtml`, `customCss`, `customHash`, `templateVersion = code_revision`). — AC-007-15
- [ ] CSP de `render.show` para custom + CORS en `/fonts` (según S-1). — AC-009-14
- [ ] Suite de payloads + fuzzing del CSS en CI. — AC-009-15

## [FE]
- [ ] `CustomFrame` en el bundle `render`: `iframe sandbox` sin permisos, `srcdoc` armado según AC-009-12, doble buffer por `customHash`; size-limit sigue < 60 KB. — AC-009-12/13
- [ ] Vitest de `CustomFrame` (no cambia si el hash es igual; intercambia al `load`).
- [ ] Playwright: widget custom con payloads conocidos → nada se ejecuta, sin requests a hosts no permitidos. — AC-009-16
