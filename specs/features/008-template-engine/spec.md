# 008 — Motor de templates

> Estado: **🚧 Implementada** (2026-12-21, rama `feat/008-template-engine`) · Aprobada v0.3.0 (2026-12-21) · Fase 2 · Dueños: BE (principal) + FE (documentación para autocompletado) · Depende de 003 · Contrato: [CR-004](../../change-requests/CR-004-custom-code.md)

## Contexto y objetivo
Motor de sustitución de variables con lista blanca, filtros simples y condicionales mínimos, **sin ejecución de JS** y **con una sola implementación, en PHP** (decisión del dueño, 2026-12-21). Lo usan:
- el guardado del editor (007): compila y valida el template, con errores por línea/columna;
- la preview del editor (007): `widgets.preview` devuelve el HTML ya renderizado;
- el render público (005/009): `render.data` devuelve el HTML ya renderizado con los datos actuales.

Como solo hay un motor, la preview y OBS no pueden verse distintos, y el bundle `render` no crece.

## Historias de usuario
- **US-008-1** Como streamer, quiero escribir `{{ lp }}` y que aparezcan mis LP reales.
- **US-008-2** Como streamer, quiero mostrar algo distinto si voy en racha o si no tengo rango.
- **US-008-3** Como streamer, quiero que un error en mi template me diga en qué línea está y qué pasa.

## Sintaxis

| Forma | Ejemplo | Notas |
|---|---|---|
| Variable | `{{ lp }}` | Espacios opcionales. Solo nombres de la lista blanca. |
| Filtros | `{{ winrate \| percent }}`, `{{ lp \| default:"0" }}` | Encadenables, de izquierda a derecha. Argumentos: un literal entre comillas dobles o un número. |
| Condicional | `{{#if streak_win}}…{{else}}…{{/if}}` | Solo *truthiness* de **una** variable. Sin operadores, comparaciones ni expresiones. |
| Negación | `{{#unless is_ranked}}…{{/unless}}` | Admite `{{else}}`. |
| Comentario | `{{! nota }}` | No llega al resultado. |

No existe salida "raw": **todo valor se escapa** según su contexto (texto o atributo).

### Variables (lista blanca)
Todas las claves de `WidgetVariablesData` (contract.md §003), más estos booleanos derivados:

| Derivada | Verdadera cuando |
|---|---|
| `is_ranked` | `tier` no es null |
| `has_division` | `division` no es null (no apex) |
| `streak_win` / `streak_loss` | `streak_type` es `win` / `loss` y `streak ≠ 0` |
| `has_session` | `session_wins` no es null (010) |

*Truthiness:* `null`, `false`, `0`, `""` → falso; todo lo demás, verdadero.

### Filtros (lista cerrada)

| Filtro | Entrada → salida | Ejemplo |
|---|---|---|
| `upper`, `lower` | texto | `{{ tier \| lower }}` → `platinum` |
| `default:"x"` | si el valor es null o `""`, devuelve `x` | `{{ lp \| default:"–" }}` |
| `number` | número con separador de miles según `config.locale` (en: coma; es: espacio fino no separable) | `1184` → `1,184` / `1 184` |
| `percent` / `percent:1` | número → `55%` / `55.0%` | `{{ winrate \| percent }}` |
| `signed` | número → `+24` / `−3` / `0` | `{{ session_lp_delta \| signed }}` |
| `abs` | valor absoluto | `{{ streak \| abs }}` |
| `time_ago` | fecha ISO → "hace 3 min" / "3 min ago", relativo a `serverTime` | `{{ updated_at \| time_ago }}` |

## Criterios de aceptación
- **AC-008-01** *Given* un template válido y `WidgetVariablesData`, *When* se renderiza, *Then* cada `{{ var | filtros }}` se reemplaza por su valor filtrado y escapado, y los bloques `#if`/`#unless` eligen su rama.
- **AC-008-02** Compilación con errores precisos, cada uno con `line`, `column` (1-based) y `code`:
  `UNKNOWN_VARIABLE` (con sugerencia "¿quisiste decir `lp`?" por distancia de edición ≤ 2), `UNKNOWN_FILTER`, `BAD_FILTER_ARGUMENT`, `UNCLOSED_BLOCK`, `UNEXPECTED_CLOSE`, `ELSE_OUTSIDE_BLOCK`, `TOO_DEEP` (anidamiento > 3), `BLOCK_IN_TAG` (ver AC-008-04), `VARIABLE_NOT_ALLOWED_HERE` (ver AC-008-05), `TOO_LARGE` (> 50 KB). *Aclaración de implementación:* también `FILTER_TYPE_MISMATCH` (filtro sobre un tipo que no acepta, p. ej. `{{ tier | percent }}`), `MISMATCHED_CLOSE`, `DUPLICATE_ELSE`, `UNCLOSED_TAG` (`{{` sin `}}`), `RAW_OUTPUT` (`{{{ }}}`) y `SYNTAX_ERROR` (expresiones o bloques desconocidos como `#each`). Un template con errores no se guarda.
- **AC-008-03** Escape: en texto, `& < > " '` → entidades; en atributos, ídem y nunca se puede cerrar la comilla. Un `summoner_name` como `"><img src=x onerror=alert(1)>` aparece literal en pantalla.
- **AC-008-04** Los bloques (`{{#if}}`, `{{else}}`, `{{/if}}`, `{{#unless}}`) solo pueden ir **entre** etiquetas (posición de texto), nunca dentro de una etiqueta ni de un atributo. Así el HTML del template es HTML válido antes de sustituir, y se puede sanitizar (009).
- **AC-008-05** Variables dentro de atributos, solo en estos casos:
  - `class`, `title`, `alt`, `aria-*`, `data-*`: cualquier variable, escapada.
  - `src` de `<img>`: solo `icon_url` o `emblem_url`, ocupando **todo** el valor (`src="{{ icon_url }}"`).
  - `style`: solo variables numéricas (`level, lp, wins, losses, games, winrate, streak, session_wins, session_losses, session_lp_delta`) con filtros numéricos.
  - Cualquier otro atributo (incluidos `href` y `on*`, que además elimina 009) → `VARIABLE_NOT_ALLOWED_HERE`.
  - Valores sin comillas (`class={{ x }}`), nombres de etiqueta (`<{{ x }}>`, `</{{ x }}>`), nombres de atributo, comentarios HTML y contenido de `script/style/textarea/title` → `VARIABLE_NOT_ALLOWED_HERE` (un valor con espacios podría crear atributos o etiquetas).
- **AC-008-06** El CSS **no** admite `{{ }}` (es estático; lo dinámico va con clases o `style`). Si aparece `{{`, error `VARIABLE_NOT_ALLOWED_HERE` con su línea en el CSS.
- **AC-008-07** Determinismo: el mismo template y las mismas variables (más `serverTime` para `time_ago`) producen exactamente el mismo HTML. Se verifica con la suite de casos dorados `tests/Fixtures/template-engine/*.json` (entrada, variables, salida esperada o errores esperados), mínimo 60 casos.
- **AC-008-08** Rendimiento: compilar un template de 50 KB < 50 ms; renderizar un template ya compilado < 2 ms (p95, máquina de CI). El resultado compilado (AST serializado) se guarda al guardar el widget, para no volver a parsear en cada request.
- **AC-008-09** Valores null sin `default` → cadena vacía (nunca la palabra `null`). Números en `style` sin valor → `0`.
- **AC-008-10** La documentación de variables y filtros (nombre, tipo, descripción, ejemplo en es/en) se genera desde el mismo código del motor y llega al editor como props (`templateVariables`, `templateFilters`, CR-004), para el autocompletado y el hover de 007.

## Reglas de negocio
- **BR-008-1** Sin JavaScript, sin acceso a nada fuera de `WidgetVariablesData`, sin bucles ni includes.
- **BR-008-2** Los templates de sistema siguen siendo componentes (D-04). Los "starters" de 007 son templates del motor escritos a mano que **imitan** a los de sistema; no los reemplazan.
- **BR-008-3** Agregar una variable o un filtro es cambio *minor* del contrato; quitar o cambiar uno es *major* (rompe templates guardados).

## Casos borde y errores
- `{{` sin cerrar al final del archivo → `UNCLOSED_BLOCK`/`UNCLOSED_TAG` con la línea donde abrió.
- `{{{ lp }}}` (sintaxis raw de otros motores) → error con mensaje "No existe salida sin escapar".
- `{{ lp }}` dentro de `<style>`: `<style>` no está permitido en el HTML (009); el CSS va en su pestaña.
- Variables de sesión (010) mientras 010 no exista → siempre null; `has_session` falso.
- Locale: los filtros `number` y `time_ago` usan `config.locale` del widget.

## Fuera de alcance
Bucles (`#each`), partials/includes, expresiones y comparaciones, variables de partidas individuales, CSS con variables, motor en TypeScript.

## Dependencias
- 003 (`WidgetVariablesData`), contrato [CR-004](../../change-requests/CR-004-custom-code.md).
- Lo consumen 007 (editor) y 009 (sanitización y render).

## Preguntas abiertas
- **Q-008-1** ¿Una sola implementación o dos (PHP + TS)? **→ Resuelta 2026-12-21: solo PHP.**
- **Q-008-2** ¿Migrar los templates de sistema al motor? **→ Resuelta 2026-12-21: no (D-04 sigue); se escriben 4 starters equivalentes.**
- **Q-008-3** ¿Lista final de filtros? *Propuesta: la de la tabla de arriba.*
