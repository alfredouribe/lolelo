# 007 — Tareas

## [SHARED]
- [x] Aplicar CR-004 (contrato v0.3.0): DTOs, `ErrorCode`, rutas, limiter `widgets-preview`, stubs y fixtures (widget custom de ejemplo). *(orquestador)*
- [x] 4 starters en HTML/CSS del motor que imiten `compact-line`, `card`, `badge-only`, `vertical` (`resources/templates/starters/`). *(orquestador)* — AC-007-09

## [BE]
- [x] Migraciones CR-004: `widgets.compiled_css|compiled_ast|code_revision`, tabla `widget_code_revisions`. — data-model
- [x] Interruptor `features.custom_code` (`CUSTOM_CODE_ENABLED`): 503 en guardar/preview, render custom → `disabled`, `customCodeEnabled` en props. — AC-007-02
- [x] `WidgetUpsertData` con `mode`: guardar custom vía `CompileCustomCode` (009); 422 con diagnósticos; 503 con el interruptor apagado; `code_revision++`. — AC-007-10, AC-007-02
- [x] Revisiones: crear al cambiar el código, podar a 20, `widgets.revisions.show` con `WidgetPolicy`. — AC-007-13/14
- [x] `widgets.preview` (sample / player) + limiter. — AC-007-07/08, BR-007-4
- [x] `WidgetFormPageData` con `starters`, `revisions`, `templateVariables`, `templateFilters`; `WidgetSummaryData.mode`. — AC-007-05/09/14/16
- [x] Tests Pest de todos los ACs (interruptor, 503, 422, warnings, revisiones, preview, render custom).

## [FE]
- [x] Selector Plantilla | Código (beta) en `WidgetEditor`, conservando el código al alternar. — AC-007-03
- [x] `CodeEditor` con CodeMirror 6 diferido (`import()`), pestañas HTML/CSS, tema oscuro, accesibilidad de `Tab`; size-limit del chunk de 004. — AC-007-04
- [x] Autocompletado y hover de variables/filtros/bloques. — AC-007-05
- [x] Diagnósticos en línea + lista clicable. — AC-007-06
- [x] `CodePreview`: debounce 400 ms, `iframe sandbox srcdoc` (misma función que `CustomFrame`), presets de tamaño, "Desactualizada", fuente Ejemplo / Mi jugador. — AC-007-07/08
- [x] Menú de starters con confirmación. — AC-007-09
- [x] Contador de tamaño, cambios sin guardar y aviso al salir. — AC-007-11/12
- [x] Panel Versiones (ver → cargar sin guardar). — AC-007-14
- [x] Etiqueta "Código" en `WidgetCard`; etiqueta "Beta" en el selector; solo lectura con el interruptor apagado. — AC-007-16, AC-007-01/02
- [x] i18n es/en de todo lo anterior.
- [x] Vitest + Playwright (stub): crear widget custom desde un starter, error en línea, guardar con warning, restaurar versión.

## Notas de implementación (2026-12-21, rama `feat/007-code-editor`)
Desviaciones respecto del texto de la spec/plan, todas sin cambio de contrato:
- **Interruptor:** la clave es `custom_code.enabled` (`config/custom_code.php`, env `CUSTOM_CODE_ENABLED`), creada en 009; no `features.custom_code`. Mismo comportamiento.
- **Guardar con el interruptor apagado:** responde como error de formulario (`errors.widget`, redirect de Inertia) en lugar de un 503 JSON, porque el guardado es una visita de Inertia (un 503 abriría la ventana de error). `widgets.preview` sí responde 503 `CUSTOM_CODE_DISABLED`.
- **Sin middleware `EnsureCustomCodeEnabled`:** el chequeo vive en `SaveCustomCode::compile()` y en `WidgetPreviewController`.
- **`customCss` puede ir vacío** (solo `customHtml` es obligatorio en modo custom). `templateSlug` es `RequiredUnless(mode, custom)`: sin `mode` se sigue exigiendo, como antes.
- **422 por campo:** Inertia muestra un solo mensaje por campo, así que los errores van unidos con `\n` en `customHtml`/`customCss`, cada línea `L{línea}:C{col} mensaje`; el editor los separa (`parseFieldError`).
- **Preview "Mi jugador" sin datos en caché:** responde con el ejemplo "con rango" (no encola sync).
- **Todo el modo código es diferido** (`lazy(CodeWorkspace)`), no solo `CodeEditor`: chunk de 004 = 8,1 KB gz (límite 10 KB), chunk del editor de código = 201 KB gz (límite 250 KB), ambos en `size-limit`.
- **Stubs:** `/widgets/{id}/edit?mode=custom` abre un widget custom de ejemplo; guardar en modo custom compila de verdad (errores y avisos reales); `widgets.preview` usa siempre un jugador de ejemplo.
- **AC-007-15 (pintar en OBS):** el backend ya entrega `customHtml`/`customCss`/`customHash` en `render.data`, pero el bundle del render todavía no los pinta: eso es el `CustomFrame` de 009 (tras el spike S-1). Hasta entonces un widget custom se ve vacío en OBS. `buildSrcdoc` (`resources/js/render/custom/document.ts`) ya está y lo usa la preview del editor.
- **CR-005 (2026-12-21):** 4 starters más (`neon`, `esports`, `glass`, `split`) — AC-007-09 ahora pide 8. Compilan con 0 diagnósticos; el sanitizador conserva `clip-path` y `mask`.
- **CR-006 (2026-12-21):** 6 starters más (`clockwork`, `abyss`, `stripes`, `forge`, `circuit`, `spectral`), 0 diagnósticos; el sanitizador conserva `clip-path`, `mask` y `filter`.
- **E2E:** en paralelo, algunos specs viejos fallan al azar contra `php artisan serve` (un solo hilo); con `--workers=1` pasan los 15.
