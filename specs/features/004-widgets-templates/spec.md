# 004 — Widgets y templates

> Estado: **✅ Aprobada v0.1.0 (2026-11-16)** · Fase 1 · Dueños: BE + FE · Depende de 001, 002, 003

## Contexto y objetivo
El corazón del producto: el streamer elige un template minimalista, lo configura sin código (cola, campos, colores, fuente, tamaño, alineación, fondo) con preview en vivo con sus datos reales, y obtiene una URL para OBS.

## Historias de usuario
- **US-004-1** Como streamer, quiero ver todos mis widgets en el dashboard con su URL lista para copiar.
- **US-004-2** Como streamer, quiero crear un widget eligiendo cuenta, cola y template.
- **US-004-3** Como streamer, quiero ajustar campos, colores, fuente, tamaño y alineación viendo el resultado al instante.
- **US-004-4** Como streamer, quiero pausar, editar o borrar un widget.

## Criterios de aceptación
### Dashboard
- **AC-004-01** *Given* un usuario con widgets, *When* abre `dashboard`, *Then* ve tarjetas (`WidgetSummaryData`) con nombre, template, cuenta (con insignia verificada/no), cola, estado activo/pausado, "visto por última vez" y botón **Copiar URL** (copia `publicUrl`, confirma con toast "URL copiada").
- **AC-004-02** *Given* un usuario sin cuentas Riot, *Then* estado vacío "Primero vincula tu cuenta de LoL" con CTA a `riot-accounts.index`. *Given* con cuentas pero sin widgets, *Then* estado vacío "Crea tu primer widget" con CTA a `widgets.create`.
- **AC-004-03** *Given* `limits.widgetsCount >= limits.maxWidgets`, *Then* el botón "Nuevo widget" se deshabilita con explicación.

### Crear / editar
- **AC-004-04** *Given* `widgets.create`, *Then* el editor muestra: selector de template (4 tarjetas con miniatura renderizada con `sampleVariables`/preview), cuenta Riot, cola, nombre (default "{template} — {riotId}"), y el panel de configuración inicializado con `template.defaultConfig`.
- **AC-004-05** *Given* el usuario cambia de template en un widget **nuevo**, *Then* la config se reemplaza por el `defaultConfig` del nuevo template. En uno **existente**, se pregunta "¿Restablecer estilos del template?" (Sí reemplaza; No conserva la config actual).
- **AC-004-06** Panel de configuración (`WidgetConfigData`):
  - Campos visibles: checklist de `options.fields` con reordenamiento accesible (arrastrar + botones subir/bajar). Mínimo 1.
  - Colores: texto, acento, fondo, victoria, derrota (input color + hex; alfa soportado).
  - Fuente (`options.fonts`, cada opción renderizada en su fuente), tamaño (`sm|md|lg|xl`), alineación.
  - Fondo transparente (switch; si está activo, se oculta el color de fondo).
  - Idioma de etiquetas del widget (`es|en`).
- **AC-004-07** Preview en vivo: el componente del template (el **mismo** del entry render, D-04) se pinta con la config local y las variables de `riot-accounts.variables` para la cuenta+cola+locale elegidas; se actualiza en < 100 ms al cambiar config (sin request) y vuelve a pedir variables solo al cambiar cuenta/cola/locale. Fondo de la preview: damero para visualizar transparencia, con toggle claro/oscuro.
- **AC-004-08** Estados de la preview: `pending` → skeleton + "Obteniendo tus datos de Riot…" (refetch cada 5 s); `unavailable` → usa `VariablesFixtures`-equivalente de ejemplo con aviso "Mostrando datos de ejemplo"; `stale` → muestra datos con nota discreta.
- **AC-004-09** *When* guarda un widget nuevo (POST `widgets.store` con `WidgetUpsertData`), *Then* se crea con `public_token` aleatorio de 32 chars, se redirige a `widgets.edit` con flash "Widget creado" y se muestra el bloque **URL para OBS** (copiar + instrucciones: Browser Source, ancho/alto sugeridos según template y tamaño, "Shutdown source when not visible" desactivado).
- **AC-004-10** *When* guarda cambios (PUT `widgets.update`), *Then* se persiste, flash "Cambios guardados"; la URL pública no cambia y el widget en OBS refleja la nueva config en el siguiente polling (≤ 60 s).
- **AC-004-11** Errores de validación se muestran junto al control (`config.colors.text`, `name`, `riotAccountId`…). Si `riotAccountId` no es del usuario → error en ese campo. Límite alcanzado → error general `widget`.
- **AC-004-12** Advertencia (no bloqueo) si el contraste texto/fondo < 3:1 con fondo no transparente (C-A11Y-4).
- **AC-004-13** Salir del editor con cambios sin guardar → confirmación del navegador / diálogo Inertia.
- **AC-004-14** Pausar/activar (`isActive`) desde el editor o la tarjeta del dashboard (PUT con el resto de datos sin cambios).
- **AC-004-15** Borrar (DELETE `widgets.destroy`) con confirmación "La URL dejará de funcionar en OBS" → redirige a `dashboard` con flash.
- **AC-004-16** Widgets de otro usuario → 404 en edit/update/destroy.

### Templates de sistema (render)
- **AC-004-17** Existen 4 templates en la tabla `templates` (seeder) con `default_config` idéntico a `TemplateFixtures::defaultConfig()`:
  - `compact-line`: una línea horizontal (emblema · rango · LP · W/L · winrate).
  - `card`: tarjeta con ícono + Riot ID arriba, emblema + rango + LP, fila W/L/winrate/racha.
  - `badge-only`: emblema grande, LP (y rango si se activa) debajo.
  - `vertical`: columna angosta, elementos apilados.
- **AC-004-18** Cada template respeta `visibleFields` (oculta lo no listado), colores, fuente, tamaño (escala: sm 0.75, md 1, lg 1.5, xl 2), alineación y fondo transparente; maneja sin clasificar (oculta LP, muestra "Sin clasificar"), Master+ (sin división), racha 0 (oculta racha) y nombres largos (ellipsis).
- **AC-004-19** Racha: "🔥 3V" / "3 victorias seguidas" según espacio, color `win`; derrotas con color `loss`. Etiquetas traducidas por `config.locale`. *(Íconos SVG propios, no emojis, para consistencia en OBS.)*

## Reglas de negocio
- **BR-004-1** Máximo 20 widgets por usuario (`LimitsData.maxWidgets`).
- **BR-004-2** `config` se valida siempre contra `WidgetConfigData`; se guarda normalizada (salida de `toArray()`).
- **BR-004-3** En Fase 1 `template_id` es obligatorio (no hay custom).
- **BR-004-4** Cambiar cuenta o cola de un widget existente no cambia el token.
- **BR-004-5** El widget guarda `templates.version` implícita vía relación; si el template sube de versión, el render recibe la nueva `templateVersion`.

## Casos borde y errores
- Cuenta Riot eliminada → sus widgets ya no existen (D-08).
- Config guardada con un campo que luego se retira del enum → al leer, se filtran valores desconocidos y se registra warning (requiere CR de todas formas).
- Dos pestañas editando el mismo widget → last-write-wins (aceptado en MVP).
- Navegador sin `navigator.clipboard` (http, permisos) → fallback seleccionando el texto en un input.

## Fuera de alcance
Modo código (007), duplicar widget, carpetas/etiquetas, compartir en galería (Fase 3), animaciones de transición de LP (candidato Fase 2).

## Dependencias
- 001, 002, 003 (`riot-accounts.variables`).
- Contrato: `DashboardPageData`, `WidgetFormPageData`, `WidgetDetailData`, `WidgetSummaryData`, `WidgetOptionsData`, `WidgetConfigData`, `WidgetColorsData`, `TemplateSummaryData`, `WidgetUpsertData`, `VariablesPreviewData`.
- Rutas: `dashboard`, `widgets.create|store|edit|update|destroy`.

## Preguntas abiertas
- **Q-004-1** ¿Marca de agua "hecho con [NOMBRE_PRODUCTO]" en widgets gratuitos desde el MVP? (Fase 3 la quita en premium.) *Propuesta: no en MVP, para ganar adopción.* **→ Resuelta 2026-11-16: se acepta la propuesta.**
- **Q-004-2** ¿Dimensiones sugeridas para OBS por template? Necesitamos mockups finales para fijarlas. **→ Pendiente de producto (no bloquea la implementación).**
- **Q-004-3** ¿Diseño visual de los 4 templates? Esta spec define estructura y comportamiento; falta dirección de arte (referencias, paleta por defecto). **→ Pendiente de producto (no bloquea la implementación).**
