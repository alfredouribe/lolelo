# Changelog del contrato y las specs

Formato: [SemVer](https://semver.org/lang/es/). Ver regla C-CON-5 en la constitución.

## [0.1.0] — 2026-11-16 — ✅ APROBADO

Aprobado por el dueño del producto el 2026-11-16 (redactado el 2026-11-15): constitución, glosario, modelo de datos, contrato, decisiones y specs 001–006. Se aceptan las desviaciones de abajo y las propuestas de las preguntas abiertas; las que dependen de producto (dominio, dirección de arte, copy, límites de la production key) quedan pendientes sin bloquear.

### Cambiado al aprobar
- **D-02: MySQL 8 en lugar de PostgreSQL 16** (alineado con Prixma y Laragon). La regla "un solo verificado por puuid" pasa de índice parcial a columna generada `riot_accounts.verified_puuid` + `unique`. Sin impacto en DTOs ni tipos TS.
- **D-01: Laravel 12** (bajado desde 13) para alinear versiones con Prixma. Sin impacto en DTOs ni tipos TS.

### Borrador original (2026-11-15)

### Añadido
- Constitución, glosario, modelo de datos, decisiones de arquitectura.
- Specs completas (spec/plan/tasks) de 001–006; borradores de 007–010 y backlog de Fase 3.
- Contrato de Fase 1 (`contract.md`), DTOs en `app/Data/`, enums en `app/Data/Enums/`, fixtures en `app/Data/Fixtures/`, tipos TS generados en `resources/js/types/generated.d.ts`.

### Desviaciones respecto al brief original (a aprobar)
- **Nueva tabla `match_results`** (003) para calcular rachas y, en Fase 2, sesiones. La Riot API no da rachas (solo `hotStreak` booleano).
- **`riot_accounts`**: unicidad `(user_id, puuid)` en lugar de "puuid único por plataforma" (ver D-07). Nuevas columnas `verification_requested_at`, `profile_icon_id` renombrado de `summoner_icon_id` (nombre que usa Riot). `region` se deriva de `platform` pero se persiste por conveniencia.
- **`templates.html` / `templates.css` nullable** en Fase 1: los templates de sistema son componentes del entry `render` (D-04).
- **`widgets.locale`** dentro de `config` para etiquetas del widget ("Platino IV" vs "Platinum IV").
- **`widgets.last_viewed_at`** para decidir el TTL de caché (cuenta "activa").
