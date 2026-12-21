# CR-006 — Seis templates temáticos (y sus starters de código)

- **Autor:** orquestador
- **Fecha:** 2026-12-21
- **Feature(s) afectada(s):** 004-widgets-templates (templates de sistema), 007-custom-code-editor (starters), 006-landing-preview (la nube)
- **Estado:** aprobado (2026-12-21) — contrato v0.4.0 → **v0.5.0**

## Motivo
El dueño mandó una segunda hoja de referencia ("Elo tracker templates — 6 thematic UI concepts") y
decidió (2026-12-21):
- **Cuáles:** los 6.
- **Cómo:** **todos solo con CSS**, igual que CR-005. Se aceptó que los marcos ilustrados (engranajes,
  púas, piedra, llamas) quedan como aproximación: la paleta y la silueta se parecen, el detalle pintado
  no.
- Cada uno como **template de sistema** y como **starter de código**, igual que CR-005.

## Cambio propuesto

### Contrato
```php
// después (solo se agregan valores, al final)
enum TemplateSlug: string {
    // … los 8 actuales …
    case Clockwork = 'clockwork';  // hoja 2 · 1: latón con engranajes y gemas
    case Abyss = 'abyss';          // hoja 2 · 2: púas violetas
    case Stripes = 'stripes';      // hoja 2 · 3: franjas inclinadas
    case Forge = 'forge';          // hoja 2 · 4: piedra y brasas
    case Circuit = 'circuit';      // hoja 2 · 5: marco rojo tecnológico
    case Spectral = 'spectral';    // hoja 2 · 6: niebla verde, cadenas y torres
}
```
Ningún DTO cambia de forma; `templates`, `starters` y `TemplateFixtures` pasan de 8 a 14. TS: la unión
`TemplateSlug` gana 6 valores.

### Los 6 diseños (nombres de UI en es / en)
| Slug | Nombre | Cómo se dibuja (solo CSS) | Default | OBS (md) |
|---|---|---|---|---|
| `clockwork` | Engranajes / Clockwork | Marco de latón biselado con remaches; ícono dentro de un anillo dentado (engranaje con `repeating-conic-gradient` + `mask`); dos medios engranajes asomando a la izquierda; gemas en rombo con brillo en las esquinas. | Montserrat · acento azul cristal `#38BDF8`, fondo `#14161CF0` | 680 × 150 |
| `abyss` | Abismo / Abyss | Panel con borde de púas (`clip-path` dentado) en dos capas violetas con brillo; remolino (`conic-gradient`) en la esquina derecha; ícono en anillo oscuro. | Inter · acento violeta `#A855F7`, fondo `#0E0A1AF0` | 680 × 150 |
| `stripes` | Franjas / Stripes | Panel oscuro inclinado con barras sesgadas arriba y abajo (acento y un segundo tono lavanda); ícono recortado en diagonal. | Bebas Neue · acento naranja `#F59E0B`, fondo `#0F1220F0` | 660 × 140 |
| `forge` | Forja / Forge | Marco de bloques de piedra (degradados con juntas) con runas talladas (formas CSS, no caracteres) y brasas: resplandor naranja en la base y chispas. | Montserrat · acento brasa `#F97316`, fondo `#1A1412F0` | 680 × 150 |
| `circuit` | Circuito / Circuit | Doble marco rojo con esquinas cortadas, pestaña inferior con la cola (`SOLO/DÚO ///`) y rejilla de ventilación. | Inter · acento rojo `#EF4444`, fondo `#0D0A0FF0` | 660 × 150 |
| `spectral` | Espectral / Spectral | Niebla verde agua (radiales difuminados) alrededor del panel, cadena (`repeating-linear-gradient`) colgando y silueta de torres (`clip-path`) a la derecha. | Poppins · acento verde agua `#2DD4BF`, fondo `#08141AF0` | 680 × 150 |

Reglas para los 6 (además de las de AC-004-18/19 y CR-005):
- **Material fijo, color del usuario:** cada tema tiene un **material** que no cambia con la config
  (latón en `clockwork`, piedra en `forge`, metal oscuro en el resto). El `acento` del usuario controla
  lo que brilla: gemas, púas, franjas, brasas, niebla, rango y racha. `text`, `background`, `win` y
  `loss` funcionan como en los demás. Es lo único nuevo respecto a CR-005, que derivaba todo de los 5
  colores. Sin campos nuevos en `WidgetColorsData`.
- **Segundo tono:** donde la hoja usa dos colores (lavanda en `stripes`), sale de `text` con alfa.
- **Sin marcas de Riot:** nada del logo de League of Legends ni de la línea de skins "PROJECT". La
  pestaña de `circuit` muestra la cola (`queue_label`). Nombres genéricos, sin nombres de regiones del
  juego.
- **Sin animación:** brasas, niebla y gemas son estáticas (cuidar la CPU en OBS), como los demás.
- **Sin fuentes nuevas:** solo las 5 de `FontFamily`.
- **"+15 LP" de la hoja:** igual que en CR-005, ese lugar muestra la **racha** hasta que la 010 traiga
  `session_lp_delta`.
- `transparentBackground` quita el relleno del panel y **conserva el marco y los adornos**.
- Los adornos que salen del panel (engranajes, púas, torres, niebla) caben dentro del tamaño OBS
  sugerido: no se recortan en la fuente de navegador.

### Starters (007)
Seis archivos nuevos en `resources/templates/starters/{slug}.html|css`, que compilan con **0
diagnósticos**. Los starters usan colores fijos en el CSS (como los actuales), así que ahí el material
y el acento son libres.

### Specs que cambian
- **004:** AC-004-17 pasa a "14 templates"; nuevo **AC-004-26** con la tabla y las reglas de arriba. El
  picker pasa de 4 a 7 filas en la grilla de 2 columnas, con scroll propio si no cabe en la columna de
  controles.
- **007:** AC-007-09 pasa a "14 starters".
- **006:** la nube de la landing **no** muestra los 14 (se satura): queda una selección fija de 8
  (`card`, `clockwork`, `neon`, `abyss`, `esports`, `spectral`, `glass`, `circuit`) en `deck.ts`.

## Impacto
- Backend: `TemplateSlug` + 6 casos; `TemplateFixtures`; `TemplateSeeder` (6 filas, versión 1); 6
  starters. Sin migraciones.
- Frontend: 6 componentes en `resources/js/render/templates/`, `TEMPLATES` y `OBS_SIZE`, `deck.ts`,
  scroll del picker si hace falta. El bundle del render sigue < 60 KB gz (hoy 14,7 KB; estimado ~22 KB).
- Tests: los casos compartidos de `templates.test.tsx` cubren los 6 (data-part, emblema, fallback,
  variables, campos ocultos, sin clasificar); conteos de Pest de 8 a 14; e2e sin cambios.
- Tipo de cambio SemVer: **minor** (solo se agregan valores a un enum).
- ¿Rompe fixtures/stubs? No; se extienden (el stub `?template={slug}` ya sirve).
- **Visto bueno visual:** te paso capturas de los 6 junto a la hoja para que compares.

## Alternativas consideradas
- **Por fases (CSS ahora y arte después):** más fiel en 4 de los 6, pero necesitaba arte propio y un CR
  de assets. Descartado por el dueño.
- **Colores 100 % del usuario (sin material fijo):** latón o piedra recoloreados con el acento dejan de
  parecer latón o piedra. Se propone material fijo y acento libre.
- **Fuente "de fantasía" (tipo Cinzel) para `clockwork` y `forge`:** acercaría el estilo, pero cambia
  `FontFamily` y pesa ~30 KB más por fuente. Fuera de este CR; se puede pedir aparte.

## Resolución (la llena el orquestador)
Aprobado por el dueño del producto el 2026-12-21. Implementación en la rama `feat/cr-006-themed-templates`.

**Aplicado (2026-12-21):** enum `TemplateSlug` +6, `TemplateFixtures` (helper `themed()` compartido con los de CR-005), `TemplateSeeder`, 6 componentes sobre `parts/Themed.tsx`, `OBS_SIZE`, selección de 8 en `deck.ts`, 6 starters y tipos regenerados. Bundle del render: 18,8 KB gz (límite 60 KB). Pest 918 · Vitest 302 · e2e 19/19 (`--workers=1`). Visto bueno visual del dueño: pendiente.
