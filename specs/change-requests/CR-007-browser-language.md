# CR-007 — Landing en el idioma del navegador (es / en)

- **Autor:** orquestador
- **Fecha:** 2026-12-21
- **Feature(s) afectada(s):** 006-landing-preview
- **Estado:** aprobado (2026-12-21) — contrato v0.5.0 → **v0.6.0**

## Motivo
El dueño pidió (2026-12-21) que la **landing** salga en español si el navegador está en español y en
inglés si no, **solo en la landing**. Hoy los visitantes siempre la ven en español (`SetLocale`,
BR-001-2). Los textos de la landing ya existen en los dos idiomas (`resources/js/i18n/{es,en}.ts`).

## Cambio propuesto

### Alcance
Solo la landing: la página `home` y su endpoint `landing.try` (el formulario "Pruébalo", para que sus
mensajes de error salgan en el mismo idioma que la página). **No cambia:** el panel, el editor, las
páginas legales y de error (siguen en español para visitantes), el idioma inicial de una cuenta
nueva (BR-001-2 sigue: `es`) ni el idioma de los widgets.

### Reglas para elegir el idioma de la landing (en este orden)
1. **Con sesión:** el idioma guardado del usuario, como hoy.
2. **Sin sesión, si eligió uno con el selector:** la cookie `locale` (`es` | `en`, 1 año).
3. **Sin sesión ni cookie:** la cabecera `Accept-Language` del navegador. Si prefiere español
   (cualquier variante: `es`, `es-MX`, `es-419`…) por encima del inglés → `es`; en cualquier otro caso
   → `en`. Se usa `Request::getPreferredLanguage(['en', 'es'])`, que respeta el orden y los pesos `q`.
   Ejemplos: `es-MX,es;q=0.9,en;q=0.8` → es · `en-US,es;q=0.5` → en · `pt-BR` → en · sin cabecera → en.
4. La respuesta lleva `Vary: Accept-Language` para que ningún caché sirva un idioma a quien pidió otro.

### Selector
- En el pie de la landing, solo para visitantes: `Español · English`, con el idioma actual marcado.
- **Contrato, ruta nueva:** `POST /locale` (`locale.update`, solo invitados), body
  `{ locale: Locale }` → guarda la cookie y responde `302` a la landing. Locale inválido → 422.

## Impacto
- Backend: `SetLocale` aplica las reglas 2–4 solo en `home` y `landing.try`; `LocaleController` +
  `UpdateLocaleData`; ruta `locale.update`. Sin migraciones.
- Frontend: selector en el pie de la landing.
- Tests (Pest): tabla de cabeceras → idioma; la cookie gana a la cabecera; con sesión gana el idioma
  del usuario; `Vary`; `POST /locale`; las demás páginas de visitante siguen en español aunque la
  cabecera diga inglés. Vitest: selector. e2e: la landing con `locale: 'en-US'` sale en inglés.
- Tipo de cambio SemVer: **minor** (ruta nueva; ningún DTO cambia de forma).
- ¿Rompe fixtures/stubs? No. Los tests de la landing que esperan español mandan `Accept-Language: es`.

## Alternativas consideradas
- **Todo el sitio por navegador:** descartado por el dueño ("solo para la landing page").
- **Detectar con JavaScript** (`navigator.language`): la primera pintura saldría en un idioma y
  cambiaría al otro. En el servidor no parpadea.
- **Sin cabecera → español** (el público principal es LATAM): los buscadores y bots suelen no mandar la
  cabecera e indexarían la landing en español. Se propone inglés, como pidió el dueño.
- **Sin selector:** alguien de habla hispana con el navegador en inglés no podría cambiarla. Se propone
  el selector.

## Resolución (la llena el orquestador)
Aprobado por el dueño del producto el 2026-12-21. Implementación en la rama `feat/cr-007-landing-language`.

**Aplicado (2026-12-21):** `SetLocale` (reglas en `home` y `try.preview`, `Vary: Accept-Language`), `LocaleController` + `UpdateLocaleData`, ruta `locale.update` (guest), `LanguageSwitch` en el pie de la landing (vía `GuestLayout`/`Shell`/`SiteFooter`). En modo stub, los props compartidos de invitados usan el idioma resuelto (antes `es` fijo). Playwright corre con `locale: 'es-MX'` por defecto y un caso en `en-US`. Pest 936 · Vitest 303 · e2e 20/20.
