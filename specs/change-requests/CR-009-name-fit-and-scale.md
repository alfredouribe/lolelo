# CR-009 — El nombre se ajusta solo y su tamaño se puede elegir

- **Autor:** orquestador
- **Fecha:** 2026-12-21
- **Feature(s) afectada(s):** 004-widgets-templates, 005-public-render
- **Estado:** aplicado (v0.8.0)

## Motivo
Con un Riot ID normal de 16 letras (`ElReyDeLaGrieta7#LAN1`), el nombre se recorta con "…" en 9 de las 12
plantillas que lo muestran (split, neon, esports, glass, clockwork, abyss, forge, circuit, spectral). Cada
plantilla le da un ancho fijo con letra grande, y AC-004-18 solo pide recortarlo. En Esports el nombre mide
340 px y hay 224. El streamer tampoco puede bajar el tamaño del nombre sin bajar todo el widget.

## Cambio propuesto

### 1. Ajuste automático (render, sin cambio de contrato)
Si el nombre no cabe en su espacio, la letra se reduce lo justo para que quepa, hasta un mínimo del **65 %**
de su tamaño. Solo si aún no cabe, se recorta con "…" como hoy. Los nombres que caben no cambian y la
plantilla conserva sus medidas. Se recalcula cuando cambian el nombre, la fuente, el tamaño o la escala del
nombre (también al cargar las fuentes web).

### 2. Escala del nombre (contrato)
Campo nuevo en `WidgetConfigData`:

```php
// antes
public bool $transparentBackground,
public Locale $locale,
// después
public bool $transparentBackground,
public Locale $locale,
/** Percent applied to the riot_id font size on top of `size`. */
#[Between(50, 150), MultipleOf(5)]
public int $nameScale = 100,
```

| Campo | Tipo | Validación |
|---|---|---|
| nameScale | integer | 50..150, múltiplo de 5. Si falta en un JSON guardado, vale 100 |

- La escala se aplica sobre el tamaño que cada plantilla ya le da al nombre. El ajuste automático parte de
  ese tamaño escalado y puede bajar hasta el 65 % del tamaño normal de la plantilla (o del elegido, si es
  menor que 100 %). Así una escala grande luce con nombres cortos sin cortar los largos.
- Solo afecta a las plantillas. En modo código el autor controla su CSS, y la escala no se aplica.

### 3. Editor
Debajo de "Tamaño", un deslizador "Tamaño del nombre" (`input type="range"`, 50–150, paso 5) que muestra
el valor ("100 %"). La vista previa se actualiza al moverlo. Tiene etiqueta accesible y funciona con
teclado. Solo aparece en modo plantilla.

### Criterios de aceptación
- **AC-004-18** (cambia): "…nombres largos: la letra se reduce hasta el 65 % para que quepan; si aún no
  caben, ellipsis."
- **AC-004-27** (nuevo): `nameScale` 50..150 (paso 5, por defecto 100) escala el nombre en todas las
  plantillas. Un JSON sin `nameScale` se lee como 100. Fuera de rango o que no sea múltiplo de 5 → 422
  con clave `config.nameScale`.
- **AC-004-28** (nuevo): el editor tiene un deslizador "Tamaño del nombre" con su valor visible. La vista
  previa refleja el cambio al momento y se guarda con el resto de la configuración.

### Ajuste de Esports
La caja del nombre en `esports` pasa de 10em a 12em, el ancho de la fila de chips de abajo. El panel no
crece y un nombre de 16 letras cabe completo.

## Impacto
- Backend: `WidgetConfigData` (campo con valor por defecto), fixtures y plantillas por defecto con
  `nameScale: 100`, tests de validación.
- Frontend: tipo `WidgetConfigData`, `RiotId` con ajuste automático (ref + medida, estilos por CSSOM por la
  CSP del render), deslizador en `WidgetEditor`, textos es/en.
- Tipo de cambio SemVer: **minor** (campo nuevo con valor por defecto).
- ¿Rompe fixtures/stubs? No. Los widgets ya guardados siguen igual (100 %).

## Alternativas consideradas
- **Recortar con "…" como hoy:** es la causa del problema.
- **Varias líneas:** la plantilla crecería en alto y se movería en OBS.
- **Un select chico/mediano/grande:** el deslizador permite un ajuste más fino y ocupa lo mismo.

## Resolución (la llena el orquestador)
Aprobada por el dueño el 2026-12-21, que pidió agregar la escala del nombre con un deslizador. Revisada en el editor y mergeada a main (6805440).
