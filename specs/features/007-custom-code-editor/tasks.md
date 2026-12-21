# 007 — Tareas

## [SHARED]
- [ ] Aplicar CR-004 (contrato v0.3.0): DTOs, `ErrorCode`, rutas, limiter `widgets-preview`, stubs y fixtures (widget custom de ejemplo). *(orquestador)*
- [ ] 4 starters en HTML/CSS del motor que imiten `compact-line`, `card`, `badge-only`, `vertical` (`resources/templates/starters/`). *(orquestador)* — AC-007-09

## [BE]
- [ ] Migraciones CR-004: `widgets.compiled_css|compiled_ast|code_revision`, tabla `widget_code_revisions`. — data-model
- [ ] Interruptor `features.custom_code` (`CUSTOM_CODE_ENABLED`): 503 en guardar/preview, render custom → `disabled`, `customCodeEnabled` en props. — AC-007-02
- [ ] `WidgetUpsertData` con `mode`: guardar custom vía `CompileCustomCode` (009); 422 con diagnósticos; 503 con el interruptor apagado; `code_revision++`. — AC-007-10, AC-007-02
- [ ] Revisiones: crear al cambiar el código, podar a 20, `widgets.revisions.show` con `WidgetPolicy`. — AC-007-13/14
- [ ] `widgets.preview` (sample / player) + limiter. — AC-007-07/08, BR-007-4
- [ ] `WidgetFormPageData` con `starters`, `revisions`, `templateVariables`, `templateFilters`; `WidgetSummaryData.mode`. — AC-007-05/09/14/16
- [ ] Tests Pest de todos los ACs (interruptor, 503, 422, warnings, revisiones, preview, render custom).

## [FE]
- [ ] Selector Plantilla | Código (beta) en `WidgetEditor`, conservando el código al alternar. — AC-007-03
- [ ] `CodeEditor` con CodeMirror 6 diferido (`import()`), pestañas HTML/CSS, tema oscuro, accesibilidad de `Tab`; size-limit del chunk de 004. — AC-007-04
- [ ] Autocompletado y hover de variables/filtros/bloques. — AC-007-05
- [ ] Diagnósticos en línea + lista clicable. — AC-007-06
- [ ] `CodePreview`: debounce 400 ms, `iframe sandbox srcdoc` (misma función que `CustomFrame`), presets de tamaño, "Desactualizada", fuente Ejemplo / Mi jugador. — AC-007-07/08
- [ ] Menú de starters con confirmación. — AC-007-09
- [ ] Contador de tamaño, cambios sin guardar y aviso al salir. — AC-007-11/12
- [ ] Panel Versiones (ver → cargar sin guardar). — AC-007-14
- [ ] Etiqueta "Código" en `WidgetCard`; etiqueta "Beta" en el selector; solo lectura con el interruptor apagado. — AC-007-16, AC-007-01/02
- [ ] i18n es/en de todo lo anterior.
- [ ] Vitest + Playwright (stub): crear widget custom desde un starter, error en línea, guardar con warning, restaurar versión.
