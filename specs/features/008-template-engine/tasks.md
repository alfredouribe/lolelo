# 008 — Tareas

> Orden sugerido: 008 → 009 → 007. El motor no depende de nada nuevo y desbloquea a los otros dos.

## [SHARED]
- [ ] Aplicar CR-004 al contrato (DTOs `TemplateVariableDocData`, `TemplateFilterDocData`, `CodeDiagnosticData`) y regenerar `types/generated.ts`. *(orquestador)*
- [ ] Suite de casos dorados `tests/Fixtures/template-engine/*.json` (≥ 60: variables, filtros, bloques, escapes, errores con línea/columna). *(orquestador, antes del código)* — AC-008-07

## [BE]
- [ ] `TemplateLexer` + `TemplateParser` → AST con posiciones (línea/columna). — AC-008-01/02
- [ ] Validación: lista blanca de variables (+ derivadas), filtros y argumentos, profundidad ≤ 3, tamaño ≤ 50 KB, sugerencias por distancia de edición. — AC-008-02/09
- [ ] Contexto HTML de cada marcador: bloques solo en texto, variables en atributos según AC-008-05; CSS sin `{{`. — AC-008-04/05/06
- [ ] `TemplateRenderer` (AST + variables + locale + serverTime → HTML) con escape por contexto. — AC-008-01/03/09
- [ ] Filtros `upper, lower, default, number, percent, signed, abs, time_ago` con i18n es/en. — tabla de filtros
- [ ] Serialización del AST (`compiled_ast`) y benchmark en CI (compilar 50 KB < 50 ms; render < 2 ms). — AC-008-08
- [ ] `TemplateDocs` (variables y filtros documentados, es/en) → props del editor. — AC-008-10
- [ ] Tests Pest: casos dorados + unitarios por filtro y por error.
