# 008 — Plan técnico

## Ubicación
```
app/TemplateEngine/
  Lexer.php            # texto → tokens: Text, Open "{{", Close "}}", con línea/columna
  Parser.php           # tokens → AST (Text, Output{var, filters[]}, If{var, negate, then, else}, Comment)
  ContextAnalyzer.php  # recorre el HTML del template con los marcadores como texto y marca el contexto de cada uno:
                       #   text | attr(name, tag, whole-value?) | inside-tag  → aplica AC-008-04/05
  Validator.php        # lista blanca de variables/derivadas, filtros, aridad, profundidad, tamaño, sugerencias (levenshtein ≤ 2)
  Renderer.php         # AST + Variables + Locale + serverTime → string; escape por contexto (htmlspecialchars ENT_QUOTES|ENT_SUBSTITUTE)
  Filters.php          # mapa nombre → callable(valor, args, ctx); i18n con trans()
  Variables.php        # WidgetVariablesData → mapa plano + derivadas (is_ranked, has_division, streak_win, streak_loss, has_session)
  Docs.php             # TemplateVariableDocData[] / TemplateFilterDocData[] desde Variables + Filters (una sola fuente)
  CompiledTemplate.php # AST serializable (json) + versión del formato del AST
  Diagnostic.php       # → CodeDiagnosticData
  Exceptions/TemplateSyntaxException.php  # agrega Diagnostic[]
```
- Sin dependencias externas. Tokens `{{ … }}` reconocidos con un escáner de caracteres (no regex global) para dar posiciones exactas.
- `ContextAnalyzer`: se apoya en `Dom\HTMLDocument` (PHP 8.4) **o**, en 8.3, en `masterminds/html5` para parsear el template con los marcadores sustituidos por centinelas únicos (`\u{E000}n\u{E001}`), y luego ubica cada centinela (nodo de texto, valor de atributo completo/parcial, nombre de atributo/etiqueta → error).
- El AST guardado en `widgets.compiled_ast` lleva `format: 1`; si el formato cambia, un comando recompila todos los widgets custom.

## Casos dorados
`tests/Fixtures/template-engine/NNN-nombre.json`:
```json
{ "template": "<b>{{ lp | default:\"–\" }}</b>", "variables": "ranked", "locale": "es",
  "serverTime": "2026-11-15T18:35:00Z", "html": "<b>57</b>" }
{ "template": "{{ lpp }}", "errors": [{ "code": "UNKNOWN_VARIABLE", "line": 1, "column": 4 }] }
```
`variables` referencia `VariablesFixtures::{ranked, master, unranked, losingStreak}`. Un test Pest con `dataset` recorre la carpeta.

## Tests
- Pest: dorados; unitarios por filtro (es/en, null, negativos); errores con posición; escape (payloads en `summoner_name`); profundidad; 50 KB; benchmark marcado `@group perf` (CI lo corre con tolerancia).
