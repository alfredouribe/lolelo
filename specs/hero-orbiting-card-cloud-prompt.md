# Prompt: Recrear "Hero 77 – Orbiting Card Cloud" (estilo shadcnspace)

> Copia todo este documento como prompt para tu agente de código (Claude Code, Cursor, v0, etc.).
> Referencia: https://shadcnspace.com/animated-blocks/hero-collection-orbiting-card-cloud-hero-section-77

---

## 1. Objetivo

Construir un **hero a pantalla completa, oscuro y centrado**, rodeado por una **nube 3D de ~34 tarjetas‑screenshot** que orbitan solas alrededor del titular. El efecto clave:

- Al cargar, las tarjetas **entran barriendo en sentido horario** y se acomodan en la nube.
- Después **giran solas, lento y continuo** (rotación alrededor del eje Y).
- **El scroll acelera el giro** (~20× más rápido) en la dirección del scroll (abajo = un sentido, arriba = el otro) y luego **decae suavemente** a la velocidad base en <1 s.
- **Hover sobre una tarjeta** frena la rotación.
- **Click en una tarjeta** la expande a un **modal grande con preview en vivo** + comando de instalación + botón "Open full page".

## 2. Stack

- **Next.js (App Router) + React + TypeScript**
- **Tailwind CSS v4** + componentes **shadcn/ui** (Button, Badge, Dialog)
- **motion** (`motion/react`, antes Framer Motion) para entradas, modal y `layoutId`
- La nube se anima con **`requestAnimationFrame` propio** escribiendo `style.transform` directo en el DOM (NO estado de React por frame).
- Fuentes: **Google Sans** (UI y titular) + **Instrument Serif italic** (palabra de acento). Si no tienes Google Sans, usa *Inter* o *Geist* como fallback.

## 3. Layout y estructura

```
<section class="relative h-[220vh] bg-background">          ← alto extra = recorrido de scroll
  <div class="sticky top-0 h-screen overflow-hidden">        ← escena fija mientras scrolleas
    <header class="absolute inset-x-0 top-0 z-40">…</header>
    <div class="absolute inset-0 z-0 [perspective:1200px]">   ← CardCloud (34 <button>)
    <div class="relative z-[200] …centrado…">…contenido…</div>
    <div class="absolute bottom-6 inset-x-0 z-[200]">…hint…</div>
  </div>
</section>
```

Medidas observadas: viewport 900 px → section 1980 px (≈ 2.2 × vh), sticky 900 px con `overflow:hidden`.

### Header (transparente, encima de la nube)
- Contenedor `max-w-[1280px] px-8 py-4`, fondo transparente.
- Izquierda: logo. Centro: nav (`Blocks · Templates · Components · Pricing`). Derecha: botón "Browse heroes" + botón de menú móvil.

### Contenido central (`max-w-4xl`, texto centrado, z‑index 200)
1. **Badge/pill**: `rounded-full bg-[card]/80 text-xs font-medium text-foreground/70`, con un puntito (•) a la izquierda. Texto: "75+ hero sections for React and Next.js".
2. **H1**: `text-7xl (72px) font-medium leading-[1.05] tracking-[-0.04em]` (‑2.88px), color casi blanco.
   - Texto: "Your next hero is / somewhere in *here.*"
   - La palabra **"here."** va en **Instrument Serif, italic, 400, ~1.14× el tamaño (82px)**, tracking ‑0.01em, con un **subrayado SVG dibujado a mano** (path curvo) debajo que se anima con `pathLength 0→1`.
   - **Cada palabra está envuelta en su propio span** (con overflow/padding) → animación de entrada palabra por palabra (stagger ~0.06 s, `y: 40%→0`, `opacity 0→1`, `filter: blur(8px)→0`).
3. **Párrafo**: 18px, `text-foreground/70`, 2 líneas: "Production-ready blocks for React and Next.js. / Open any card to try it live and install it with one command."
4. **CTA**: botón pill invertido (`bg-foreground text-background rounded-full h-10 px-6 text-sm font-medium`) "Browse all heroes →".

### Hint inferior
Pill centrada abajo: `rounded-full border border-border/70 bg-card/80 backdrop-blur-sm px-3.5 py-1.5 text-xs font-medium text-foreground/70 shadow-sm`, icono de flechas ↕ + "Scroll to spin, click any card to open it".

## 4. Tokens de diseño (modo oscuro)

| Token | Valor aproximado |
|---|---|
| `--background` | `#03040a` (casi negro con tinte azul) |
| `--card` | `#0d1117` / `oklab(0.13 0 -0.027)` al 80 % |
| `--muted` (fondo de tarjeta) | `#11141b` |
| `--border` | `#1f2533` al 70 % |
| `--foreground` | `#e7e8ec` |
| `--muted-foreground` | foreground al 70 % |
| Radio tarjetas | 6px (modal 8px) |
| Sombra tarjetas | `ring-1 ring-border/70` + `shadow-lg` (0 10px 15px ‑3px, 0 4px 6px ‑4px en card/80) |

Sin gradientes de fondo: el fondo es sólido; la profundidad la dan la opacidad y escala de las tarjetas.

## 5. Las tarjetas

- **34 tarjetas**, cada una un `<button>` con `position:absolute; left:50%; top:50%; width:~122px; will-change:transform`.
- Dentro: `<span class="block overflow-hidden rounded-[6px] bg-muted ring-1 ring-border/70 shadow-lg">` con `<img width=320 height=200 draggable=false>` (ratio 16:10, `object-cover`).
- Las imágenes son screenshots de otros heroes/landings (usa tus propios assets).
- Cada tarjeta tiene datos: `{ id, title, category, image, previewUrl, installCmd }`.

## 6. Algoritmo de la nube (lo importante)

Los transforms se calculan en JS cada frame. Valores reales observados en el sitio:

```
transform: translate3d(Xpx, Ypx, 0) translate(-50%, -50%)
           rotateX(αdeg) rotateY(βdeg) rotateZ(γdeg) scale(s);
opacity: o; z-index: z;
```

- X en rango ±690px, Y en rango ±560px (la nube es más grande que el viewport → tarjetas salen por los bordes).
- `scale` entre **0.78 (atrás) y 1.42 (al frente)**.
- `z-index` entre ~78 y ~142 según profundidad.
- `rotateX` y `rotateZ` son **fijos por tarjeta** (jitter aleatorio, ±25° y ±9°); `rotateY` **cambia poco a poco** según el ángulo orbital (las tarjetas "voltean" ligeramente hacia el centro).
- **Opacidad** depende de la profundidad (al frente ≈ 0.95, atrás ≈ 0.05) y además hay **fade vertical**: tarjetas muy arriba (zona del header) quedan en 0.

### Pseudocódigo

```ts
const N = 34;
const RADIUS_X = 620, RADIUS_Y = 520, RADIUS_Z = 420;
const BASE_SPEED = 0.0025;   // rad/frame aprox (giro lento visible)
const SCROLL_GAIN = 0.0009;  // cuánto suma cada px de scroll
const DAMPING = 0.92;        // decaimiento del impulso por frame
const HOVER_FACTOR = 0.15;   // velocidad al hacer hover

// Distribución: esfera de Fibonacci (cobertura uniforme)
const nodes = Array.from({ length: N }, (_, i) => {
  const y = 1 - (i / (N - 1)) * 2;          // -1..1
  const r = Math.sqrt(1 - y * y);
  const theta = i * Math.PI * (3 - Math.sqrt(5)); // ángulo dorado
  return {
    theta, y, r,
    rx: rand(-25, 5), rz: rand(-9, 9),      // tilt fijo por tarjeta
    scaleJitter: rand(0.92, 1.08),
  };
});

let angle = 0, velocity = BASE_SPEED, impulse = 0, hovering = false;
let intro = 0; // 0→1 durante la entrada

// scroll → impulso con signo
let lastY = window.scrollY;
window.addEventListener('scroll', () => {
  const dy = window.scrollY - lastY; lastY = window.scrollY;
  impulse += dy * SCROLL_GAIN;              // abajo gira un lado, arriba el otro
}, { passive: true });

function frame() {
  impulse *= DAMPING;
  const target = (BASE_SPEED + impulse) * (hovering ? HOVER_FACTOR : 1);
  velocity += (target - velocity) * 0.1;    // suavizado
  angle += velocity;

  nodes.forEach((n, i) => {
    // entrada horaria: cada tarjeta arranca desfasada y "barre" a su lugar
    const sweep = (1 - easeOutCubic(intro)) * -Math.PI * 1.2;
    const a = n.theta + angle + sweep;
    const x3 = Math.cos(a) * n.r;
    const z3 = Math.sin(a) * n.r;           // -1 (atrás) .. 1 (frente)
    const depth = (z3 + 1) / 2;             // 0..1

    const X = x3 * RADIUS_X;
    const Y = n.y * RADIUS_Y;
    const s = lerp(0.78, 1.42, depth) * n.scaleJitter;
    const rotY = -x3 * 25;                  // voltea hacia el centro
    const vertFade = smoothstep(-0.95, -0.7, n.y); // apaga las de hasta arriba
    const o = lerp(0.05, 0.97, depth) * vertFade * intro;
    const z = Math.round(78 + depth * 64);

    el[i].style.transform =
      `translate3d(${X}px, ${Y}px, 0) translate(-50%,-50%) ` +
      `rotateX(${n.rx}deg) rotateY(${rotY}deg) rotateZ(${n.rz}deg) scale(${s})`;
    el[i].style.opacity = String(o);
    el[i].style.zIndex = String(z);
    el[i].style.pointerEvents = o < 0.25 ? 'none' : 'auto';
  });
  requestAnimationFrame(frame);
}
```

Notas:
- La "3D" es una **proyección falsa**: se usa `translate3d(x, y, 0)` + `scale` por profundidad; el contenedor tiene `perspective: 1200px` solo para que `rotateX/Y` se vean con perspectiva.
- Medición real: velocidad base ≈ 12 px/300 ms por tarjeta; durante el scroll ≈ 250 px/300 ms; a los 800 ms ya regresó a la base.
- Las tarjetas con baja opacidad tienen `pointer-events: none` (no se pueden clickear las de atrás).
- `prefers-reduced-motion`: desactivar el giro automático y el impulso por scroll; dejar la nube estática.
- Responsive: en móvil reducir N (~18), radios ×0.55 y ancho de tarjeta ~90px; el H1 baja a `text-5xl`.

## 7. Interacciones

### Hover
`onPointerEnter` en cualquier tarjeta → `hovering = true` (la nube frena a ~15 %). La tarjeta en hover sube un poco (`scale * 1.08`) y su ring pasa a `ring-foreground/40`. `onPointerLeave` → vuelve.

### Click → modal de preview
- Usar `motion` con **`layoutId` compartido** entre la imagen de la tarjeta y la del modal para que la tarjeta **"crezca"** hasta el modal.
- Fondo: la escena se **desenfoca y oscurece** (`backdrop-blur-md bg-background/60`), la nube se pausa.
- Modal: `w-[1024px] max-w-[92vw]`, área de preview `h-[640px] rounded-lg bg-muted overflow-hidden`.
  - Primero se ve el screenshot; encima se monta un **`<iframe>` con el preview real** (1440×900 escalado para caber) que hace fade‑in al cargar.
- Barra inferior (`h-[54px] rounded-lg bg-background`, flex justify-between):
  - Izquierda: título "Hero 74 · Fashion lookbook" (14px medium) + subtítulo "Live preview. Scroll and interact with it right here." (12px muted).
  - Derecha: pill de código monoespaciado `npx shadcn@latest add @shadcn-space/hero-74` con botón copiar · botón pill blanco "Open full page ↗" · botón circular ✕.
- Cerrar con ✕, click fuera o **Escape**; la imagen regresa animada a la tarjeta y la nube reanuda.

## 8. Animaciones de entrada (orden)

1. t=0: fondo + header aparecen (fade 0.4 s).
2. t=0.1 s: tarjetas entran **barriendo en sentido horario** desde un ángulo desfasado, con opacidad 0→valor final (`intro` 0→1 en ~1.6 s, easeOutCubic, stagger leve por índice).
3. t=0.2 s: badge (fade + y 8px).
4. t=0.3 s: H1 palabra por palabra (blur + slide‑up).
5. Al terminar el H1: subrayado SVG de "here." se dibuja (0.6 s).
6. Párrafo y CTA (fade + y), y por último el hint inferior.

## 9. Criterios de aceptación

- [ ] La nube gira sola sin parar y se ve profunda (las de atrás chicas y tenues, las de enfrente grandes y opacas, sobre/bajo el texto según z-index pero el texto siempre legible encima).
- [ ] Scroll abajo acelera en un sentido, scroll arriba en el contrario, y se frena suave sola.
- [ ] Hover frena la nube; click abre el modal con transición compartida y preview en iframe; Escape cierra.
- [ ] 60 fps: transforms escritos directo al DOM, sin re-render de React por frame; imágenes `loading="eager"` y `draggable=false`.
- [ ] Respeta `prefers-reduced-motion` y funciona en móvil.
