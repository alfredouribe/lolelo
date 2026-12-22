# CR-010 — Marca ShowmElo: nombre, logo y paleta oficial

- **Autor:** orquestador
- **Fecha:** 2026-12-21
- **Feature(s) afectada(s):** 001, 004, 005, 006 (toda la interfaz web); documentos base de `specs/`
- **Estado:** aprobado (implementado en `feat/cr-010-brand`, v0.8.1)

## Motivo
El producto ya tiene nombre, dominio y logo: **ShowmElo**, `https://showmelo.site/`. Los logos están en
`public/assets/images/{svg,png}`. Hoy la web muestra el nombre en texto ámbar, el modo stub dice
`[NOMBRE_PRODUCTO]`, no hay favicon SVG ni ícono de app, y la imagen para compartir (`og.png`) es la
provisional. La paleta en uso (ámbar sobre gris neutro) no es la oficial.

## Cambio propuesto

### 1. Nombre y dominio
- `APP_NAME=ShowmElo` en `.env.example`; `SharedFixtures` (stub) usa `ShowmElo`. Tu `.env` ya lo tiene.
- `specs/`: `[NOMBRE_PRODUCTO]` → ShowmElo. Ejemplos de dominio → `showmelo.site` y `render.showmelo.site`.
- La clave de `sessionStorage` `lolelo.tryDraft` pasa a `showmelo.tryDraft`. Aún no hay usuarios, así
  que nada se pierde.
- La firma del overlay (CR-008) sale sola como "ShowmElo · showmelo.site": usa `APP_NAME` y `APP_URL`.

### 2. Logo
| Lugar | Archivo |
|---|---|
| Encabezado (todas las páginas) | `showmelo-horizontal-color-fondo-oscuro.svg`, ~28 px de alto, `alt="ShowmElo"`, enlace al inicio |
| Pie de página | `simbolo-color.svg` junto al nombre |
| Pestaña del navegador | `favicon.svg` + `favicon.ico` (ya actualizado) + `favicon.png` |
| Ícono de app y acceso directo | `icono-app.png` como `apple-touch-icon` y en `site.webmanifest`; `theme-color` `#0D0D14` |
| Imagen al compartir (`og.png`, 1200×630) | Se regenera con `showmelo-completo.svg` (logo + "YOUR RANK. YOUR STYLE.") sobre Obsidian |

Los SVG se sirven tal cual desde `public/`, sin cambios a tus archivos.

### 3. Paleta oficial
Tokens de Tailwind en `resources/css/app.css` (`@theme`). Las clases `amber-*` pasan a `brand-*` y las
`neutral-*` a `ink-*`, con el mismo número de tono, así el cambio es mecánico y fácil de revisar:

| Token | Hex | Uso |
|---|---|---|
| `ink-950` **Obsidian** | `#0D0D14` | Fondo de la web |
| `ink-900` **Graphite** | `#17171F` | Tarjetas, paneles, menús |
| `ink-800` / `ink-700` | `#24242F` / `#3A3A48` | Bordes (derivados de Graphite) |
| `ink-500` / `ink-400` / `ink-300` | `#82829C` / `#A3A3B8` / `#D6D6E3` | Texto apagado, secundario y normal |
| `ink-100` | `#F4F4F8` | Texto fuerte |
| **White** | `#FFFFFF` | Títulos y texto sobre fondos de color |
| `brand-500` **Violet** | `#9B5DFF` | Botones principales, selección, foco, acentos |
| `brand-300` **Lavender** | `#C9B5FF` | Hover, enlaces y resaltes de texto |
| `brand-400`, `-600`… | Derivados de Violet | Hover del botón y fondos de aviso |

- **Accesibilidad (AA):** botón Violet con texto Obsidian, 4.98:1 (el texto blanco sobre Violet da 3.89 y
  no pasa). Violet como texto sobre Obsidian, 4.98:1; Lavender sobre Obsidian, 10.6:1.
- El rojo de errores se queda (`red-*`).
- **No cambian:** los colores de las 14 plantillas de widget ni sus valores por defecto (dorado `#C8AA6E`,
  etc.). Son del producto, no de la marca. El aspecto neutro de la firma del overlay toma Obsidian y Violet.

### 4. Lo que no entra aquí
Lighthouse, SEO, datos estructurados y `llms.txt` van en una CR aparte (siguiente paso). Esta CR
deja listos el nombre, el logo, los íconos y `og.png` que esa CR va a usar.

## Impacto
- Backend: `SharedFixtures`, `.env.example`, `app.blade.php` (favicon, manifest, theme-color).
- Frontend: `app.css` (tokens), reemplazo `amber→brand` / `neutral→ink` en componentes, `Shell` y
  `SiteFooter` con logo, `brand.ts` (aspecto neutro), clave de `tryDraft`, tests que miran el nombre o clases.
- Contrato: sin cambios en DTOs ni rutas. SemVer **patch** (0.8.1) por los documentos.
- ¿Rompe fixtures/stubs? No. Solo cambia el texto de `appName` en stub.

## Alternativas consideradas
- **Sobrescribir `amber`/`neutral` en el tema** sin tocar clases: menos diff, pero el código diría
  "amber" y pintaría violeta. Confunde.
- **Botón Violet con texto blanco:** es lo que se ve en el logo, pero no cumple AA (3.89:1). Para texto
  blanco haría falta un violeta más oscuro que no está en la paleta.

## Resolución (la llena el orquestador)
Aprobada por el dueño el 2026-12-21 (botones Violet con texto Obsidian). `ink-500` quedó en `#82829C` para que el
texto apagado pase AA también sobre Graphite (4.77:1).
