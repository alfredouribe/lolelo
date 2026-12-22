# Checklist manual — widget en OBS / Streamlabs (AC-005-13)

Prueba manual antes de cada release que toque el render (`resources/js/render`, `routes/render.php`,
`RenderSecurityHeaders`). Playwright cubre Chromium de escritorio; esto cubre el Chromium embebido
(CEF) de OBS y Streamlabs, que va varias versiones atrás.

## Preparación
- [ ] Build de producción del render: `npm run build:render` (o un deploy real). Con el dev server
      de Vite la CSP se relaja y la prueba no es representativa.
- [ ] Un widget activo con datos (estado `ok`) y su URL copiada desde el editor.

## OBS Studio (Windows)
- [ ] Fuentes → **+** → **Navegador**. Pegar la URL. Ancho y alto: los que sugiere el editor.
- [ ] El widget aparece en menos de 1 s, **sin fondo** (se ve la escena detrás).
- [ ] Con "Fondo transparente" desactivado en el editor: solo la píldora/tarjeta tiene fondo; el
      resto del lienzo sigue transparente.
- [ ] Las fuentes (Inter, Montserrat, Poppins, Roboto Mono, Bebas Neue) se ven correctas, sin
      salto de tipografía al cargar.
- [ ] El emblema de rango y el icono de perfil cargan.
- [ ] Sin barras de scroll aunque la fuente sea más chica que el widget.
- [ ] Alineación izquierda / centro / derecha respeta el ancho de la fuente.
- [ ] Cambiar un color en el editor y guardar → OBS lo muestra en el siguiente ciclo (≤ 60 s).
- [ ] Pausar el widget en el editor → desaparece en ≤ 60 s; reactivarlo → reaparece en ≤ 5 min.
- [ ] Regenerar la URL → la fuente vieja queda vacía en el siguiente ciclo; con la nueva vuelve.
- [ ] Clic derecho en la fuente → **Interactuar** → la consola no muestra errores de CSP.
- [ ] Dejar la fuente cargada 30 min: sigue actualizando (jugar una partida y ver cambiar LP/W-L).

## Streamlabs Desktop
- [ ] Añadir fuente → **Browser Source** con la misma URL: mismos puntos de arriba (transparencia,
      fuentes, actualización).

## Navegador (sanity)
- [ ] `…/w/{token}?bg=checker` muestra el widget sobre un tablero gris para ver la transparencia.

Registrar aquí fecha, versión de OBS/Streamlabs y resultado de la última pasada:

| Fecha | OBS | Streamlabs | Resultado |
|---|---|---|---|
| — | — | — | pendiente |

## Widgets de código — spike S-1 (009, AC-009-12/13/14)
Chromium de escritorio (Playwright) ya pasó estos puntos el 2026-12-21: la CSP de la página se
hereda en el `srcdoc` (por eso los widgets de código llevan `style-src 'unsafe-inline'` y
`img-src … data:`), las fuentes cargan por `/frame-fonts` con CORS, el fondo es transparente y el
cambio de datos se hace con doble iframe. Falta confirmarlo en el CEF de OBS, que va atrasado.

Preparación:
- [ ] Detener `npm run dev` (con el dev server la CSP se relaja) y correr `npm run build`.
- [ ] `php artisan serve` y `php artisan queue:work` corriendo; un widget en modo **Código** guardado,
      con datos (estado `ok`). Sirve uno hecho con el starter "Línea compacta".

En OBS Studio:
- [ ] Fuente **Navegador** con la URL del widget, **1920 × 1080** (el iframe ocupa toda la fuente;
      el widget se posiciona con tu CSS).
- [ ] (a) El widget se ve **con su estilo** (colores, píldora, tamaños), no como texto plano.
- [ ] (b) La tipografía es la del CSS (p. ej. Inter), no Times / Arial de reemplazo.
- [ ] (d) Fuera del widget se ve la escena: **fondo transparente**, sin rectángulo blanco ni negro.
- [ ] (c) **Sin parpadeo:** dejar la fuente 3–4 minutos mientras cambian los datos (o forzar un
      cambio: botón "Actualizar" del panel) y mirar que nunca quede vacía ni destelle al refrescar.
- [ ] Editar el código en el editor y guardar → OBS recarga solo y muestra el código nuevo (≤ 60 s).
- [ ] Clic derecho → **Interactuar** → consola: ningún error de CSP ni de CORS. (El aviso "Blocked
      script execution in 'about:srcdoc'" solo aparece si alguien intenta correr scripts: es el
      sandbox funcionando.)

Si (a), (b) o (d) fallan en OBS pero pasan en Chrome con la misma URL, anotar la versión de OBS
(Ayuda → Acerca de) y el error de la consola: la alternativa prevista (Q-009-2) es servir el
documento del iframe desde una ruta propia (`render.frame`) con su propia CSP.

## Firma que gira — CR-008 (AC-005-16)

Para probar rápido, en `.env`: `RENDER_BRAND_EVERY=30` y `RENDER_BRAND_SHOW=10` (y `php artisan config:clear`).

- [x] En un múltiplo de 30 s (`:00` o `:30`) el widget da media vuelta y muestra «nombre · host».
- [x] La cara de atrás tiene el tamaño, la fuente y los colores del widget (prueba una plantilla con fondo y otra transparente).
- [x] El giro se ve en 3D (no un parpadeo) en el navegador de OBS.
- [x] Un widget de código muestra la pastilla neutra arriba a la izquierda.
- [x] Dos fuentes con widgets distintos giran a la vez.
- [ ] Volver a los valores de producción: quitar las dos líneas de `.env` (300 s / 3 s).
