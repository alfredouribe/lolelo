# 004 — Tareas

## [SHARED]
- [ ] Dirección de arte de los 4 templates — Q-004-3. *Propuesta implementada (2026-12-20, sin referencias visuales): pendiente del visto bueno del producto; ajustes = cambios en `render/templates/` + snapshots.*
- [x] Stubs `dashboard` (`WidgetFixtures::dashboard()` / `emptyDashboard()`), `widgets.create|edit`, `players.lookup`. *(orquestador, Fase 0 + CR-002)*

## [BE]
- [x] Migraciones `templates`, `widgets` + modelos con casts. — BR-004-2
- [x] `TemplateSeeder` desde `TemplateFixtures` + test de igualdad. — AC-004-17
- [x] `WidgetPolicy` + tests 404. — AC-004-16
- [x] `PublicToken::generate()` + test de unicidad/longitud. — AC-004-09
- [x] `WidgetPresenter` (summary/detail, `publicUrl` en dominio render).
- [x] `DashboardController` + contrato. — AC-004-01..03
- [x] `WidgetController@create/edit` con `WidgetFormPageData` + contrato. — AC-004-04
- [x] `WidgetController@store` (límite, `ResolvePlayer`, token). — AC-004-09/11, BR-004-1, AC-004-22
- [x] `WidgetController@update` (incl. pausar, cambio de jugador). — AC-004-10/14/23
- [x] `WidgetController@destroy`. — AC-004-15

## [FE]
- [x] `render/templates/styles.ts` + `labels.ts` + Vitest. — AC-004-18
- [x] Parts compartidos (Emblem, RankLabel, WinLoss, Winrate, Streak, ProfileIcon). — AC-004-18/19
- [x] Template `compact-line` + Vitest con 4 fixtures. — AC-004-17/18
- [x] Template `card` + Vitest. — AC-004-17/18
- [x] Template `badge-only` + Vitest. — AC-004-17/18
- [x] Template `vertical` + Vitest. — AC-004-17/18
- [x] Fuentes woff2 + `widget-fonts.css`. — D-12
- [x] `Dashboard/Index` con `WidgetCard`, `CopyButton`, estados vacíos. — AC-004-01..03
- [x] `lib/riotId.ts` (`parseRiotId`) + Vitest (movido desde 002). — AC-004-20
- [x] `PlayerSearch` (Riot ID + servidor + buscar, estados y errores, texto de confianza). — AC-004-20/21/23
- [x] `WidgetEditor` layout + `TemplatePicker` (cambio de template). — AC-004-04/05
- [x] Controles de config (FieldsChecklist, ColorInput, FontSelect, SizeSelect, AlignToggle, switch fondo, locale). — AC-004-06
- [x] `WidgetPreview` con damero, estados pending/stale/unavailable. — AC-004-07/08
- [x] Guardado create/update con errores por campo; aviso de contraste; cambios sin guardar. — AC-004-09..13
- [x] `ObsUrlPanel`. — AC-004-09
- [x] Pausar y borrar con `ConfirmDialog`. — AC-004-14/15
- [x] Playwright (stub): flujo crear → buscar jugador → configurar → guardar → copiar URL.

## CR-005 (2026-12-21)
- [x] 4 templates nuevos (Neón, Esports, Cristal, Modular) — AC-004-17/25. Mismos `data-part` y pruebas compartidas que los 4 originales; sin `color-mix()` ni campos de color nuevos (el segundo tono sale de `win`/`loss`).
- El e2e de crear widget elige la plantilla con `/^Tarjeta/`: la descripción de Cristal también dice "Tarjeta".

## CR-006 (2026-12-21)
- [x] 6 templates temáticos (Engranajes, Abismo, Franjas, Forja, Circuito, Espectral) — AC-004-17/26. Comparten `parts/Themed.tsx` (distribución + `chamfer`/`chamferRing` con `evenodd` + `Shape`, que pone el brillo en un contenedor porque `clip-path` recorta el `drop-shadow`).
- La nube de la landing usa una selección fija de 8 (`deck.ts`); las pruebas de la nube usan `allTemplates` (14) del fixture de tests.
- Bundle del render: 18,8 KB gz (límite 60 KB).

## Notas de implementación (2026-12-20)
- **AC-004-14 (pausar desde la tarjeta del dashboard): solo desde el editor.** `WidgetSummaryData` no trae `config`, así que la tarjeta no puede armar el `WidgetUpsertData` completo que exige `widgets.update`. Para hacerlo desde la tarjeta hace falta un CR (p. ej. `PATCH /widgets/{widget}/active`).
- **`widgets-sync`** (1/min por jugador) se aplica dentro de `WidgetSyncController`, después de la policy: el middleware `throttle` corre antes del route model binding y no conoce el jugador. Mismo comportamiento que la tabla de limiters del contrato.
- **Emblemas:** `DataDragon::emblemUrl()` usa `ranked-mini-crests/{tier}.svg` de CommunityDragon (~2 KB, vectorial). Los PNG `ranked-emblem` (2560×1440, emblema en 1/5 del lienzo) eran pesados para OBS y se veían diminutos.
- Sin `color-mix()` en los templates: el Chromium embebido de OBS (CEF) es anterior; se usa hex con alfa (`withAlpha`).
- Normalización del Riot ID movida a los DTOs (`NormalizesRiotId::prepareForPipeline`), así aplica igual en `players.lookup`, `widgets.store/update` y `landing.try`.
- Fuentes: `@fontsource/*` (OFL) copiadas a `public/fonts` con `scripts/copy-fonts.mjs`.
