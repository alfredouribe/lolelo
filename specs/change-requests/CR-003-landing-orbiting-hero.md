# CR-003 — Hero de la landing: nube orbital de widgets

- **Autor:** orquestador
- **Fecha:** 2026-12-21
- **Feature(s) afectada(s):** 006-landing-preview
- **Estado:** aprobado (2026-12-21) — sin cambio de contrato (sigue v0.2.0)

## Motivo
El dueño del producto pidió replicar el patrón visual "hero con nube orbital de tarjetas" descrito en
[`specs/hero-orbiting-card-cloud-prompt.md`](../hero-orbiting-card-cloud-prompt.md), antes de seguir con
el deploy. Cambia AC-006-01 (composición del hero y de la landing); el resto de la 006 no cambia.

## Cambio propuesto

### Adaptaciones al stack y al producto (decididas con el dueño el 2026-12-21)
| Prompt original | En lolelo | Por qué |
|---|---|---|
| ~34 screenshots de otros sitios | **Los 4 templates reales renderizados en vivo** (DOM), con jugadores de ejemplo de distintos rangos, colas y paletas | Sin peso de imágenes, nítido, siempre igual al producto |
| Modal con iframe, `npx … add` y "Open full page" | Modal con el **template en grande y en vivo** + "Probar con mi Riot ID" (cierra, baja a `#try` y deja ese template elegido en el formulario) + "Entrar con Google" (o "Ir a mi panel" con sesión) | El visitante no instala código: prueba y se registra |
| Galería de 4 templates debajo del hero | **Se quita**: la nube cumple esa función | Evitar repetir |
| Next.js, shadcn/ui, `motion` | Inertia + React, Tailwind; nube con `requestAnimationFrame` escribiendo `transform` al DOM; transición tarjeta→modal con la **View Transitions API** nativa (sin ella: fade); modal = `<dialog>` nativo | Cero dependencias JS nuevas; cuida Lighthouse (AC-006-09) |
| Google Sans + Instrument Serif | **Inter** (ya self-hosted para los widgets) + **Instrument Serif italic** (solo latin) para la palabra de acento | — |
| CTA "Browse all heroes" | CTA pill "Pruébalo sin cuenta →" (ancla a `#try`); "Entrar con Google" sigue en el header | Google OAuth aún no está en producción |

### AC-006-01 (nuevo texto)
*Given* `home`, *Then* se muestra: **hero a pantalla completa** (sección de 220 vh con escena *sticky*) con
header transparente encima, badge, titular con palabra de acento subrayada, subtítulo, CTA a `#try`
("Ir a mi panel" si hay sesión, AC-006-08) y una **nube 3D de tarjetas** (34 en escritorio, 18 en móvil)
con los templates en vivo; formulario "Pruébalo con tu cuenta"; diferenciadores; FAQ y footer.

### AC-006-13..17 (nuevos)
- **AC-006-13** La nube gira sola y lento alrededor del eje Y; las tarjetas del fondo son chicas y tenues,
  las del frente grandes y opacas; el texto del hero siempre queda encima y legible.
- **AC-006-14** El scroll acelera el giro en la dirección del scroll (abajo un sentido, arriba el otro) y
  decae solo a la velocidad base en menos de 1 s. Hover sobre una tarjeta frena la nube (~15 %).
- **AC-006-15** Clic (o Enter) en una tarjeta abre un modal con ese template en grande y en vivo; la
  tarjeta "crece" hasta el modal donde el navegador lo soporte. Cierra con ✕, clic fuera o Escape;
  la nube se pausa mientras está abierto.
- **AC-006-16** "Probar con mi Riot ID" en el modal cierra, hace scroll a `#try` y preselecciona ese
  template en el formulario.
- **AC-006-17** `prefers-reduced-motion`: nube estática, sin impulso por scroll ni animaciones de
  entrada. Las tarjetas de atrás (opacidad < 0.25) no reciben clic. 60 fps: sin re-render de React por frame.

## Impacto
- Backend: ninguno (usa `LandingPageData` tal cual).
- Frontend: hero nuevo (`Components/landing/cloud/*`), `Shell` acepta un hero a sangre completa,
  `TryItForm` acepta template controlado, se retira `TemplateShowcase`. i18n es/en.
- Tipo de cambio SemVer: ninguno en el contrato (solo spec 006).
- ¿Rompe fixtures/stubs? no.

## Alternativas consideradas
- Screenshots generados con Playwright: más fieles al original, pero +300–400 KB y hay que regenerarlos
  al cambiar un template. Descartado por el dueño.
- Librería `motion` para `layoutId`: ~35 KB gzip; la View Transitions API cubre el efecto.

## Resolución (la llena el orquestador)
Aprobado por el dueño del producto el 2026-12-21 (opciones recomendadas en las tres preguntas).
