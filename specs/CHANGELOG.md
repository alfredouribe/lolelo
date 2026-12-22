# Changelog del contrato y las specs

Formato: [SemVer](https://semver.org/lang/es/). Ver regla C-CON-5 en la constitución.

## [0.9.0] — 2026-12-21 — ✅ APROBADO ([CR-011](change-requests/CR-011-lighthouse-seo-legal.md))

Lighthouse ≥ 90 en móvil, SEO pensado también para LLMs y textos legales completos. Cambio *minor*: rutas nuevas y un parámetro opcional.

### Añadido
- Rutas `seo.robots` (`/robots.txt`, antes archivo estático), `seo.sitemap` (`/sitemap.xml`) y `seo.llms` (`/llms.txt`).
- `home?lang=es|en`: idioma por URL, por encima de la cookie, sin cambiarla.
- 006: SSR de las páginas públicas, `canonical`, `hreflang`, `og:locale` y JSON-LD (AC-006-09).

### Cambiado
- 006: AC-006-09 (Lighthouse medido y extras de SEO), AC-006-10 (textos legales completos, sin aviso de borrador), AC-006-18 (`?lang`).

## [0.8.1] — 2026-12-21 — ✅ APROBADO ([CR-010](change-requests/CR-010-showmelo-brand.md))

Marca ShowmElo (`showmelo.site`): nombre, logo, íconos, imagen para compartir y paleta oficial en la web. Cambio *patch*: sin cambios de DTOs ni rutas.

### Cambiado
- `[NOMBRE_PRODUCTO]` → ShowmElo en specs y stub. Ejemplos de dominio de producción → `showmelo.site` / `render.showmelo.site`.
- Paleta de la web: tokens `brand-*` (Violet / Lavender) e `ink-*` (Obsidian / Graphite), decisión D-17.

## [0.8.0] — 2026-12-21 — ✅ APROBADO ([CR-009](change-requests/CR-009-name-fit-and-scale.md))

El Riot ID se encoge para caber antes de recortarse, y su tamaño se elige con un deslizador. Cambio *minor*: campo nuevo con valor por defecto.

### Añadido
- `WidgetConfigData.nameScale: int` (50..150, paso 5, por defecto 100).
- 004: AC-004-27 (escala del nombre) y AC-004-28 (deslizador en el editor).

### Cambiado
- 004: AC-004-18, los nombres largos se reducen hasta el 65 % antes del ellipsis.

## [0.7.0] — 2026-12-21 — ✅ APROBADO ([CR-008](change-requests/CR-008-overlay-brand-flip.md))

Firma en el overlay: el widget gira de vez en cuando y muestra el nombre y el host del sitio. Cambio *minor*: campo nuevo.

### Añadido
- `WidgetRenderData.brand: RenderBrandData { name, host, everySeconds, showSeconds }` en `render.show` y `render.data`.
- 005: AC-005-16. 004: aviso `obs.brand` en el panel de OBS.

## [0.6.0] — 2026-12-21 — ✅ APROBADO ([CR-007](change-requests/CR-007-browser-language.md))

La landing sale en el idioma del navegador (es / en) y tiene un selector de idioma. Cambio *minor*: ruta nueva.

### Añadido
- Ruta `POST /locale` (`locale.update`, solo invitados) con `UpdateLocaleData { locale: Locale }` → cookie `locale`.
- 006: AC-006-18 (reglas de idioma de la landing) y AC-006-19 (selector). 001: nota en BR-001-2 (el resto sigue en `es` para visitantes).

## [0.5.0] — 2026-12-21 — ✅ APROBADO ([CR-006](change-requests/CR-006-themed-templates.md))

Seis templates temáticos de sistema, cada uno también como starter de código. Cambio *minor*: solo se agregan valores.

### Añadido
- `TemplateSlug`: `clockwork`, `abyss`, `stripes`, `forge`, `circuit`, `spectral` (al final). `TemplateFixtures`, el seeder, `templates` y `starters` pasan de 8 a 14.
- 004: AC-004-17 (14 templates) y AC-004-26 (material fijo + `accent`). 007: AC-007-09 (14 starters). 006: la nube muestra una selección fija de 8.

## [0.4.0] — 2026-12-21 — ✅ APROBADO ([CR-005](change-requests/CR-005-more-system-templates.md))

Cuatro templates de sistema nuevos, cada uno también como starter de código. Cambio *minor*: solo se agregan valores.

### Añadido
- `TemplateSlug`: `neon`, `esports`, `glass`, `split` (al final). `TemplateFixtures`, el seeder de `templates`, `WidgetFormPageData.templates` y `starters` pasan de 4 a 8.

## [0.3.0] — 2026-12-21 — ✅ APROBADO ([CR-004](change-requests/CR-004-custom-code.md))

Modo código (specs 007, 008, 009 aprobadas el mismo día). Cambio *minor*: todo es aditivo.

### Añadido
- Rutas `widgets.preview` (JSON) y `widgets.revisions.show` (JSON); limiter `widgets-preview` (60/min por usuario).
- DTOs `CustomPreviewRequestData`, `CustomPreviewData`, `CodeDiagnosticData`, `CodeStarterData`, `CodeRevisionSummaryData`, `CodeRevisionData`, `TemplateVariableDocData`, `TemplateFilterDocData`; enum `WidgetMode`; `ErrorCode` `CUSTOM_CODE_DISABLED`, `TEMPLATE_INVALID`.
- Campos: `WidgetDetailData.mode|customHtml|customCss|codeRevision`, `WidgetSummaryData.mode`, `WidgetFormPageData.customCodeEnabled|starters|revisions|templateVariables|templateFilters`, `WidgetUpsertData.mode|customHtml|customCss` (`templateSlug` pasa a requerido solo en modo plantilla), `WidgetRenderData.customHtml|customCss|customHash`.
- Tabla `widget_code_revisions`; columnas `widgets.compiled_css|compiled_ast|code_revision`.
- Interruptor global `CUSTOM_CODE_ENABLED` (config `features.custom_code`).

### Nota de implementación
Los DTOs nuevos e independientes se crean con 008; los campos nuevos de DTOs existentes llegan con la feature que los llena (009: render; 007: editor), para no publicar campos sin productor.

## Spec 006 — 2026-12-21 — ✅ APROBADO ([CR-003](change-requests/CR-003-landing-orbiting-hero.md)) · contrato sin cambios (sigue 0.2.0)

Hero de la landing con nube orbital de widgets en vivo y modal de preview. AC-006-01 reescrito; nuevos AC-006-13..17; se retira la galería de 4 templates. Sin cambios en DTOs, rutas ni fixtures.

## [0.2.0] — 2026-12-20 — ✅ APROBADO ([CR-002](change-requests/CR-002-players-inside-widgets.md))

El jugador vive dentro del widget: nadie "vincula" cuentas. Cambio incompatible publicado como 0.2.0 (contrato en 0.x, sin consumidores en producción).

### Eliminado
- Feature **002 riot-account-link** (retirada) y sus rutas `riot-accounts.index|store|destroy|verification.start|verification.check|sync|variables`.
- DTOs `RiotAccountData`, `RiotAccountVerificationData`, `RiotAccountSummaryData`, `RiotAccountsPageData`, `LinkRiotAccountData`, `VariablesPreviewQueryData`, `VariablesPreviewData`; fixture `RiotAccountFixtures`.
- `ErrorCode`: `RIOT_ACCOUNT_ALREADY_LINKED`, `RIOT_ACCOUNT_LIMIT_REACHED`, `VERIFICATION_NOT_STARTED`, `VERIFICATION_EXPIRED`, `VERIFICATION_ICON_MISMATCH`, `VERIFICATION_TAKEN`.
- `LimitsData.maxRiotAccounts`, `LimitsData.riotAccountsCount`; limiter `riot-link`.
- Tabla `riot_accounts` (con verificación y `verified_puuid`). D-07 y D-08 quedan reemplazadas.

### Añadido
- Tabla `players` (caché compartida sin dueño, `unique(puuid, platform)`); `widgets.player_id` (`restrictOnDelete`); snapshots y partidas por `player_id`.
- Rutas `players.lookup` (JSON) y `widgets.sync`. DTOs `PlayerData`, `PlayerLookupQueryData`, `PlayerLookupData`; fixture `PlayerFixtures`.
- Limiters `players-lookup` (30/min por usuario) y `widgets-sync` (1/min por jugador).
- 004: AC-004-20..24 (buscador de jugador). 003: BR-003-5 (antes BR-002-6).

### Cambiado
- `WidgetSummaryData.riotAccount` → `player: PlayerData`; `WidgetDetailData.riotAccountId` → `player: PlayerData`.
- `WidgetFormPageData.riotAccounts` → `platforms` + `defaultPlatform`; `DashboardPageData` sin `riotAccounts`.
- `WidgetUpsertData.riotAccountId` → `gameName`, `tagLine`, `platform` (resuelto al guardar).
- `SyncRiotAccountJob` → `SyncPlayerJob`. Verificación por ícono → backlog de Fase 3.

## [0.1.0] — 2026-11-16 — ✅ APROBADO

Aprobado por el dueño del producto el 2026-11-16 (redactado el 2026-11-15): constitución, glosario, modelo de datos, contrato, decisiones y specs 001–006. Se aceptan las desviaciones de abajo y las propuestas de las preguntas abiertas; las que dependen de producto (dominio, dirección de arte, copy, límites de la production key) quedan pendientes sin bloquear.

### Cambiado al aprobar
- **D-02: MySQL 8 en lugar de PostgreSQL 16** (alineado con Prixma y Laragon). La regla "un solo verificado por puuid" pasa de índice parcial a columna generada `riot_accounts.verified_puuid` + `unique`. Sin impacto en DTOs ni tipos TS.
- **D-01: Laravel 12** (bajado desde 13) para alinear versiones con Prixma. Sin impacto en DTOs ni tipos TS.

### Borrador original (2026-11-15)

### Añadido
- Constitución, glosario, modelo de datos, decisiones de arquitectura.
- Specs completas (spec/plan/tasks) de 001–006; borradores de 007–010 y backlog de Fase 3.
- Contrato de Fase 1 (`contract.md`), DTOs en `app/Data/`, enums en `app/Data/Enums/`, fixtures en `app/Data/Fixtures/`, tipos TS generados en `resources/js/types/generated.ts`.

### Desviaciones respecto al brief original (aprobadas)
- **Nueva tabla `match_results`** (003) para calcular rachas y, en Fase 2, sesiones. La Riot API no da rachas (solo `hotStreak` booleano).
- **`riot_accounts`**: unicidad `(user_id, puuid)` en lugar de "puuid único por plataforma" (ver D-07). Nuevas columnas `verification_requested_at`, `profile_icon_id` renombrado de `summoner_icon_id` (nombre que usa Riot). `region` se deriva de `platform` pero se persiste por conveniencia.
- **`templates.html` / `templates.css` nullable** en Fase 1: los templates de sistema son componentes del entry `render` (D-04).
- **`widgets.locale`** dentro de `config` para etiquetas del widget ("Platino IV" vs "Platinum IV").
- **`widgets.last_viewed_at`** para decidir el TTL de caché (cuenta "activa").
