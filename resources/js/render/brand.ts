/**
 * Brand flip (CR-008): every `brand.everySeconds`, aligned to the clock, the widget turns around,
 * shows "APP_NAME · host" for `brand.showSeconds` and turns back. Plain DOM (no Preact), so it wraps
 * template widgets and custom-code iframes alike, and the signature lives outside the iframe.
 * Styles go through CSSOM only: the render CSP has no 'unsafe-inline' for template widgets.
 */
import type { RenderBrandData, WidgetConfigData } from '@/types/generated';

import { FONT_STACK } from './templates/styles';

export type BrandLook = { font: string; text: string; accent: string; background: string | null };

/** Custom-code widgets: a fixed neutral look (their colors live in the user's CSS). */
export const NEUTRAL_LOOK: BrandLook = {
    font: FONT_STACK.inter,
    text: '#FFFFFF',
    accent: '#C9B5FF',
    background: '#0D0D14E6',
};

/** Each half of a turn, in ms (the whole turn is 2 × this). */
export const TURN_MS = 300;

const SHADOW = '0 1px 2px rgba(0,0,0,.85), 0 0 1px rgba(0,0,0,.9)';

export function lookFor(config: WidgetConfigData | null): BrandLook {
    if (!config) return NEUTRAL_LOOK;
    return {
        font: FONT_STACK[config.fontFamily],
        text: config.colors.text,
        accent: config.colors.accent,
        background: config.transparentBackground ? null : config.colors.background,
    };
}

/** Milliseconds until the next multiple of `everySeconds` on the clock (0 if right on it). */
export function msUntilNext(now: number, everySeconds: number): number {
    const period = everySeconds * 1000;
    const rest = now % period;
    return rest === 0 ? 0 : period - rest;
}

type Box = { left: number; top: number; width: number; height: number };

/** What a template widget paints: the union of its root's children, or null when nothing shows. */
export function templateBox(root: HTMLElement): Box | null {
    const tpl = root.firstElementChild;
    if (!(tpl instanceof HTMLElement)) return null;
    const parts = tpl.children.length > 0 ? Array.from(tpl.children) : [tpl];
    let box: { l: number; t: number; r: number; b: number } | null = null;

    for (const el of parts) {
        const r = el.getBoundingClientRect();
        if (r.width === 0 || r.height === 0) continue;
        box = box
            ? {
                  l: Math.min(box.l, r.left),
                  t: Math.min(box.t, r.top),
                  r: Math.max(box.r, r.right),
                  b: Math.max(box.b, r.bottom),
              }
            : { l: r.left, t: r.top, r: r.right, b: r.bottom };
    }
    return box ? { left: box.l, top: box.t, width: box.r - box.l, height: box.b - box.t } : null;
}

/** The back face: same box as the widget (templates) or a pill in the top-left corner (custom). */
export function createBack(brand: RenderBrandData, look: BrandLook, box: Box | null): HTMLElement {
    const back = document.createElement('div');
    back.setAttribute('data-brand', '');
    back.setAttribute('aria-hidden', 'true');
    const height = box ? box.height : Math.min(window.innerHeight || 56, 56);

    Object.assign(back.style, {
        position: 'fixed',
        left: `${box ? box.left : 0}px`,
        top: `${box ? box.top : 0}px`,
        width: box ? `${box.width}px` : 'auto',
        maxWidth: box ? '' : '100vw',
        height: `${height}px`,
        boxSizing: 'border-box',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        gap: '0.4em',
        padding: '0 0.9em',
        borderRadius: '0.5em',
        background: look.background ?? 'transparent',
        textShadow: look.background ? '' : SHADOW,
        color: look.text,
        fontFamily: look.font,
        fontWeight: '600',
        fontSize: `${Math.max(10, Math.min(height * 0.38, 30))}px`,
        whiteSpace: 'nowrap',
        overflow: 'hidden',
        pointerEvents: 'none',
        zIndex: '10',
        backfaceVisibility: 'hidden',
    } satisfies Partial<CSSStyleDeclaration>);

    const name = document.createElement('b');
    name.textContent = brand.name;
    Object.assign(name.style, { color: look.accent, fontWeight: '800' });
    const dot = document.createElement('span');
    dot.textContent = '·';
    dot.style.opacity = '0.6';
    const host = document.createElement('span');
    host.textContent = brand.host;
    back.append(name, dot, host);

    return back;
}

/** Shrinks the text until it fits the face (long hosts, narrow widgets). */
function fit(back: HTMLElement): void {
    let size = parseFloat(back.style.fontSize);
    while (back.scrollWidth > back.clientWidth && size > 8) {
        size *= 0.9;
        back.style.fontSize = `${size}px`;
    }
}

type Options = {
    root: HTMLElement;
    brand: RenderBrandData;
    /** Null → custom-code widget (neutral pill, the iframe cannot be measured). */
    config: () => WidgetConfigData | null;
    custom: boolean;
    /** Something is on screen right now (paused, hidden or empty widgets do not turn). */
    visible: () => boolean;
    reducedMotion: boolean;
    now?: () => number;
};

/** Starts the clock-aligned flips; returns a function that stops them. */
export function startBrandFlip({ root, brand, config, custom, visible, reducedMotion, now = Date.now }: Options) {
    let timer: ReturnType<typeof setTimeout> | undefined;
    let stopped = false;
    const wait = (ms: number) =>
        new Promise<void>((resolve) => {
            timer = setTimeout(resolve, ms);
        });

    const hide = reducedMotion ? { opacity: '0' } : { transform: 'perspective(60em) rotateY(90deg)' };
    const show = reducedMotion ? { opacity: '1' } : { transform: 'perspective(60em) rotateY(0deg)' };
    const hiddenBack = reducedMotion ? { opacity: '0' } : { transform: 'perspective(60em) rotateY(-90deg)' };
    const property = reducedMotion ? 'opacity' : 'transform';

    const animate = (els: HTMLElement[], to: Partial<CSSStyleDeclaration>, easing: string) => {
        for (const el of els) {
            el.style.transition = `${property} ${TURN_MS}ms ${easing}`;
            Object.assign(el.style, to);
        }
        return wait(TURN_MS);
    };

    const flip = async () => {
        const box = custom ? null : templateBox(root);
        if (!visible() || (!custom && !box)) return;

        // Front: every child of the root (the template, or the custom iframes), turning around the widget's center.
        const fronts = Array.from(root.children).filter((el): el is HTMLElement => el instanceof HTMLElement);
        for (const el of fronts) {
            const r = el.getBoundingClientRect();
            const cx = box ? box.left + box.width / 2 - r.left : 0;
            const cy = box ? box.top + box.height / 2 - r.top : 0;
            el.style.transformOrigin = `${cx}px ${cy}px`;
        }

        const back = createBack(brand, lookFor(config()), box);
        Object.assign(back.style, hiddenBack);
        document.body.appendChild(back);
        fit(back);
        void back.offsetWidth; // start the transition from the hidden state

        await animate(fronts, hide, 'ease-in');
        if (stopped) return back.remove();
        await animate([back], show, 'ease-out');
        await wait(brand.showSeconds * 1000);
        if (stopped) return back.remove();
        await animate([back], hiddenBack, 'ease-in');
        await animate(fronts, show, 'ease-out');

        back.remove();
        for (const el of fronts) {
            el.style.transition = '';
            el.style.transform = '';
            el.style.opacity = '';
            el.style.transformOrigin = '';
        }
    };

    const schedule = () => {
        if (stopped) return;
        timer = setTimeout(
            async () => {
                await flip();
                schedule();
            },
            msUntilNext(now(), brand.everySeconds) || brand.everySeconds * 1000,
        );
    };

    schedule();

    return () => {
        stopped = true;
        clearTimeout(timer);
    };
}
