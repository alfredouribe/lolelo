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
