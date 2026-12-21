# 008 — Tareas

> Orden sugerido: 008 → 009 → 007. El motor no depende de nada nuevo y desbloquea a los otros dos.

## [SHARED]
- [x] Aplicar CR-004 al contrato (DTOs `TemplateVariableDocData`, `TemplateFilterDocData`, `CodeDiagnosticData`; enums `WidgetMode`, `DiagnosticSeverity`, `CodeSource`, `TemplateVariableType`; `ErrorCode`) y regenerar `types/generated.ts`. *(orquestador)*
- [x] Suite de casos dorados `tests/Fixtures/template-engine/*.json` (**125**: variables, filtros, bloques, escapes/atributos, errores con línea/columna). *(orquestador)* — AC-008-07

## [BE]
- [x] `Scanner` (lexer + tokenizador HTML de contexto) + `Parser` → AST con posiciones (línea/columna). — AC-008-01/02
- [x] Validación: lista blanca de variables (+ derivadas), filtros y argumentos, profundidad ≤ 3, tamaño ≤ 50 KB, sugerencias por distancia de edición. — AC-008-02/09
- [x] Contexto HTML de cada marcador: bloques solo en texto, variables en atributos según AC-008-05; CSS sin `{{`. — AC-008-04/05/06
- [x] `Renderer` (AST + variables + locale + serverTime → HTML) con escape por contexto. — AC-008-01/03/09
- [x] Filtros `upper, lower, default, number, percent, signed, abs, time_ago` con i18n es/en. — tabla de filtros
- [x] Serialización del AST (`compiled_ast`) y benchmark en CI (compilar 50 KB < 50 ms; render < 2 ms). — AC-008-08
- [x] `Docs` (variables y filtros documentados, es/en) → props del editor. — AC-008-10
- [x] Tests Pest: casos dorados + `EngineTest` (lista blanca sincronizada con el DTO, traducciones es/en completas, mensajes, CSS, límites, AST, determinismo, rendimiento `@group perf`).

## Notas de implementación (2026-12-21)
- **Sin dependencias:** el `Scanner` es a la vez lexer de `{{ }}` y un tokenizador HTML mínimo (estados texto / etiqueta / atributo / valor con o sin comillas / comentario / texto crudo). Avanza por bytes con `strcspn` (todos los delimitadores son ASCII, seguro con UTF-8) y calcula línea/columna (en caracteres) solo en cada marcador. No hizo falta `masterminds/html5` (el plan lo mencionaba como opción).
- **Hueco encontrado al escribir los casos dorados:** `<{{ summoner_name }}>` caía en contexto de texto y un nombre como `img src=x onerror=…` formaba una etiqueta (el escape no toca espacios ni `=`). Ahora `<{{` y `</{{` son nombre de etiqueta → error.
- **Rendimiento** (PHP 8.3 Windows sin opcache, template de 50 KB de bloques repetidos): compilar p50 ≈ 22 ms / p95 ≈ 28 ms; render p50 ≈ 1 ms / p95 ≈ 2,3 ms. El AST lleva una clave por expresión (`k`) para calcular una sola vez las expresiones repetidas en un render; `time_ago` usa `strtotime` y memoriza las frases traducidas. El test `@group perf` exige medianas < 1,5× el objetivo.
- **Config:** `config/custom_code.php` (interruptor `CUSTOM_CODE_ENABLED`, hosts de imágenes, límites) — lo usarán también 009 y 007.
