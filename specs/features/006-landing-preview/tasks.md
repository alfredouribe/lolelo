# 006 — Tareas

## [SHARED]
- [ ] Copy de la landing, nombre del producto, textos legales y aviso Riot exacto. *(producto)* — Q-006-2, AC-006-10/11
- [ ] Stubs `home` (`LandingFixtures::page()`) y `try.preview` (`LandingFixtures::tryPreview()`, `?fail=404|429|503`). *(orquestador, Fase 0)*

## [BE]
- [ ] `LandingController` + `config/landing.php` (sampleVariables) + contrato. — AC-006-01
- [ ] `BuildTryPreview` con cachés y timeout total 6 s. — AC-006-04, BR-006-2
- [ ] `TryPreviewController` + mapeo de errores a `ErrorData`. — AC-006-05
- [ ] Limiter `try-preview` (min + día) y `hasHeadroom()`. — AC-006-06, BR-006-3
- [ ] Rutas `legal.*`. — AC-006-10
- [ ] Tests Pest de todos los casos.

## [FE]
- [ ] `Landing` layout + Hero + Features + FAQ + footer legal. — AC-006-01/08/11
- [ ] `TemplateShowcase` con `sampleVariables`. — AC-006-01
- [ ] `TryItForm` (parseo Riot ID, plataforma, cola, template, estados). — AC-006-02/05/12
- [ ] `TryItResult` con cambio de template local. — AC-006-03
- [ ] `tryDraft` + "Continuar donde quedaste" en dashboard. — AC-006-07
- [ ] Páginas `Legal/Terms`, `Legal/Privacy`. — AC-006-10
- [ ] SEO/OG + revisión Lighthouse. — AC-006-09
- [ ] Playwright (stub) del flujo de prueba.
