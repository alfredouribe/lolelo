# 006 — Landing y preview sin cuenta

> Estado: **🚧 Implementada** (2026-12-20, rama `feat/006-landing-preview`; textos provisionales, Lighthouse móvil 82) · Hero rehecho por [CR-003](../../change-requests/CR-003-landing-orbiting-hero.md) (2026-12-21) · Aprobada v0.1.0 (2026-11-16) · Fase 1 · Dueños: FE (principal) + BE · Depende de 003, 004

## Contexto y objetivo
La landing explica el producto a streamers de LATAM y convierte: el visitante escribe su Riot ID y ve **sus** stats en un template real, sin registrarse. Luego un CTA lo lleva al login con Google. Incluye las páginas legales que Google OAuth y Riot exigen.

## Historias de usuario
- **US-006-1** Como visitante, quiero entender en 5 segundos qué hace el producto.
- **US-006-2** Como visitante, quiero probar con mi Riot ID y ver cómo quedaría mi overlay.
- **US-006-3** Como visitante convencido, quiero crear mi cuenta y conservar lo que probé.

## Criterios de aceptación
- **AC-006-01** *(CR-003)* *Given* `home`, *Then* se muestra: **hero a pantalla completa** (sección de 220 vh con escena *sticky*) con header transparente encima, badge (con el número de templates de sistema), titular con palabra de acento subrayada, subtítulo, CTA a `#try` ("Ir a mi panel" si hay sesión) y una **nube 3D de tarjetas** con una selección fija de 8 templates en vivo (CR-006) (34 en escritorio, 18 en móvil) renderizados sobre `sampleVariables` con jugadores de ejemplo; "Entrar con Google" queda en el header; formulario "Pruébalo con tu cuenta", sección de diferenciadores (templates de minimalistas a temáticos, modo código *beta* (007), stats de sesión *próximamente*), FAQ breve (¿cómo lo pongo en OBS?, ¿es gratis?, ¿es oficial de Riot?) y footer con aviso legal de Riot y enlaces a `legal.terms` / `legal.privacy`.
- **AC-006-02** *Given* el formulario de prueba, *Then* tiene Riot ID (un solo campo `Nombre#TAG`, parseado con `parseRiotId` de 004), plataforma (`platforms`, default `defaultPlatform` = LA1), cola y template (default `card`).
- **AC-006-03** *When* envía, *Then* POST `try.preview` (JSON, `TryPreviewRequestData`, con CSRF del dominio principal) y muestra el template elegido con `TryPreviewResponseData.variables` y `config`; el visitante puede cambiar de template sin nuevo request (solo cambia `templateSlug` y `config` = `defaultConfig` del template, del lado cliente).
- **AC-006-04** Backend de `try.preview`: resuelve Riot ID (cache 10 min por Riot ID+plataforma), obtiene league-v4 + summoner-v4 **síncronamente** con timeout total de 6 s, calcula variables sin racha (`streak = 0`, sin match-v5 para ahorrar cupo) y **no persiste** nada en DB. Resultado cacheado 5 min por puuid+cola.
- **AC-006-05** Errores: 404 → "No encontramos {riotId} en {plataforma}"; 422 → errores por campo; 429 propio → "Hiciste muchas pruebas, espera {retryAfter} s"; 503 → "Riot no responde, intenta en un momento". El formulario conserva lo escrito.
- **AC-006-06** Rate limit `try-preview`: 5/min y 30/día por IP (contract.md).
- **AC-006-07** Tras ver la preview, CTA "Crear mi widget con este jugador" → guarda `{riotId, platform, queue, templateSlug}` en `sessionStorage` y navega a `auth.google.redirect`. Tras el login, si existe ese borrador, el dashboard ofrece "Continuar donde quedaste" (prellena el formulario de vinculación de 002 y luego el editor de 004). *Nada se crea automáticamente.*
- **AC-006-08** Usuario ya autenticado en `home` → el CTA principal cambia a "Ir a mi panel".
- **AC-006-09** SEO básico: `<title>`, meta description, Open Graph (imagen estática), `lang="es"`. Lighthouse ≥ 90 en Performance y Accessibility (móvil). *(CR-011)* Además: SSR de Inertia en las páginas públicas (`home`, `legal.*`) con respaldo a render en el cliente; `canonical`, `hreflang` (es, en, `x-default`), `og:locale`, JSON-LD (`WebSite`, `Organization`, `WebApplication`, `FAQPage`), `robots.txt`, `sitemap.xml` y `llms.txt` (`seo.*`).
- **AC-006-10** `legal.terms` y `legal.privacy`: páginas estáticas en español con textos completos *(CR-011: redactados por ingeniería para México, LFPDPPP, contacto en `CONTACT_EMAIL` de `LegalPage.tsx`; no revisados por un abogado)*; la de privacidad describe los datos de Google que guardamos (C-PRIV-1) y cómo borrar la cuenta.
- **AC-006-11** Aviso legal de Riot en el footer de todas las páginas del dominio principal (texto exacto requerido por las políticas de Riot, en es/en).
- **AC-006-12** Estados del formulario: enviando (botón con spinner, inputs deshabilitados), error (mensaje bajo el campo o banner), éxito (preview con animación de entrada respetando `prefers-reduced-motion`).
- **AC-006-13** *(CR-003)* La nube gira sola y lento alrededor del eje Y; las tarjetas del fondo son chicas y tenues, las del frente grandes y opacas; el texto del hero siempre queda encima y legible.
- **AC-006-14** *(CR-003)* El scroll acelera el giro en la dirección del scroll y decae solo a la velocidad base en menos de 1 s. Hover (o foco) sobre una tarjeta frena la nube (~15 %).
- **AC-006-15** *(CR-003)* Clic o Enter en una tarjeta abre un modal con ese template en grande y en vivo; la tarjeta "crece" hasta el modal donde el navegador soporte View Transitions. Cierra con ✕, clic fuera o Escape; la nube se pausa mientras está abierto.
- **AC-006-16** *(CR-003)* "Probar con mi Riot ID" en el modal cierra, hace scroll a `#try`, enfoca el Riot ID y preselecciona ese template.
- **AC-006-17** *(CR-003)* `prefers-reduced-motion`: nube estática, sin impulso por scroll ni animaciones de entrada. Las tarjetas de atrás (opacidad < 0.25) no reciben clic. Sin re-render de React por frame.
- **AC-006-18** *(CR-007)* Idioma de la landing (`home` y `try.preview`), solo para visitantes: la cookie `locale` del selector; si no hay, `Accept-Language` (español en cualquier variante preferido sobre inglés → `es`; si no, o sin cabecera → `en`). Con sesión, el idioma del usuario. *(CR-011)* `?lang=es|en` en `home` gana sobre la cookie y el navegador para esa petición (no guarda cookie); así cada idioma tiene su URL para buscadores. La respuesta lleva `Vary: Accept-Language`. El resto de páginas de visitante siguen en `es` (BR-001-2).
- **AC-006-19** *(CR-007)* Pie de la landing, solo visitantes: selector `Español · English` (cada uno en su idioma, el actual con `aria-pressed`). Elegir otro hace `POST locale.update`, guarda la cookie un año y la landing se vuelve a pintar en ese idioma sin perder el scroll.

## Reglas de negocio
- **BR-006-1** La preview nunca expone puuid ni ids (C-SEC-3) — el DTO solo tiene `WidgetVariablesData` + config.
- **BR-006-2** La preview no crea filas (tampoco en `players`) ni dispara `SyncPlayerJob`.
- **BR-006-3** Las llamadas de la landing cuentan contra el mismo `RiotRateLimiter`; si el cupo está bajo (< 20 % de la ventana), `try.preview` responde 503 `RIOT_RATE_LIMITED` para priorizar widgets de usuarios.

## Casos borde y errores
- Riot ID sin `#` → error en el campo antes de enviar.
- Cuenta sin rango en la cola elegida → se muestra el template con "Sin clasificar" y sugerencia "Prueba con la otra cola".
- Bots/scrapers → rate limit; *Q-006-1* sobre captcha.
- JS deshabilitado → la landing es legible (Inertia requiere JS; aceptado: contenido estático principal con `<noscript>`).

## Fuera de alcance
Blog, pricing (Fase 3), versión en inglés de la landing (i18n preparado, contenido después), galería comunitaria.

## Dependencias
- 001 (botón login), 003 (`RiotClient`, `VariablesBuilder`, limiter), 004 (componentes de templates).
- Contrato: `LandingPageData`, `TryPreviewRequestData`, `TryPreviewResponseData`, `ErrorData`, `PlatformOptionData`, `TemplateSummaryData`.
- Rutas: `home`, `try.preview`, `legal.terms`, `legal.privacy`.

## Preguntas abiertas
- **Q-006-1** ¿Agregar Cloudflare Turnstile al formulario de prueba desde el inicio? *Propuesta: no en MVP; activarlo si se detecta abuso.* **→ Resuelta 2026-11-16: se acepta la propuesta.**
- **Q-006-2** Copy final, nombre del producto y textos legales: los provee producto. **→ Pendiente de producto (no bloquea la implementación).**
- **Q-006-3** ¿Mostrar un contador social ("X streamers ya lo usan")? *Propuesta: después del lanzamiento.* **→ Resuelta 2026-11-16: se acepta la propuesta.**
