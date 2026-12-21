# 007 — Plan técnico

## Backend
- Migraciones de CR-004. Modelo `WidgetCodeRevision` (`belongsTo Widget`, sin `updated_at`).
- `config/features.php` → `custom_code` (`env('CUSTOM_CODE_ENABLED', true)`); middleware `EnsureCustomCodeEnabled` (503 `CUSTOM_CODE_DISABLED`) en guardado custom y `widgets.preview`; `WidgetRenderer` devuelve `disabled` para widgets custom si está apagado.
- `WidgetUpsertRequest`: reglas condicionales por `mode`; en custom llama `CompileCustomCode` (009) y traduce `TemplateSyntaxException` a errores por campo (`customHtml`/`customCss`, mensaje `L{line}:C{col} {message}`); warnings → flash.
- `App\Actions\Widgets\SaveCustomCode`: en transacción guarda original + compilado, `code_revision++`, crea revisión si cambió, poda a 20, invalida la caché del render (token).
- `WidgetPreviewController` (`widgets.preview`): sample → `VariablesFixtures`; player → misma resolución que `players.lookup` + `StatsReader` (sin encolar sync). Devuelve `CustomPreviewData` (también con errores: 200 con `diagnostics` y `html: null`; 422 solo para validación de request).
- `WidgetRevisionController@show` con `WidgetPolicy` + revisión del widget.
- `CodeStarters`: lee `resources/templates/starters/{slug}.html|css`; test que verifica que los 4 compilan sin errores ni warnings.

## Frontend
```
resources/js/Components/widgets/code/
  DesignModeSwitch.tsx   # Plantilla | Código (beta)
  CodeWorkspace.tsx      # layout: editor + preview + diagnósticos + versiones; carga CodeEditor con lazy()
  CodeEditor.tsx         # CodeMirror 6: @codemirror/lang-html, lang-css, autocomplete, lint, search; tema propio
  completions.ts         # fuente de autocompletado desde templateVariables/templateFilters (pura, testeable)
  CodePreview.tsx        # debounce 400 ms, fetch JSON con XSRF (como lib/tryPreview.ts), iframe sandbox con buildSrcdoc (009)
  DiagnosticsList.tsx
  RevisionsPanel.tsx
  StarterMenu.tsx
```
- Dependencias nuevas (solo en el chunk diferido): `@codemirror/state`, `view`, `commands`, `language`, `lang-html`, `lang-css`, `autocomplete`, `lint`, `search`. Objetivo ≤ 250 KB gz para el chunk del editor de código.
- `WidgetEditor` recibe `mode` en su estado de formulario; en modo custom oculta template/colores/campos y muestra `CodeWorkspace`; `config.locale` queda visible.
- `beforeunload` + `router.on('before')` de Inertia para cambios sin guardar.

## Tests
- Pest: interruptor (apagado → 503 en guardar/preview, render `disabled`, `customCodeEnabled` false en props; plantillas intactas), 422 con posiciones, guardado con warnings, revisiones (crear, no duplicar si no cambia, podar a 20, ajena → 404), preview sample/player, starters compilan limpios, render custom.
- Vitest: `completions`, `DesignModeSwitch` conserva el código, `CodePreview` (debounce, "Desactualizada", 429), `RevisionsPanel`.
- Playwright (stub): crear widget custom desde starter `card` → editar → error en línea → corregir → guardar con warning → restaurar versión.
