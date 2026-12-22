# CR-008 — Firma en el overlay: el widget gira y muestra el nombre y la URL

- **Autor:** orquestador
- **Fecha:** 2026-12-21
- **Feature(s) afectada(s):** 005-public-render, 009-sanitization-sandbox (widgets de código), 004-widgets-templates (aviso en el panel de OBS)
- **Estado:** aprobado (2026-12-21) — contrato v0.6.0 → **v0.7.0**

## Motivo
Quien ve un overlay en un stream no sabe de dónde sale. El dueño decidió (2026-12-21) que el widget
muestre de vez en cuando el nombre y la URL del sitio (`APP_NAME`, `APP_URL`):
- **Frecuencia:** cada 5 minutos.
- **Estilo:** el widget **gira** (media vuelta), muestra la firma unos segundos y regresa.
- **No se puede apagar** mientras el servicio sea gratis. Quitarla podría ser un beneficio de pago en
  la Fase 3.

## Cambio propuesto

### Contrato
`WidgetRenderData` gana un campo (en `render.show` y `render.data`):
```php
public RenderBrandData $brand;   // nuevo

final class RenderBrandData extends Data {
    public function __construct(
        public string $name,   // config('app.name'), p. ej. "lolelo"
        public string $host,   // host de config('app.url') sin esquema ni "www.", p. ej. "lolelo.gg"
        public int $everySeconds,   // config('render.brand.every'), RENDER_BRAND_EVERY (300; mínimo 10)
        public int $showSeconds,    // config('render.brand.show'), RENDER_BRAND_SHOW (3; mínimo 1)
    ) {}
}
```

### Comportamiento (render, 005)
- **Cuándo:** alineado al reloj: en cada múltiplo de `everySeconds` (por defecto 300: `:00`, `:05`, `:10`…). Configurable por `.env` para probar (el dueño usa 30 s / 10 s en local).
  Así todos los widgets de una escena giran a la vez y recargar la fuente en OBS no reinicia la cuenta.
- **Cuánto:** media vuelta de 0,6 s, `showSeconds` mostrando la firma (por defecto 3 s) y 0,6 s de regreso.
- **Cómo se ve la cara de atrás:** el mismo tamaño y forma que el widget en ese momento (su caja),
  con el nombre en negrita y la URL al lado (`lolelo · lolelo.gg`), centrados y escalados para caber.
  - Widgets de plantilla: fuente, color de texto, acento (en el nombre) y fondo del widget; con
    `transparentBackground`, sin fondo y con sombra de texto, como el resto del widget.
  - Widgets de código: estilo neutro fijo (fondo `#0B0D12E6`, texto blanco, Inter), en una pastilla
    arriba a la izquierda: el iframe ocupa toda la fuente y su contenido no se puede medir (origen
    opaco). Se pinta **fuera** del iframe, así que el código del usuario no puede ocultarla.
- **Solo si el widget se está viendo:** con estado pausado, oculto o sin datos (nada en pantalla) no
  gira.
- Si el navegador pide menos movimiento (`prefers-reduced-motion`), en vez de girar hace un fundido.
- No interrumpe la actualización de datos: si llegan datos nuevos durante el giro, se pintan en la
  cara de enfrente y se ven al regresar.

### Dónde **no** aparece
La preview del editor, la nube y el "Pruébalo" de la landing: la firma es solo para la URL de OBS.

### Aviso al usuario (004)
El panel "URL para OBS" del editor agrega una línea: "De vez en cuando el widget gira unos segundos y
muestra «:app · :host»." (sin número, porque la frecuencia es configurable) para que nadie se sorprenda en vivo.

## Impacto
- Backend: `RenderBrandData`, `WidgetRenderData.brand` (presenter del render y fixtures/stubs). Sin
  migraciones.
- Frontend (render): un envoltorio `BrandFlip` alrededor del widget (plantilla o `CustomFrames`) con el
  temporizador alineado al reloj y la animación en CSS (`transform: rotateY`, `backface-visibility`).
  El bundle del render sigue < 60 KB gz (hoy 18,8 KB).
- Frontend (editor): la línea en `ObsUrlPanel`; i18n es/en.
- Tests: Pest (el campo `brand` en `render.show` y `render.data`, host sin esquema ni `www.`);
  Vitest con reloj falso (gira en `:05:00`, vuelve a los ~4,2 s, no gira sin contenido, fundido con
  menos movimiento, cara de atrás con los colores del widget); e2e (con el reloj de Playwright, la
  firma aparece en la URL de OBS y no en la preview del editor).
- Tipo de cambio SemVer: **minor** (campo nuevo).
- ¿Rompe fixtures/stubs? No; se extienden.
- **Prueba manual:** una pasada en OBS para confirmar que el giro 3D se ve bien en su Chromium (CEF).

## Alternativas consideradas
- **Cada minuto:** más exposición, pero en un stream de horas cansa y empuja a quitar el widget.
  Descartado por el dueño.
- **Etiqueta que sale por debajo:** las stats siempre se ven, pero la fuente de OBS necesita espacio
  extra o la recorta. Descartado.
- **Marca fija diminuta:** sin animación, pero siempre ocupa lugar. Descartado.
- **Temporizador desde que carga la página** (en vez de alineado al reloj): cada recarga de la fuente
  en OBS reiniciaría la cuenta y varios widgets girarían a destiempo.

## Resolución (la llena el orquestador)
Aprobado por el dueño del producto el 2026-12-21. Durante la implementación pidió poder probarlo sin esperar 5 minutos: la frecuencia y la duración quedaron en `RenderBrandData` y se configuran con `RENDER_BRAND_EVERY` / `RENDER_BRAND_SHOW` (su `.env` local: 30 / 10; por defecto 300 / 3).

**Aplicado (2026-12-21), rama `feat/cr-008-brand-flip`:** `RenderBrandData::fromConfig()`, `WidgetRenderData.brand`, `config/render.php` (`brand`), `resources/js/render/brand.ts` (temporizador alineado al reloj, caras con CSSOM, fundido con menos movimiento), línea `obs.brand` en `ObsUrlPanel`. Bundle del render: 20,1 KB gz (límite 60 KB). Pest 940 · Vitest 311 · e2e 21/21. Pendiente: pasada manual en OBS (ver `docs/obs-checklist.md`).
