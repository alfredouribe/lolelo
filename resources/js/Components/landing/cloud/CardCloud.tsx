import { useEffect, useMemo, useRef } from 'react';

import type { DeckCard } from './deck';
import { type Motion, ORBIT, addScroll, introAt, makeNodes, pose, radiiFor, step, transformOf } from './orbit';
import TemplateStage from './TemplateStage';

type Props = {
    cards: DeckCard[];
    /** Tile width in px (16:10). */
    tileWidth: number;
    /** Frozen while the preview dialog is open. */
    paused: boolean;
    reducedMotion: boolean;
    label: (card: DeckCard) => string;
    onOpen: (card: DeckCard, tile: HTMLElement) => void;
    /** Only the first `focusable` cards take part in the tab order (the rest repeat templates). */
    focusable?: number;
};

const FRAME_MS = 1000 / 60;

/**
 * The orbiting cloud (CR-003, AC-006-13/14/17). One rAF loop writes transform/opacity/z-index straight
 * to each <button>: no React state per frame. The loop stops while the scene is off screen.
 */
export default function CardCloud({ cards, tileWidth, paused, reducedMotion, label, onOpen, focusable = 8 }: Props) {
    const root = useRef<HTMLUListElement>(null);
    const buttons = useRef<(HTMLButtonElement | null)[]>([]);
    const nodes = useMemo(() => makeNodes(cards.length), [cards.length]);
    const hovered = useRef<number | null>(null);
    const pausedRef = useRef(paused);
    pausedRef.current = paused;

    useEffect(() => {
        const container = root.current;
        if (!container) return;

        let motion: Motion = { angle: 0, velocity: reducedMotion ? 0 : ORBIT.baseSpeed, impulse: 0 };
        let radii = radiiFor(window.innerWidth, window.innerHeight);
        const start = performance.now();
        let last = start;
        let raf = 0;
        let visible = true;
        let lastScroll = window.scrollY;

        const draw = (now: number) => {
            const elapsed = now - start;
            nodes.forEach((node, i) => {
                const el = buttons.current[i];
                if (!el) return;
                const p = pose(node, motion.angle, reducedMotion ? 1 : introAt(i, elapsed), radii);
                el.style.transform = transformOf(p, hovered.current === i ? 1.08 : 1);
                el.style.opacity = p.opacity.toFixed(3);
                el.style.zIndex = String(p.zIndex);
                el.style.pointerEvents = p.opacity < 0.25 ? 'none' : 'auto';
            });
        };

        const frame = (now: number) => {
            const frames = Math.min((now - last) / FRAME_MS, 4);
            last = now;
            if (!pausedRef.current) {
                motion = step(motion, frames, hovered.current !== null);
                draw(now);
            }
            raf = visible ? requestAnimationFrame(frame) : 0;
        };

        const onScroll = () => {
            const dy = window.scrollY - lastScroll;
            lastScroll = window.scrollY;
            if (!pausedRef.current) motion = addScroll(motion, dy);
        };
        const onResize = () => {
            radii = radiiFor(window.innerWidth, window.innerHeight);
            if (reducedMotion) draw(performance.now());
        };

        draw(start);
        window.addEventListener('resize', onResize);

        if (reducedMotion) {
            return () => window.removeEventListener('resize', onResize);
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        const io =
            typeof IntersectionObserver === 'function'
                ? new IntersectionObserver(([entry]) => {
                      visible = entry?.isIntersecting ?? true;
                      if (visible && !raf) {
                          last = performance.now();
                          raf = requestAnimationFrame(frame);
                      }
                  })
                : null;
        io?.observe(container);
        raf = requestAnimationFrame(frame);

        return () => {
            cancelAnimationFrame(raf);
            io?.disconnect();
            window.removeEventListener('scroll', onScroll);
            window.removeEventListener('resize', onResize);
        };
    }, [nodes, reducedMotion]);

    const tileHeight = Math.round((tileWidth * 10) / 16);

    return (
        <ul ref={root} className="absolute inset-0 z-0 [perspective:1200px]" data-testid="card-cloud">
            {cards.map((card, i) => {
                const inTabOrder = i < focusable;
                return (
                    <li key={card.id} className="contents">
                        <button
                            ref={(el) => {
                                buttons.current[i] = el;
                            }}
                            type="button"
                            data-card={card.id}
                            aria-label={label(card)}
                            aria-hidden={inTabOrder ? undefined : true}
                            tabIndex={inTabOrder ? 0 : -1}
                            onClick={(e) => onOpen(card, e.currentTarget.firstElementChild as HTMLElement)}
                            onPointerEnter={() => (hovered.current = i)}
                            onPointerLeave={() => (hovered.current = null)}
                            onFocus={() => (hovered.current = i)}
                            onBlur={() => (hovered.current = null)}
                            className="group absolute top-1/2 left-1/2 cursor-pointer rounded-[6px] opacity-0 will-change-transform focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-400"
                            style={{ width: tileWidth }}
                        >
                            <span className="block overflow-hidden rounded-[6px] bg-[#11141b] shadow-lg ring-1 ring-[#1f2533]/70 transition-shadow group-hover:ring-white/40">
                                <TemplateStage card={card} width={tileWidth} height={tileHeight} />
                            </span>
                        </button>
                    </li>
                );
            })}
        </ul>
    );
}
