# 008 — Motor de templates (BORRADOR)

> Estado: **Borrador — no aprobado** · Fase 2

## Contexto y objetivo
Motor de sustitución de variables con lista blanca, filtros simples y condicionales mínimos. Sin ejecución de JS. Debe producir **el mismo resultado** en backend (PHP, compilación/validación) y en frontend (TS, preview y render en vivo).

## Sintaxis propuesta
- Variable: `{{ tier }}` — solo claves de `WidgetVariablesData`. Variable desconocida → error de compilación.
- Filtros: `{{ winrate | percent }}` → `55.0%`; `{{ lp | default:"0" }}`; `{{ rank_label | upper }}`; `{{ session_lp_delta | signed }}` → `+24`; `{{ updated_at | time_ago }}`.
- Condicionales: `{{#if streak_win}}…{{else}}…{{/if}}`; también `{{#if tier}}`, `{{#unless session_wins}}`. Sin expresiones arbitrarias; solo truthiness de una variable o booleanos derivados (`streak_win`, `streak_loss`, `is_ranked`, `has_session`).
- Escape HTML siempre (no hay sintaxis "raw"). URLs (`icon_url`, `emblem_url`) solo válidas en atributos `src` permitidos.

## Criterios de aceptación (borrador)
- Parser compartido especificado por una gramática + suite de casos dorados (`specs/features/008-template-engine/golden/*.json`) que deben pasar tanto la implementación PHP como la TS.
- Compilación en backend valida variables/filtros y devuelve errores con línea/columna.
- El render en cliente pesa ≤ 5 KB gz (cuenta dentro del presupuesto de 60 KB).
- Profundidad máxima de anidamiento: 3. Tamaño máximo de template: 50 KB.

## Preguntas abiertas
- ¿Implementar uno solo (TS) y ejecutarlo en backend vía Node? *Propuesta: dos implementaciones + golden tests (sin Node en producción).*
- ¿Migrar los templates de sistema a este motor (D-04)?
- ¿Lista final de filtros?
