# 004 — Tareas

## [SHARED]
- [ ] Dirección de arte de los 4 templates (mockups) — bloquea tareas FE de templates. *(orquestador + producto)* — Q-004-3
- [ ] Stubs `dashboard` (`WidgetFixtures::dashboard()` / `emptyDashboard()`), `widgets.create|edit`. *(orquestador, Fase 0)*

## [BE]
- [ ] Migraciones `templates`, `widgets` + modelos con casts. — BR-004-2
- [ ] `TemplateSeeder` desde `TemplateFixtures` + test de igualdad. — AC-004-17
- [ ] `WidgetPolicy` + tests 404. — AC-004-16
- [ ] `PublicToken::generate()` + test de unicidad/longitud. — AC-004-09
- [ ] `WidgetPresenter` (summary/detail, `publicUrl` en dominio render).
- [ ] `DashboardController` + contrato. — AC-004-01..03
- [ ] `WidgetController@create/edit` con `WidgetFormPageData` + contrato. — AC-004-04
- [ ] `WidgetController@store` (límite, ownership, token). — AC-004-09/11, BR-004-1
- [ ] `WidgetController@update` (incl. pausar). — AC-004-10/14
- [ ] `WidgetController@destroy`. — AC-004-15

## [FE]
- [ ] `render/templates/styles.ts` + `labels.ts` + Vitest. — AC-004-18
- [ ] Parts compartidos (Emblem, RankLabel, WinLoss, Winrate, Streak, ProfileIcon). — AC-004-18/19
- [ ] Template `compact-line` + Vitest con 4 fixtures. — AC-004-17/18
- [ ] Template `card` + Vitest. — AC-004-17/18
- [ ] Template `badge-only` + Vitest. — AC-004-17/18
- [ ] Template `vertical` + Vitest. — AC-004-17/18
- [ ] Fuentes woff2 + `widget-fonts.css`. — D-12
- [ ] `Dashboard/Index` con `WidgetCard`, `CopyButton`, estados vacíos. — AC-004-01..03
- [ ] `WidgetEditor` layout + `TemplatePicker` (cambio de template). — AC-004-04/05
- [ ] Controles de config (FieldsChecklist, ColorInput, FontSelect, SizeSelect, AlignToggle, switch fondo, locale). — AC-004-06
- [ ] `WidgetPreview` con damero, estados pending/stale/unavailable. — AC-004-07/08
- [ ] Guardado create/update con errores por campo; aviso de contraste; cambios sin guardar. — AC-004-09..13
- [ ] `ObsUrlPanel`. — AC-004-09
- [ ] Pausar y borrar con `ConfirmDialog`. — AC-004-14/15
- [ ] Playwright (stub): flujo crear → configurar → guardar → copiar URL.
