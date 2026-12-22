# Specs — ShowmElo

Fuente de verdad del proyecto (Spec-Driven Development). Si el código y una spec no coinciden, se corrige uno de los dos de forma explícita y se registra en [CHANGELOG.md](CHANGELOG.md).

## Tablero de estado

> Última actualización: **2026-12-21** · Contrato **v0.3.0**. Lo actualiza el orquestador cada vez que una spec o feature cambia de estado (y también la línea `> Estado:` al inicio de cada `spec.md`).

### Estados

| Estado | Significado | Pasa al siguiente cuando… |
|---|---|---|
| 📝 Borrador | Se está escribiendo; incompleta o con preguntas abiertas | No quedan preguntas abiertas → se entrega a revisión |
| 👀 En revisión | Completa, esperando aprobación del dueño del producto | El dueño la aprueba explícitamente |
| ✅ Aprobada | Congelada; se puede implementar. Cambios solo vía CR | Un agente toma la primera tarea |
| 🚧 En implementación | Hay tareas de `tasks.md` en curso | Todas las tareas `[x]` |
| 🧪 En QA | Código completo; verificando la Definition of Done y E2E contra backend real | Se cumple la DoD completa |
| 🏁 Terminada | DoD cumplida y mergeada a `main` | — |
| ⛔ Bloqueada | Depende de otra spec/feature no terminada (indicar cuál) | Se desbloquea la dependencia |

### Documentos base

| Documento | Contenido | Estado |
|---|---|---|
| [constitution.md](constitution.md) | Principios no negociables | ✅ Aprobado v0.1.0 |
| [glossary.md](glossary.md) | Términos del dominio | ✅ Aprobado v0.1.0 |
| [data-model.md](data-model.md) | Entidades, columnas, índices, relaciones | ✅ Aprobado v0.7.0 |
| [contract.md](contract.md) | Rutas, props Inertia, endpoints JSON, errores (Fases 1–2) | ✅ Aprobado v0.8.0 |
| [decisions.md](decisions.md) | Decisiones de arquitectura | ✅ Aprobado v0.1.0 |
| [CHANGELOG.md](CHANGELOG.md) | Historial de versiones del contrato y las specs | — |
| [change-requests/](change-requests/) | Solicitudes de cambio al contrato | CR-001 en pausa (magic link) · CR-002 ✅ aplicado en v0.2.0 (jugador dentro del widget) · CR-004 ✅ v0.3.0 (modo código) · CR-005 ✅ v0.4.0 (8 templates y 8 starters) · CR-006 ✅ v0.5.0 (14 templates y 14 starters) · CR-007 ✅ v0.6.0 (landing es/en según el navegador) · CR-008 ✅ v0.7.0 (firma que gira en el overlay) · CR-009 ✅ v0.8.0 (el nombre se ajusta y tiene tamaño propio) · CR-010 ✅ v0.8.1 (marca ShowmElo) · CR-011 ✅ v0.9.0 (Lighthouse, SEO/LLMs y textos legales) |

### Features

Columnas: **S** spec · **P** plan · **T** tasks escritos — **Apr** aprobada — **BE / FE** implementación — **Tests** verdes — **DoD** cumplida. Tareas = `[x]` / total en `tasks.md`.

| # | Feature | Fase | Estado | S | P | T | Apr | BE | FE | Tests | DoD | Tareas |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 000 | [foundations](features/000-foundations/tasks.md) | 0 | 🏁 Terminada | — | — | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | 15/15 |
| 001 | [auth-google](features/001-auth-google/spec.md) | 1 | 🚧 Implementada, en `main` (login real probado por el dueño 2026-12-21; falta cliente OAuth de prod con el deploy) | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☐ | 19/19 |
| ~~002~~ | [~~riot-account-link~~](features/002-riot-account-link/spec.md) | — | ⛔ Retirada (CR-002: fusionada en 003/004) | — | — | — | — | — | — | — | — | — |
| 003 | [riot-data-sync](features/003-riot-data-sync/spec.md) | 1 | 🚧 Implementada (verificada con API real; falta production key) | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☐ | 22/23 |
| 004 | [widgets-templates](features/004-widgets-templates/spec.md) | 1 | 🚧 Implementada, en `main` (14 templates tras CR-005/006; diseño pendiente de visto bueno) | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☐ | 28/29 |
| 005 | [public-render](features/005-public-render/spec.md) | 1 | 🚧 Implementada, en `main` (falta pasada manual en OBS, incluye el giro de CR-008) | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☐ | 18/19 |
| 006 | [landing-preview](features/006-landing-preview/spec.md) | 1 | 🚧 Implementada, en `main` (hero rehecho por CR-003; es/en según el navegador por CR-007; textos provisionales; Lighthouse 82, re-medir) | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☐ | 16/18 |
| 007 | [custom-code-editor](features/007-custom-code-editor/spec.md) | 2 | 🚧 Implementada, en `main` (render custom probado en OBS por el dueño 2026-12-21) | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☐ | 20/20 |
| 008 | [template-engine](features/008-template-engine/spec.md) | 2 | 🚧 Implementada, en `main` | ☑ | ☑ | ☑ | ☑ | ☑ | — | ☑ | ☐ | 10/10 |
| 009 | [sanitization-sandbox](features/009-sanitization-sandbox/spec.md) | 2 | 🚧 Implementada, en `main` · S-1 OK en OBS (2026-12-21) | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☑ | ☐ | 14/14 |
| 010 | [stream-session](features/010-stream-session/spec.md) | 2 | 📝 Borrador | ☑ | ☐ | ☐ | ☐ | ☐ | ☐ | ☐ | ☐ | — |
| — | [phase-3-backlog](features/phase-3-backlog.md) | 3 | 📝 Borrador | — | — | — | — | — | — | — | — | — |

### Próximo paso

1. ~~Dueño del producto: aprobar documentos base + 001–006.~~ ✅ Aprobado 2026-11-16.
2. ~~Orquestador: Fase 0 (000-foundations).~~ 🏁 Terminada 2026-11-16.
3. **Siguiente:** feature 001 (auth-google) — requiere `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` para probar contra Google real (en modo stub no hacen falta).

## Proceso

1. Ningún agente implementa algo que no esté en una spec **aprobada**.
2. `app/Data/` (DTOs del contrato), `app/Data/Enums/`, `app/Data/Fixtures/` y `specs/` solo los modifica el orquestador.
3. Cambios al contrato → `specs/change-requests/CR-NNN.md` usando [la plantilla](change-requests/CR-000-template.md). El orquestador aprueba, actualiza DTOs + `contract.md`, sube versión menor, regenera tipos (`php artisan typescript:transform`) y fixtures, y lo anota en el CHANGELOG.
4. Definition of Done (común a todas las features):
   - Spec cumplida (todos los criterios de aceptación verificados).
   - Tests verdes (Pest / Vitest / Playwright según corresponda).
   - Contrato validado (tests de contrato BE + `tsc --noEmit` FE + tipos generados al día en CI).
   - Sin TODOs bloqueantes.
   - `tasks.md` actualizado.
5. Al cierre de cada feature el orquestador corre la suite E2E contra backend real (`APP_STUBS=false`).

## Formato

- `spec.md`: Contexto y objetivo · Historias de usuario · Criterios de aceptación (Given/When/Then, con ID `AC-NNN-XX`) · Reglas de negocio (`BR-NNN-XX`) · Casos borde y errores · Fuera de alcance · Dependencias · Preguntas abiertas.
- `plan.md`: decisiones técnicas, endpoints, componentes, migraciones.
- `tasks.md`: checklist `[BE]` / `[FE]` / `[SHARED]`, tareas ≤ medio día, cada una referencia ACs.

Idioma: specs y UI en español (UI con claves i18n). Código, identificadores y commits en inglés.
