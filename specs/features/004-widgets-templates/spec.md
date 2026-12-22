# 004 — Widgets y templates

> Estado: **🚧 Implementada** (2026-12-20, rama `feat/004-widgets-templates`; diseño de templates pendiente de visto bueno) · Aprobada v0.2.0 (v0.1.0 del 2026-11-16 + CR-002 del 2026-12-20: absorbe la búsqueda de jugador de 002) · Fase 1 · Dueños: BE + FE · Depende de 001 y 003

## Contexto y objetivo
El corazón del producto: el streamer elige un template minimalista, lo configura sin código (cola, campos, colores, fuente, tamaño, alineación, fondo) con preview en vivo con sus datos reales, y obtiene una URL para OBS.

## Historias de usuario
- **US-004-1** Como streamer, quiero ver todos mis widgets en el dashboard con su URL lista para copiar.
- **US-004-2** Como streamer, quiero crear un widget escribiendo el Riot ID (`Nombre#TAG`) y el servidor del jugador, y eligiendo cola y template, sin tener que "vincular" ninguna cuenta (CR-002).
- **US-004-3** Como streamer, quiero ajustar campos, colores, fuente, tamaño y alineación viendo el resultado al instante.
- **US-004-4** Como streamer, quiero pausar, editar o borrar un widget.

## Criterios de aceptación
### Dashboard
- **AC-004-01** *Given* un usuario con widgets, *When* abre `dashboard`, *Then* ve tarjetas (`WidgetSummaryData`) con nombre, template, jugador (ícono + Riot ID + servidor, y aviso si `lastSyncError`), cola, estado activo/pausado, "visto por última vez" y botón **Copiar URL** (copia `publicUrl`, confirma con toast "URL copiada").
- **AC-004-02** *Given* un usuario sin widgets, *Then* estado vacío "Crea tu primer widget" con CTA a `widgets.create`.
- **AC-004-03** *Given* `limits.widgetsCount >= limits.maxWidgets`, *Then* el botón "Nuevo widget" se deshabilita con explicación.

### Crear / editar
- **AC-004-04** *Given* `widgets.create`, *Then* el editor muestra: selector de template (4 tarjetas con miniatura renderizada con `sampleVariables`/preview), buscador de jugador (AC-004-20), cola, nombre (default "{template} — {riotId}"), y el panel de configuración inicializado con `template.defaultConfig`.
- **AC-004-05** *Given* el usuario cambia de template en un widget **nuevo**, *Then* la config se reemplaza por el `defaultConfig` del nuevo template. En uno **existente**, se pregunta "¿Restablecer estilos del template?" (Sí reemplaza; No conserva la config actual).
- **AC-004-06** Panel de configuración (`WidgetConfigData`):
  - Campos visibles: checklist de `options.fields` con reordenamiento accesible (arrastrar + botones subir/bajar). Mínimo 1.
  - Colores: texto, acento, fondo, victoria, derrota (input color + hex; alfa soportado).
  - Fuente (`options.fonts`, cada opción renderizada en su fuente), tamaño (`sm|md|lg|xl`), alineación.
  - Fondo transparente (switch; si está activo, se oculta el color de fondo).
  - Idioma de etiquetas del widget (`es|en`).
- **AC-004-07** Preview en vivo: el componente del template (el **mismo** del entry render, D-04) se pinta con la config local y las variables de `players.lookup` para el jugador+cola+locale elegidos; se actualiza en < 100 ms al cambiar config (sin request) y vuelve a pedir variables solo al cambiar jugador/cola/locale. Fondo de la preview: damero para visualizar transparencia, con toggle claro/oscuro.
- **AC-004-08** Estados de la preview: `pending` → skeleton + "Obteniendo tus datos de Riot…" (refetch cada 5 s); `unavailable` → usa `VariablesFixtures`-equivalente de ejemplo con aviso "Mostrando datos de ejemplo"; `stale` → muestra datos con nota discreta.
- **AC-004-09** *When* guarda un widget nuevo (POST `widgets.store` con `WidgetUpsertData`), *Then* se crea con `public_token` aleatorio de 32 chars, se redirige a `widgets.edit` con flash "Widget creado" y se muestra el bloque **URL para OBS** (copiar + instrucciones: Browser Source, ancho/alto sugeridos según template y tamaño, "Shutdown source when not visible" desactivado).
- **AC-004-10** *When* guarda cambios (PUT `widgets.update`), *Then* se persiste, flash "Cambios guardados"; la URL pública no cambia y el widget en OBS refleja la nueva config en el siguiente polling (≤ 60 s).
- **AC-004-11** Errores de validación se muestran junto al control (`config.colors.text`, `name`, `gameName`, `platform`…). Riot ID inexistente → error en `gameName`; sin invocador en ese servidor → error en `platform`; Riot caído → error general `riot` (no se guarda). Límite alcanzado → error general `widget`.
- **AC-004-12** Advertencia (no bloqueo) si el contraste texto/fondo < 3:1 con fondo no transparente (C-A11Y-4).
- **AC-004-13** Salir del editor con cambios sin guardar → confirmación del navegador / diálogo Inertia.

### Jugador (CR-002, antes 002)
- **AC-004-20** Buscador de jugador en el editor: un campo Riot ID (acepta `Nombre#TAG` pegado completo o el tag con `#` inicial; `parseRiotId` lo separa y normaliza) + selector de servidor (`platforms`, `defaultPlatform` = LA1 al crear) + botón "Buscar". Llama a `players.lookup` y, si existe, muestra ícono, Riot ID canónico, nivel y la preview. Debajo: "Solo usamos datos públicos de Riot. No pedimos tu contraseña ni acceso a tu cuenta."
- **AC-004-21** Errores de búsqueda: 404 → "No encontramos a {riotId} en {servidor}" junto al campo; 429 → "Demasiadas búsquedas, espera {n} s"; 503 → "Riot no responde, intenta en unos minutos". Mientras busca: botón con spinner y campo deshabilitado.
- **AC-004-22** Guardar sin haber buscado (o tras cambiar el Riot ID) es válido: el backend resuelve el jugador en `store/update` con `ResolvePlayer` y devuelve los errores del bag (`gameName`, `platform`, `riot`).
- **AC-004-23** En `widgets.edit` el buscador viene prellenado con `widget.player`; cambiar de jugador = buscar otro y guardar (BR-004-4).
- **AC-004-24** Varios widgets, del mismo o de distintos usuarios, pueden seguir al mismo jugador; comparten caché y sync (BR-003-1).
- **AC-004-14** Pausar/activar (`isActive`) desde el editor o la tarjeta del dashboard (PUT con el resto de datos sin cambios).
- **AC-004-15** Borrar (DELETE `widgets.destroy`) con confirmación "La URL dejará de funcionar en OBS" → redirige a `dashboard` con flash.
- **AC-004-16** Widgets de otro usuario → 404 en edit/update/destroy.

### Templates de sistema (render)
- **AC-004-17** Existen 14 templates (4 de Fase 1 + 4 de [CR-005](../../change-requests/CR-005-more-system-templates.md), AC-004-25 + 6 de [CR-006](../../change-requests/CR-006-themed-templates.md), AC-004-26) en la tabla `templates` (seeder) con `default_config` idéntico a `TemplateFixtures::defaultConfig()`:
  - `compact-line`: una línea horizontal (emblema · rango · LP · W/L · winrate).
  - `card`: tarjeta con ícono + Riot ID arriba, emblema + rango + LP, fila W/L/winrate/racha.
  - `badge-only`: emblema grande, LP (y rango si se activa) debajo.
  - `vertical`: columna angosta, elementos apilados.
  - `neon`, `esports`, `glass`, `split`: ver AC-004-25.
  - `clockwork`, `abyss`, `stripes`, `forge`, `circuit`, `spectral`: ver AC-004-26.
- **AC-004-18** Cada template respeta `visibleFields` (oculta lo no listado), colores, fuente, tamaño (escala: sm 0.75, md 1, lg 1.5, xl 2), alineación y fondo transparente; maneja sin clasificar (oculta LP, muestra "Sin clasificar"), Master+ (sin división), racha 0 (oculta racha) y nombres largos: la letra del Riot ID se reduce lo necesario, hasta el 65 % de su tamaño, para que quepa en su espacio sin mover la plantilla; si aún no cabe, ellipsis *(CR-009)*.
- **AC-004-19** Racha: "🔥 3V" / "3 victorias seguidas" según espacio, color `win`; derrotas con color `loss`. Etiquetas traducidas por `config.locale`. *(Íconos SVG propios, no emojis, para consistencia en OBS.)*
- **AC-004-25** *(CR-005, v0.4.0)* Cuatro templates decorativos, todos con las reglas de AC-004-18/19 (orden de bloques fijo por diseño, como `card`); `transparentBackground` quita el relleno pero conserva el marco; solo CSS (sin imágenes nuevas); segundos tonos derivados de los 5 colores; el lugar del "LP de la sesión" muestra la racha hasta la 010:
  - `neon` (Neón): marco neón con esquinas cortadas (degradado `accent` → `loss`), ícono hexagonal, Riot ID grande y chips de rango, LP y W/L; racha a la derecha.
  - `esports` (Esports): barra metálica con borde y brillo de `accent`, escudo para el ícono, nombre en mayúsculas, chip de rango + LP y chip W/L; racha a la derecha tras un separador.
  - `glass` (Cristal): tarjeta de vidrio con degradado `background` → `accent`, ícono redondeado, nombre, y una línea rango · LP · W/L; racha en una pastilla arriba a la derecha.
  - `split` (Modular): tres piezas separadas: ícono redondo, bloque nombre / emblema + rango / LP, y bloque W/L arriba y racha abajo.
- **AC-004-26** *(CR-006, v0.5.0)* Seis templates temáticos con la misma distribución (ícono en anillo · Riot ID / rango / LP grande · emblema grande · caja con W/L y racha) y las reglas de AC-004-25, salvo los colores: cada tema tiene un **material fijo** (latón, piedra o metal oscuro) y el `accent` controla lo que brilla. Sin marcas de Riot, sin animación, sin fuentes nuevas; los adornos que salen del panel caben en el tamaño OBS sugerido:
  - `clockwork` (Engranajes): marco de latón biselado con remaches, engranajes a la izquierda y alrededor del ícono, gemas y un cristal en `accent`.
  - `abyss` (Abismo): dos capas de púas (oscura y `accent`), púas largas en los extremos y un remolino en la esquina.
  - `stripes` (Franjas): panel inclinado con barras sesgadas en `accent` y un segundo tono (`text` con alfa); ícono y caja inclinados.
  - `forge` (Forja): anillo de bloques de piedra con bloques salientes, runas en `accent` (formas CSS), lava y chispas.
  - `circuit` (Circuito): doble marco con esquinas cortadas en `accent`, segmentos gruesos, rejilla y una pestaña inferior que muestra la cola si `queue_label` está visible.
  - `spectral` (Espectral): niebla y llamas en `accent` alrededor del panel, una cadena a la izquierda y torres a contraluz a la derecha.
- **AC-004-27** *(CR-009, v0.8.0)* `config.nameScale` (50..150, múltiplo de 5, por defecto 100) escala el Riot ID en todas las plantillas, sobre el tamaño que cada una le da; el ajuste de AC-004-18 parte de ese tamaño y su mínimo es el 65 % del tamaño normal (o del elegido, si es menor que 100 %). Un `config` guardado sin `nameScale` se lee como 100. Fuera de rango o fuera del paso de 5 → 422 con clave `config.nameScale`. En modo código no se aplica.
- **AC-004-28** *(CR-009)* En modo plantilla, el editor tiene un deslizador "Tamaño del nombre" (50–150 %, paso 5) con su valor visible y etiqueta accesible. La vista previa cambia al moverlo y el valor se guarda con el resto de `config`.

## Reglas de negocio
- **BR-004-1** Máximo 20 widgets por usuario (`LimitsData.maxWidgets`).
- **BR-004-2** `config` se valida siempre contra `WidgetConfigData`; se guarda normalizada (salida de `toArray()`).
- **BR-004-3** En Fase 1 `template_id` es obligatorio (no hay custom).
- **BR-004-4** Cambiar jugador o cola de un widget existente no cambia el token (la URL de OBS sigue igual).
- **BR-004-5** El widget guarda `templates.version` implícita vía relación; si el template sube de versión, el render recibe la nueva `templateVersion`.

## Casos borde y errores
- Jugador que deja de existir en Riot (cuenta borrada) → `lastSyncError = RIOT_ACCOUNT_NOT_FOUND`; la tarjeta pide editar el widget y buscar otro Riot ID. El widget no se borra.
- Config guardada con un campo que luego se retira del enum → al leer, se filtran valores desconocidos y se registra warning (requiere CR de todas formas).
- Dos pestañas editando el mismo widget → last-write-wins (aceptado en MVP).
- Navegador sin `navigator.clipboard` (http, permisos) → fallback seleccionando el texto en un input.

## Fuera de alcance
Modo código (007), duplicar widget, carpetas/etiquetas, compartir en galería (Fase 3), animaciones de transición de LP (candidato Fase 2).

## Dependencias
- 001, 003 (`players.lookup`, `ResolvePlayer`, `widgets.sync`).
- Contrato: `DashboardPageData`, `WidgetFormPageData`, `WidgetDetailData`, `WidgetSummaryData`, `WidgetOptionsData`, `WidgetConfigData`, `WidgetColorsData`, `TemplateSummaryData`, `WidgetUpsertData`, `PlayerData`, `PlayerLookupQueryData`, `PlayerLookupData`, `PlatformOptionData`.
- Rutas: `dashboard`, `widgets.create|store|edit|update|destroy`.

## Preguntas abiertas
- **Q-004-1** ¿Marca de agua "hecho con [NOMBRE_PRODUCTO]" en widgets gratuitos desde el MVP? (Fase 3 la quita en premium.) *Propuesta: no en MVP, para ganar adopción.* **→ Resuelta 2026-11-16: se acepta la propuesta.**
- **Q-004-2** ¿Dimensiones sugeridas para OBS por template? Necesitamos mockups finales para fijarlas. **→ Pendiente de producto (no bloquea la implementación).**
- **Q-004-3** ¿Diseño visual de los 4 templates? Esta spec define estructura y comportamiento; falta dirección de arte (referencias, paleta por defecto). **→ Pendiente de producto (no bloquea la implementación).**
