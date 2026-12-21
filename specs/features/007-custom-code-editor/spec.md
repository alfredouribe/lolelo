# 007 — Editor de código custom

> Estado: **✅ Aprobada** (2026-12-21, v0.3.0) · 🚧 Implementada, en `main` · Fase 2 · Dueños: FE (principal) + BE · Depende de 004, 008, 009 · Contrato: [CR-004](../../change-requests/CR-004-custom-code.md)

## Contexto y objetivo
Diferenciador clave: el streamer escribe su propio HTML + CSS usando variables (`{{ tier }}`, `{{ lp }}`…) y la plataforma inyecta los datos en vivo. Sin JavaScript de usuario. Vive **dentro del editor de widgets de la 004** como un segundo modo de diseño ("Plantilla" / "Código"), así que nombre, jugador, cola, URL de OBS y pausa funcionan igual que hoy.

Decisiones del dueño (2026-12-21): editor **CodeMirror 6**; motor **solo en backend** (la preview se pide al servidor); disponible para **todos los usuarios** desde el inicio, etiquetado "beta" (cambio del dueño, 2026-12-21), con un **interruptor global** de emergencia; entran **"empezar desde template"** e **historial de versiones**.

## Historias de usuario
- **US-007-1** Como streamer con conocimientos de HTML/CSS, quiero escribir mi propio diseño con variables para tener un overlay único.
- **US-007-2** Como streamer, quiero empezar desde el código de un template existente.
- **US-007-3** Como streamer, quiero autocompletado de variables y ver los errores en la línea donde están.
- **US-007-4** Como streamer, quiero volver a una versión anterior si rompo algo.
- **US-007-5** Como plataforma, quiero poder apagar el modo código de golpe si aparece una vulnerabilidad.

## Criterios de aceptación

### Acceso
- **AC-007-01** Todos los usuarios ven el modo "Código" con la etiqueta "Beta" y un texto breve: "Función nueva: si algo no se ve bien, avísanos". No hay lista de invitados ni flag por usuario.
- **AC-007-02** Interruptor global `CUSTOM_CODE_ENABLED` (config `features.custom_code`, default `true`; llega al editor como `customCodeEnabled` en `WidgetFormPageData`). Apagado: el selector oculta "Código" para widgets nuevos; los widgets custom existentes se ven en solo lectura con el aviso "El modo código está pausado temporalmente"; guardar en modo custom y `widgets.preview` responden 503 `CUSTOM_CODE_DISABLED`; y el render pinta los widgets custom como `disabled` (vacío y transparente) hasta que se vuelva a encender. Los widgets de plantilla no se ven afectados.

### Editor
- **AC-007-03** En `widgets.create` / `widgets.edit`, la sección "Diseño" tiene un selector **Plantilla | Código (beta)**. Cambiar a Código sin código previo ofrece los starters (AC-007-09); volver a Plantilla conserva el código guardado (`custom_html`/`custom_css` no se borran) hasta que se guarde en modo plantilla y vuelva a cambiarse.
- **AC-007-04** Editor CodeMirror 6 con dos pestañas, **HTML** y **CSS**; resaltado, números de línea, plegado, buscar/reemplazar, `Tab` indenta (con `Esc` + `Tab` para salir del editor, accesibilidad), tema oscuro acorde al dashboard. Se carga con `import()` diferido solo al entrar en modo Código; **no** entra en el chunk inicial del editor (CI: size-limit sobre el chunk de 004 sin cambios > 2 KB).
- **AC-007-05** Autocompletado: al escribir `{{` se listan las variables (`templateVariables`) con tipo y ejemplo; tras `|`, los filtros (`templateFilters`); tras `{{#`, `if` / `unless`. Hover sobre una variable o filtro → descripción y ejemplo con el valor de la preview actual.
- **AC-007-06** Diagnósticos en línea: los errores y warnings de 008/009 (`CodeDiagnosticData`: `severity`, `source`, `line`, `column`, `message`) se subrayan en su pestaña y se listan bajo el editor; clic en uno lleva a la línea. Errores en rojo, warnings ("Se eliminó `<script>`…") en ámbar.
- **AC-007-07** Preview en vivo: 400 ms después de la última tecla, POST `widgets.preview` (JSON, CR-004) con `html`, `css`, `locale` y la fuente de datos; la respuesta (`CustomPreviewData`) se pinta en un `<iframe sandbox srcdoc>` idéntico al del render (AC-009-12), sobre fondo de cuadros, con selector de tamaño del Browser Source (presets 1920×1080, 600×200, 400×400 y libre). Si hay errores, se mantiene la última preview válida con la marca "Desactualizada".
- **AC-007-08** Fuente de datos de la preview: **Ejemplo** (fixtures: con rango, apex, sin clasificar, racha de derrotas) o **Mi jugador** (los datos en caché del jugador elegido en el formulario, como en AC-004-08). Por defecto, Mi jugador si ya hay datos.
- **AC-007-09** "Empezar desde template": menú con los 14 starters (4 más por CR-005 y 6 por CR-006) (`starters` en props: equivalentes en HTML/CSS escritos a mano de los templates de sistema). Si el editor tiene contenido, pide confirmación ("Se reemplazará tu código actual").
- **AC-007-10** Guardar (el mismo botón del formulario de 004): `WidgetUpsertData` con `mode = custom`, `customHtml`, `customCss`. Si hay **errores** → no se guarda, 422 con los diagnósticos por campo (`customHtml`, `customCss`) y el editor los muestra. Si solo hay **warnings** → se guarda y el flash dice "Guardado con N avisos".
- **AC-007-11** Cambios sin guardar: indicador "•" en la pestaña y aviso al salir de la página (`beforeunload` y navegación de Inertia).
- **AC-007-12** Límites visibles: contador de tamaño por pestaña ("12,4 / 50 KB"); al superar 50 KB, error local antes de enviar.

### Versiones
- **AC-007-13** Cada guardado en modo código que cambie `customHtml` o `customCss` crea una revisión (`widget_code_revisions`). Se conservan las **20** más recientes por widget; las más viejas se borran al crear una nueva.
- **AC-007-14** Panel "Versiones": lista con fecha relativa y tamaño (`revisions` en props: sin el código). "Ver" carga el código de esa revisión (GET `widgets.revisions.show`, JSON) en el editor **sin guardar**; el usuario decide guardar (lo que crea una revisión nueva) o descartar.

### Render
- **AC-007-15** Un widget custom se pinta en OBS según 009 (AC-009-12/13): mismo HTML que la preview con los datos actuales; `templateSlug = null` y `customHtml`/`customHash` en `WidgetRenderData`. Cambiar el código y guardar incrementa `code_revision`, que funciona como `templateVersion` (el Browser Source se recarga solo, como en 005).
- **AC-007-16** El dashboard muestra la etiqueta "Código" en las tarjetas de widgets custom (en lugar del nombre de template).

## Reglas de negocio
- **BR-007-1** Un widget es de plantilla **o** custom: `template_id` null ⇔ custom (data-model). `config.locale` aplica a los dos (filtros de 008); el resto de `config` solo a plantillas.
- **BR-007-2** El render solo usa `compiled_html`/`compiled_css` (C-SEC-5).
- **BR-007-3** Las revisiones y el código cuentan para el borrado de cuenta (cascade, C-PRIV).
- **BR-007-4** Rate limit `widgets-preview`: 60/min por usuario (CR-004). Al llegar al límite, la preview muestra "Demasiadas actualizaciones, espera unos segundos" y reintenta sola.

## Casos borde y errores
- Pegar 200 KB → bloqueado en el cliente (AC-007-12) y en el backend (`TOO_LARGE`).
- Se apaga el interruptor global con cambios sin guardar → al guardar, 503 `CUSTOM_CODE_DISABLED`; el código no se pierde del editor (puede copiarlo).
- Preview sin red → "No se pudo actualizar la preview"; el editor sigue funcionando.
- Dos pestañas editando el mismo widget → gana el último guardado (sin bloqueo); las revisiones permiten recuperar el otro.
- Starters: si cambia un template de sistema, su starter **no** se actualiza solo (es una copia de partida).

## Fuera de alcance
Subir imágenes propias, galería/compartir código, JavaScript de usuario, plan premium (Fase 3), colaboración en tiempo real, diff visual entre versiones.

## Dependencias
- 004 (editor, formulario, preview de datos), 008 (motor), 009 (sanitización y render).
- Contrato: [CR-004](../../change-requests/CR-004-custom-code.md) → v0.3.0.

## Preguntas abiertas
- **Q-007-1** ¿Monaco o CodeMirror 6? **→ Resuelta 2026-12-21: CodeMirror 6** (~200 KB vs 2–3 MB; funciona en móvil).
- **Q-007-2** ¿Historial de versiones? **→ Resuelta 2026-12-21: sí, 20 por widget.**
- **Q-007-3** ¿Imágenes propias? **→ Resuelta 2026-12-21: no en esta versión** (requiere almacenamiento y moderación).
- **Q-007-4** ¿Quién accede? **→ Resuelta 2026-12-21: todos los usuarios** (primero se decidió beta por invitación; el dueño lo cambió el mismo día). Salvaguardas: interruptor global (AC-007-02) y no se publica en producción hasta cumplir AC-009-15/16 y el spike S-1.
