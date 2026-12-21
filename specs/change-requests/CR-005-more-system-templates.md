# CR-005 — Cuatro templates de sistema nuevos (y sus starters de código)

- **Autor:** orquestador
- **Fecha:** 2026-12-21
- **Feature(s) afectada(s):** 004-widgets-templates (templates de sistema), 007-custom-code-editor (starters), 006-landing-preview (la nube muestra los templates)
- **Estado:** aprobado (2026-12-21) — contrato v0.3.0 → **v0.4.0**

## Motivo
El dueño pidió más diseños base y mandó una hoja de referencia ("Elo tracker widget templates", 6
estilos). Decidió (2026-12-21):
- **Cuáles:** 02 Cyberpunk, 03 Metálico esports, 05 Glass gradient y 06 Split modular. El 01 ya existe
  ("Línea compacta"); el 04 RPG queda fuera.
- **Forma:** cada uno como **template de sistema** (un clic, ajustable con campos, colores, fuente,
  tamaño y alineación) **y** como **starter de código** equivalente en el modo Código, igual que los 4
  actuales.

Con el contrato actual no se puede: `TemplateSlug` solo tiene 4 valores y `CodeStarterData.slug` es un
`TemplateSlug`.

## Cambio propuesto

### Contrato
```php
// antes
enum TemplateSlug: string { case CompactLine = 'compact-line'; case Card = 'card'; case BadgeOnly = 'badge-only'; case Vertical = 'vertical'; }

// después (solo se agregan valores, al final)
enum TemplateSlug: string {
    case CompactLine = 'compact-line';
    case Card = 'card';
    case BadgeOnly = 'badge-only';
    case Vertical = 'vertical';
    case Neon = 'neon';          // 02 Cyberpunk / futurista
    case Esports = 'esports';    // 03 Metálico / esports pro
    case Glass = 'glass';        // 05 Glass gradient
    case Split = 'split';        // 06 Split badge / modular
}
```
Ningún DTO cambia de forma; `WidgetFormPageData.templates`, `starters` y `TemplateFixtures` pasan de 4
a 8 elementos. TS: la unión `TemplateSlug` gana 4 valores.

### Los 4 diseños (nombres de UI en es / en)
| Slug | Nombre | Descripción (es) | Default | Tamaño OBS sugerido (md) |
|---|---|---|---|---|
| `neon` | Neón / Neon | Marco neón con esquinas cortadas, ícono hexagonal y chips de rango, LP y W/L. | Inter · acento cian `#22D3EE`, segundo tono = `loss` `#F472B6`, fondo `#0B1020E6` | 600 × 130 |
| `esports` | Esports / Esports | Barra metálica con borde dorado, escudo para el ícono y nombre en grande. | Montserrat · acento dorado `#C8AA6E`, fondo `#16181DF0` | 620 × 130 |
| `glass` | Cristal / Glass | Tarjeta de vidrio con degradado, ícono redondeado y resumen de la sesión en una línea. | Poppins · acento violeta `#A78BFA`, fondo `#1E1B4BCC` | 560 × 120 |
| `split` | Modular / Split | Piezas separadas: ícono redondo, bloque de nombre/rango/LP y bloque de W/L. | Inter · acento dorado `#C8AA6E`, fondo `#0F1520E6` | 640 × 130 |

Reglas para los 4 (las mismas de AC-004-18/19):
- Respetan `visibleFields` (el orden de los bloques es fijo por diseño, como en `card`), los 5 colores,
  la fuente, el tamaño (escala en `em`), la alineación, sin clasificar, Master+ y nombres largos.
- `transparentBackground` quita el relleno del panel pero **conserva el marco** (borde, brillo o
  separaciones), que es lo que define cada estilo.
- Los segundos tonos salen de los colores existentes: neón = degradado `accent` → `loss`; cristal =
  degradado `background` → `accent`; metálico = brillo de `accent`. Sin campos nuevos en
  `WidgetColorsData`.
- Solo CSS: degradados, `clip-path`, sombras. **Sin imágenes nuevas** (los marcos se dibujan) y sin
  SVG de terceros; el arte del ícono es el ícono de perfil de Riot (`icon_url`).
- **"+12 / +24" de la hoja de referencia:** es el LP de la sesión, que llega con la 010
  (`session_lp_delta`, hoy siempre `null`). Mientras tanto ese lugar muestra la **racha** (▲ 4 / ▼ 2),
  como `compact-line`; cuando exista la 010 se podrá cambiar sin CR de contrato.

### Starters (007)
Cuatro archivos nuevos en `resources/templates/starters/{slug}.html|css`, escritos a mano para el motor
de la 008, que compilan con **0 diagnósticos** (mismo test que hoy).

### Specs que cambian
- **004:** AC-004-17 pasa a "8 templates"; nuevo **AC-004-25** con la tabla y las reglas de arriba; las
  4 entradas del picker caben en la grilla actual (2 × 4).
- **007:** AC-007-09 pasa a "8 starters".
- **006:** sin cambio de texto: la nube ya reparte los templates de `TEMPLATES`, ahora con 8.

## Impacto
- Backend: `TemplateSlug` + 4 casos; `TemplateFixtures` (nombres, descripciones, `defaultConfig`);
  `TemplateSeeder` crea las 4 filas (versión 1); 4 starters. Sin migraciones.
- Frontend: 4 componentes en `resources/js/render/templates/` (Preact/React compatibles, como los
  actuales), `TEMPLATES` y `OBS_SIZE`, `deck.ts` de la landing si lista slugs a mano, i18n. El bundle
  del render tiene que seguir < 60 KB gz (hoy 12,5 KB).
- Tests: snapshots de cada template en los casos de AC-004-18 (con rango, Master+, sin clasificar,
  racha 0, nombre largo, fondo transparente), starters compilan, fixtures y `StubRoutesTest` con 8.
- Tipo de cambio SemVer: **minor** (solo se agregan valores a un enum).
- ¿Rompe fixtures/stubs? No; se extienden.
- **Visto bueno visual:** como los 4 actuales, los diseños nuevos quedan pendientes del OK del dueño
  (captura de cada uno en la preview del editor y en OBS).

## Alternativas consideradas
- **Solo starters de código:** más rápido, pero solo lo aprovecha quien edita código. Descartado por el
  dueño.
- **Imágenes de marco (PNG/SVG):** más fieles a la hoja (sobre todo el 04 RPG), pero suman peso, no
  cambian de color con la configuración y el sanitizador no deja SVG en el código. Descartado; por eso
  el 04 queda fuera.
- **Campo de color extra ("acento 2"):** daría más control al neón y al cristal, pero cambia
  `WidgetColorsData` para todos los templates. Se deriva de los colores existentes.

## Resolución (la llena el orquestador)
Aprobado por el dueño del producto el 2026-12-21. Implementación en la rama `feat/cr-005-templates`.

**Aplicado (2026-12-21):** enum `TemplateSlug` +4 (`neon`, `esports`, `glass`, `split`), `TemplateFixtures`, `TemplateSeeder`, 4 componentes en `resources/js/render/templates/` con su `OBS_SIZE`, 4 starters en `resources/templates/starters/`, orden del mazo de la landing y tipos regenerados. El stub del render acepta `?template={slug}` y `?custom=1&starter={slug}` para revisar cada diseño. Bundle del render: 14,7 KB gz (límite 60 KB). Pest 912 · Vitest 230 · e2e 19/19 (`--workers=1`). Visto bueno visual del dueño: pendiente.
