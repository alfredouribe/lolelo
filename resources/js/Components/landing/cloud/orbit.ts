/**
 * Orbit math for the landing card cloud (CR-003). Pure functions: the rAF loop in CardCloud feeds
 * them and writes the result straight to element.style, so React never re-renders per frame.
 *
 * The "3D" is a fake projection: cards sit on a Fibonacci sphere that spins around the Y axis; depth
 * (z) only drives scale, opacity and z-index. rotateX/Z are a fixed tilt per card, rotateY turns
 * cards slightly toward the center.
 */

export type OrbitNode = {
    /** Golden-angle longitude. */
    theta: number;
    /** -1 (top of the screen) … 1 (bottom). */
    y: number;
    /** Ring radius at that latitude, 0…1. */
    r: number;
    rx: number;
    rz: number;
    scaleJitter: number;
};

export type Radii = { x: number; y: number };

export type Pose = {
    x: number;
    y: number;
    rotX: number;
    rotY: number;
    rotZ: number;
    scale: number;
    opacity: number;
    zIndex: number;
};

export const ORBIT = {
    /** rad per 60 fps frame: slow, visible spin. */
    baseSpeed: 0.0025,
    /** rad per frame added by each scrolled px (signed). */
    scrollGain: 0.0009,
    /** Impulse kept per frame: back to base speed in < 1 s. */
    damping: 0.9,
    maxImpulse: 0.09,
    hoverFactor: 0.15,
    /** Velocity smoothing toward the target per frame. */
    follow: 0.2,
    introMs: 1600,
    introDelayMs: 100,
    introStaggerMs: 18,
    scaleBack: 0.78,
    scaleFront: 1.42,
} as const;

export const clamp = (v: number, min: number, max: number) => Math.min(max, Math.max(min, v));
export const lerp = (a: number, b: number, t: number) => a + (b - a) * t;
export const easeOutCubic = (t: number) => 1 - Math.pow(1 - clamp(t, 0, 1), 3);
export function smoothstep(edge0: number, edge1: number, x: number): number {
    const t = clamp((x - edge0) / (edge1 - edge0), 0, 1);
    return t * t * (3 - 2 * t);
}

/** Deterministic PRNG (mulberry32) so the cloud looks the same on every visit and in tests. */
export function random(seed: number): () => number {
    let a = seed >>> 0;
    return () => {
        a = (a + 0x6d2b79f5) >>> 0;
        let t = a;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

/** n nodes evenly spread on a sphere (Fibonacci / golden angle), each with a fixed random tilt. */
export function makeNodes(n: number, seed = 77): OrbitNode[] {
    const rand = random(seed);
    const between = (min: number, max: number) => lerp(min, max, rand());
    const golden = Math.PI * (3 - Math.sqrt(5));

    return Array.from({ length: n }, (_, i) => {
        const y = n === 1 ? 0 : -1 + (i / (n - 1)) * 2;
        return {
            theta: i * golden,
            y,
            r: Math.sqrt(1 - y * y),
            rx: between(-25, 5),
            rz: between(-9, 9),
            scaleJitter: between(0.92, 1.08),
        };
    });
}

/**
 * Where a card is drawn for the cloud angle `angle` and its own entrance progress `intro` (0…1).
 * During the entrance cards sweep clockwise from an offset angle into place.
 */
export function pose(node: OrbitNode, angle: number, intro: number, radii: Radii): Pose {
    const settled = easeOutCubic(intro);
    const sweep = (1 - settled) * -Math.PI * 1.2;
    const a = node.theta + angle + sweep;
    const x3 = Math.cos(a) * node.r;
    const z3 = Math.sin(a) * node.r; // -1 back … 1 front
    const depth = (z3 + 1) / 2;

    const x = x3 * radii.x;
    const y = node.y * radii.y;

    // Fade out the top band (under the header) and dim cards right behind the headline, so the text
    // stays readable (AC-006-13).
    const topFade = smoothstep(-0.95, -0.7, node.y);
    const centerFade = lerp(0.3, 1, smoothstep(0.18, 0.5, Math.hypot(x3, node.y * 1.4)));
    const opacity = lerp(0.05, 0.97, depth) * topFade * centerFade * settled;

    return {
        x,
        y,
        rotX: node.rx,
        rotY: -x3 * 25,
        rotZ: node.rz,
        scale: lerp(ORBIT.scaleBack, ORBIT.scaleFront, depth) * node.scaleJitter,
        opacity,
        zIndex: Math.round(78 + depth * 64),
    };
}

export function transformOf(p: Pose, hoverBoost = 1): string {
    return (
        `translate3d(${p.x.toFixed(1)}px, ${p.y.toFixed(1)}px, 0) translate(-50%, -50%) ` +
        `rotateX(${p.rotX.toFixed(2)}deg) rotateY(${p.rotY.toFixed(2)}deg) rotateZ(${p.rotZ.toFixed(2)}deg) ` +
        `scale(${(p.scale * hoverBoost).toFixed(3)})`
    );
}

export type Motion = { angle: number; velocity: number; impulse: number };

/**
 * Advance the spin by `frames` (elapsed ms / 16.67, so speed does not depend on the refresh rate).
 * The scroll impulse decays toward the base speed; hovering slows everything down.
 */
export function step(m: Motion, frames: number, hovering: boolean): Motion {
    const impulse = m.impulse * Math.pow(ORBIT.damping, frames);
    const target = (ORBIT.baseSpeed + impulse) * (hovering ? ORBIT.hoverFactor : 1);
    const velocity = m.velocity + (target - m.velocity) * (1 - Math.pow(1 - ORBIT.follow, frames));
    return { angle: m.angle + velocity * frames, velocity, impulse };
}

/** Scroll delta (px, signed: down spins one way, up the other) → impulse. */
export function addScroll(m: Motion, dy: number): Motion {
    return { ...m, impulse: clamp(m.impulse + dy * ORBIT.scrollGain, -ORBIT.maxImpulse, ORBIT.maxImpulse) };
}

/** Entrance progress of card `index` at `elapsedMs` since mount. */
export function introAt(index: number, elapsedMs: number): number {
    return clamp((elapsedMs - ORBIT.introDelayMs - index * ORBIT.introStaggerMs) / ORBIT.introMs, 0, 1);
}

/** Cloud size for a viewport: the cloud is bigger than the screen so cards leave through the edges. */
export function radiiFor(width: number, height: number): Radii {
    const mobile = width < 768;
    const k = mobile ? 0.55 : clamp(width / 1280, 0.7, 1.15);
    return { x: 620 * k, y: Math.max(520 * k, height * 0.55) };
}
