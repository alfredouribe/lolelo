# CR-004 — Contrato para el modo código (007, 008, 009)

- **Autor:** orquestador
- **Fecha:** 2026-12-21
- **Feature(s) afectada(s):** 004-widgets-templates, 005-public-render, 007-custom-code-editor, 008-template-engine, 009-sanitization-sandbox
- **Estado:** **aprobado (2026-12-21)**, aplicado como contrato **v0.3.0** (minor: todo es aditivo; nada existente cambia de significado)

## Motivo
Las specs 007–009 (en revisión) necesitan: un interruptor global del modo código, guardar código, pedir la preview al servidor, listar y abrir versiones, documentar variables/filtros para el autocompletado y entregar el HTML custom al render.

## Cambio propuesto

### Modelo de datos
| Tabla | Cambio |
|---|---|
| `widgets` | **+** `compiled_css` text null (sanitizado y con selectores prefijados); **+** `compiled_ast` json null (AST de 008 para no re-parsear); **+** `code_revision` int unsigned default 0 (sube en cada guardado que cambia el código; es la `templateVersion` de un widget custom). `custom_html`, `custom_css`, `compiled_html` ya existían. |
| `widget_code_revisions` (nueva) | `id` bigint PK · `widget_id` uuid FK cascade · `custom_html` text · `custom_css` text · `size_bytes` int · `created_at`. Índice `(widget_id, created_at)`. Máx. 20 por widget (BR de 007). |

### Rutas (dominio principal, auth)
| Método | URI | Nombre | Respuesta | Request |
|---|---|---|---|---|
| POST | `/widgets/preview` | `widgets.preview` | JSON `CustomPreviewData` | `CustomPreviewRequestData` |
| GET | `/widgets/{widget}/revisions/{revision}` | `widgets.revisions.show` | JSON `CodeRevisionData` | — |

Disponibles para todo usuario autenticado. Con el interruptor global apagado (`CUSTOM_CODE_ENABLED=false`): 503 `CUSTOM_CODE_DISABLED`. Rate limit nuevo `widgets-preview`: 60/min por usuario.

### DTOs
```ts
// cambiados (solo campos nuevos)
WidgetDetailData    + mode: WidgetMode; customHtml: string|null; customCss: string|null; codeRevision: number
WidgetSummaryData   + mode: WidgetMode
WidgetFormPageData  + customCodeEnabled: boolean; starters: CodeStarterData[]; revisions: CodeRevisionSummaryData[];
                      templateVariables: TemplateVariableDocData[]; templateFilters: TemplateFilterDocData[]
WidgetUpsertData    + mode: WidgetMode;                       // default 'template' (compatibilidad)
                      templateSlug: requerido solo si mode = 'template'
                      customHtml, customCss: string ≤ 50 KB, requeridos si mode = 'custom'
                      // 422 con diagnósticos: errors.customHtml / errors.customCss = mensajes "L12:C5 …"
WidgetRenderData    + customHtml: string|null   // body ya renderizado y re-sanitizado (009)
                      customCss: string|null    // solo en render.show; null en render.data
                      customHash: string|null   // sha1 de customHtml; el cliente solo cambia el iframe si difiere
                      // templateSlug = null y templateVersion = code_revision cuando mode = 'custom'

// nuevos
type WidgetMode = 'template' | 'custom'
CustomPreviewRequestData { html: string; css: string; locale: Locale; source: 'sample' | 'player';
                           sample?: 'ranked' | 'apex' | 'unranked' | 'losing';   // si source = 'sample'
                           gameName?, tagLine?, platform?, queue?: Queue }        // si source = 'player'
CustomPreviewData        { html: string|null; css: string|null; diagnostics: CodeDiagnosticData[];
                           variables: WidgetVariablesData }   // para el hover del editor
CodeDiagnosticData       { severity: 'error'|'warning'; source: 'html'|'css'; line: number; column: number;
                           code: string; message: string }
CodeStarterData          { slug: TemplateSlug; name: string; html: string; css: string }
CodeRevisionSummaryData  { id: number; createdAt: string; sizeBytes: number }
CodeRevisionData         { id: number; createdAt: string; html: string; css: string }
TemplateVariableDocData  { name: string; type: 'string'|'number'|'boolean'|'url'|'datetime'; nullable: boolean;
                           description: string; example: string }
TemplateFilterDocData    { name: string; signature: string; description: string; example: string }
```

### `ErrorCode`
**+** `CUSTOM_CODE_DISABLED` (503, interruptor global apagado), `TEMPLATE_INVALID` (422, preview con errores de compilación).

### Render (005)
- CSP de `render.show` para widgets custom: ver AC-009-14 (se fija tras el spike S-1).
- `/fonts/*` con `Access-Control-Allow-Origin: *` (el iframe sandbox tiene origen opaco).

### Stubs
- `customCodeEnabled = true` en las páginas del editor; `widgets.preview` devuelve el starter `card` renderizado con datos de ejemplo; un widget custom de ejemplo en `WidgetFixtures`.

## Impacto
- Backend: migraciones, motor (008), sanitizador (009), acciones de guardado/preview/revisiones, interruptor `features.custom_code`, presenter de render.
- Frontend: modo Código en `WidgetEditor` (CodeMirror 6 diferido), `CustomFrame` con doble buffer en el bundle `render`.
- Tipo de cambio SemVer: **minor** (0.2.0 → 0.3.0). Clientes actuales no se rompen: `mode` tiene default `template` y los campos nuevos son opcionales o null.
- ¿Rompe fixtures/stubs? No; se agregan campos.

## Alternativas consideradas
- Motor duplicado PHP + TS con casos dorados: preview sin red, pero doble implementación y riesgo de divergencia. Descartado por el dueño (2026-12-21).
- Mandar el AST al render y sustituir en el cliente: menos carga en servidor, pero vuelve a necesitar el motor en TS. Descartado.
- Monaco: 2–3 MB. Descartado por el dueño a favor de CodeMirror 6.

## Resolución (la llena el orquestador)
Aprobado por el dueño del producto el 2026-12-21 junto con las specs 007, 008 y 009 (acceso para todos, con interruptor global). Aplicado a `contract.md`, `data-model.md` y `CHANGELOG.md` (v0.3.0).
