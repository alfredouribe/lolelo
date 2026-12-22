# CR-011 — Lighthouse, SEO (también para LLMs) y textos legales

- **Autor:** orquestador
- **Fecha:** 2026-12-21
- **Feature(s) afectada(s):** 006-landing-preview (AC-006-09, AC-006-10, AC-006-18); 001 (BR-001-2); deploy
- **Estado:** aplicado (v0.9.0)

## Motivo
- **Lighthouse móvil de `home`, medido con gzip el 2026-12-21:** Performance **54** (era 82 antes del hero de
  CR-003), Accessibility 93, Best Practices 100, SEO 100.
  - El LCP (5.4 s) es el título del hero, y el 89 % es espera de render: la página se pinta en el navegador
    después de 174 KB de JS.
  - La nube carga ~900 KB de imágenes en el arranque (íconos de perfil de Riot de 100–150 KB que se ven a
    ~11 px) y 135 KB de fuentes, que compiten con el JS.
  - TBT 750 ms.
- **Accesibilidad:** las tarjetas de la nube tienen un nombre accesible distinto de su texto visible, y las
  vistas previas de plantillas en el formulario fallan contraste.
- **SEO:** la URL es la misma en es y en en (CR-007). Los buscadores sin `Accept-Language` solo ven inglés y
  no hay forma de enlazar la versión en español. No hay `canonical`, `hreflang`, sitemap ni datos
  estructurados, y nada pensado para LLMs.
- **Legal:** los textos son borradores con el aviso "Texto provisional" y `[CORREO_DE_CONTACTO]`.

## Cambio propuesto

### 1. Rendimiento (meta: ≥ 90 en Performance y Accessibility, móvil, AC-006-09)
- **SSR de Inertia solo para páginas públicas** (`home`, `legal.terms`, `legal.privacy`): el HTML llega
  renderizado y el título del hero se pinta sin esperar al JS.
  - Bundle `resources/js/ssr.tsx` y proceso `php artisan inertia:start-ssr` bajo Supervisor en el VPS.
  - Si el proceso SSR no responde, Inertia entrega la página normal (render en el cliente). Nada se rompe.
  - El panel y el editor siguen sin SSR.
- **La nube espera:** las tarjetas se montan después del primer pintado, cuando el navegador queda libre
  (`requestIdleCallback`, con respaldo de 1.5 s), y entran con un fundido. Mientras tanto se ve el hero.
  Con `prefers-reduced-motion` aparecen sin fundido.
- `preconnect` a `ddragon.leagueoflegends.com` y `raw.communitydragon.org`.
- Las detecciones por media query arrancan con el valor del servidor y se corrigen en el cliente, para no
  provocar errores de hidratación.

### 2. Accesibilidad
- Tarjetas de la nube: el nombre accesible vive en un texto oculto (`sr-only`) y la vista previa queda
  `aria-hidden`.
- Vistas previas decorativas de plantillas (selector del formulario): `aria-hidden`. El nombre de la plantilla
  sigue en la etiqueta.

### 3. SEO y LLMs
- **Idioma por URL además del navegador:** `?lang=es` / `?lang=en` en `home` fuerza ese idioma para esa
  petición, por encima de la cookie (no la cambia). `/` sigue igual que en CR-007.
- **En `<head>`** (renderizado en el servidor):
  - `canonical` de cada variante.
  - `hreflang` es, en y `x-default` → `/`.
  - `og:locale`.
  - Título y descripción por idioma.
  - JSON-LD: `WebSite`, `Organization` (logo) y `WebApplication` (gratis, categoría multimedia, idiomas)
    más `FAQPage` con las preguntas de la landing.
  - Las páginas legales también llevan título, descripción y `canonical`.
- **`/sitemap.xml`**: `home` en es y en (con alternates) y las dos páginas legales.
- **`robots.txt`**:
  - Permite todo lo público, incluidos explícitamente los rastreadores de IA (GPTBot, ClaudeBot,
    PerplexityBot, Google-Extended, CCBot).
  - Excluye `/dashboard`, `/widgets`, `/profile` y `/auth`.
  - Enlaza el sitemap.
- **`/llms.txt`** (formato llmstxt.org): qué es ShowmElo, para quién, cómo se usa en 3 pasos, plantillas, lo
  que no hace (no pide contraseña, no es de Riot), preguntas frecuentes y enlaces. En inglés, con un
  resumen en español.
- El dominio del render ya manda `noindex` y se queda así.

### 4. Textos legales (AC-006-10)
- Términos y Aviso de privacidad completos para ShowmElo. Están escritos para México (LFPDPPP: responsable,
  finalidades, derechos ARCO, transferencias, cambios) a partir de lo que la app guarda de verdad.
  - Contacto: el correo del dueño (`CONTACT_EMAIL` en `LegalPage.tsx`).
- Se quita el aviso "Texto provisional". Siguen siendo textos redactados por ingeniería, **no revisados por
  un abogado**. La recomendación es que alguien con formación legal los lea antes de crecer.
- Siguen en español para visitantes (BR-001-2).

## Impacto
- Backend: `SetLocale` (`?lang`), `SeoController` (sitemap), vistas, `config/inertia.php` (SSR solo en rutas
  públicas), JSON-LD en la vista de la landing.
- Frontend: `ssr.tsx`, `vite.config.ts` (entrada SSR), `HeroCloud`/`CardCloud` (montaje diferido),
  `useMediaQuery`, textos legales.
- Deploy: `deploy/supervisor/lolelo-ssr.conf`, `npm run build` incluye el SSR, pasos en
  `docs/deploy/README.md`.
- Contrato: rutas `seo.robots`, `seo.sitemap` y `seo.llms`, y parámetro `?lang` en `home`. SemVer **minor**
  (0.9.0).
- ¿Rompe fixtures/stubs? No.

## Alternativas consideradas
- **Sin SSR (solo diferir la nube):** mejora el TBT y el peso, pero el título sigue esperando al JS. El LCP
  difícilmente baja de ~3 s en móvil lento.
- **HTML estático del hero en Blade:** duplica el marcado del hero y se desincroniza.
- **Subcarpetas `/es` y `/en`:** mejor para SEO a largo plazo, pero cambia todas las URLs y CR-007. `?lang`
  logra el `hreflang` sin mover nada.

## Resolución (la llena el orquestador)

- **2026-12-21:** aplicado en v0.9.0. SSR con `App\Inertia\PublicPagesSsrGateway` (decisión D-18).
- **Lighthouse 12.8, móvil, gzip** (proxy local sobre `artisan serve`, TTFB ~545 ms):
  - `home` (es): Performance **89–91** (antes 54), Accessibility **100**, Best Practices 100, SEO 100. FCP 2,4 s,
    LCP 2,8 s (antes 5,4 s), TBT 70–170 ms (antes 750 ms).
  - `home?lang=en`: 92. `/legal/privacy`: 98. Escritorio: 99.
- **Extras que no estaban en la propuesta:**
  - El título del hero usa Inter (`swap`, precargada): las fuentes de los widgets son `block` y lo escondían.
  - `fitName` agrupa lecturas y escrituras en un solo frame (provocaba layouts forzados).
  - La nube monta 2 vistas previas por hueco libre. Las miniaturas del selector se montan cerca del viewport.
  - `content-visibility: auto` bajo el hero.
  - `robots.txt` pasa de archivo estático a ruta (`seo.robots`), para que el sitemap lleve el dominio real.
  - HTTP/2 documentado en el runbook.
- **Pendiente fuera del código:**
  - ~~Crear el buzón de contacto~~: se usa el correo personal del dueño (2026-12-21).
  - La LFPDPPP pide el nombre y el domicilio del responsable en el aviso de privacidad; hoy dice "ShowmElo".
  - Que un abogado revise los textos.
  - En el VPS: instalar `lolelo-ssr.conf` (runbook §9).
