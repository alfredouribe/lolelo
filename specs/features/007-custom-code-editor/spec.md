# 007 — Editor de código custom (BORRADOR)

> Estado: **Borrador — no aprobado** · Fase 2 · Bloqueado por 008 y 009

## Contexto y objetivo
Diferenciador clave: el usuario escribe su propio HTML + CSS usando variables (`{{tier}}`, `{{lp}}`…) y la plataforma inyecta los datos en vivo. Sin JavaScript de usuario.

## Historias de usuario
- Como streamer con conocimientos de HTML/CSS, quiero escribir mi propio diseño con variables para tener un overlay único.
- Como streamer, quiero empezar desde el código de un template existente.
- Como streamer, quiero autocompletado de variables y ver errores de sintaxis del template.

## Criterios de aceptación (borrador)
- Editor Monaco con dos pestañas (HTML, CSS), carga diferida (no entra en el bundle principal).
- Autocompletado al escribir `{{` con la lista blanca de variables (de `WidgetVariablesData`) y filtros de 008; hover con descripción y ejemplo.
- Preview en vivo en `<iframe sandbox>` (sin `allow-scripts`) con datos de ejemplo (fixtures) o reales (toggle), renderizado por el motor de 008 en el cliente con el **mismo** resultado que el backend.
- Guardar → backend compila y sanitiza (009) → `compiled_html`; si la sanitización elimina algo, se informa qué ("Se eliminó `<script>` en la línea 12").
- "Empezar desde template" copia HTML/CSS equivalente de un template de sistema.
- Límites: HTML ≤ 50 KB, CSS ≤ 50 KB.
- Disponible solo para plan premium cuando exista (Fase 3); en Fase 2 para todos (beta).

## Reglas de negocio
- El render solo usa `compiled_html` sanitizado (C-SEC-5).
- Un widget es de template **o** custom (`template_id` null ⇔ custom).

## Cambios de contrato esperados (CR al aprobar)
- `WidgetDetailData`: `customHtml`, `customCss`, `mode: 'template' | 'custom'`.
- `WidgetUpsertData`: campos custom opcionales.
- `WidgetRenderData`: `compiledHtml` / `compiledCss` cuando `templateSlug = null`.
- Nuevo endpoint `widgets.compile` (validar sin guardar) → `CompileResultData { html, css, warnings[] }`.

## Preguntas abiertas
- ¿Monaco (≈ 2–3 MB) o CodeMirror 6 (más liviano)? El brief fija Monaco.
- ¿Versionado/historial de cambios del código?
- ¿Permitir subir imágenes propias (requiere CDN propio y moderación)?
