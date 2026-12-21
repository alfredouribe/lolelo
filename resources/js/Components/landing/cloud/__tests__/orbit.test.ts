import { describe, expect, it } from 'vitest';

import { SAMPLE_VARIABLES } from '@/render/templates/samples';
import { allTemplates as templates } from '@/test/widgets';

import { buildDeck } from '../deck';
import { ORBIT, type Motion, addScroll, introAt, makeNodes, pose, radiiFor, step } from '../orbit';

const radii = { x: 620, y: 520 };
const settle = (m: Motion, frames: number, hovering = false) => {
    let out = m;
    for (let i = 0; i < frames; i++) out = step(out, 1, hovering);
    return out;
};

describe('orbit (CR-003)', () => {
    it('spreads the nodes over the whole sphere, deterministically', () => {
        const nodes = makeNodes(34);
        expect(nodes).toHaveLength(34);
        expect(nodes[0]!.y).toBe(-1);
        expect(nodes[33]!.y).toBe(1);
        expect(makeNodes(34)).toEqual(nodes);
        nodes.forEach((n) => {
            expect(n.rx).toBeGreaterThanOrEqual(-25);
            expect(n.rx).toBeLessThanOrEqual(5);
            expect(Math.abs(n.rz)).toBeLessThanOrEqual(9);
        });
    });

    it('draws the front big and opaque, the back small and faint (AC-006-13)', () => {
        const node = { theta: 0, y: 0.6, r: 1, rx: 0, rz: 0, scaleJitter: 1 };
        const front = pose(node, Math.PI / 2, 1, radii); // sin = 1
        const back = pose(node, -Math.PI / 2, 1, radii);

        expect(front.scale).toBeCloseTo(ORBIT.scaleFront);
        expect(back.scale).toBeCloseTo(ORBIT.scaleBack);
        expect(front.opacity).toBeGreaterThan(0.9);
        expect(back.opacity).toBeLessThan(0.1);
        expect(front.zIndex).toBeGreaterThan(back.zIndex);
        expect(front.zIndex).toBeLessThan(200); // always under the headline
    });

    it('hides the top band and dims cards right behind the headline', () => {
        const top = pose({ theta: 0, y: -0.98, r: 0.2, rx: 0, rz: 0, scaleJitter: 1 }, Math.PI / 2, 1, radii);
        const center = pose({ theta: 0, y: 0, r: 1, rx: 0, rz: 0, scaleJitter: 1 }, Math.PI / 2, 1, radii);
        expect(top.opacity).toBe(0);
        expect(center.opacity).toBeLessThan(0.35);
    });

    it('is invisible before its entrance and sweeps into place', () => {
        const node = makeNodes(34)[20]!;
        expect(pose(node, 0, 0, radii).opacity).toBe(0);
        expect(introAt(0, 0)).toBe(0);
        expect(introAt(33, 5000)).toBe(1);
        expect(introAt(10, 900)).toBeLessThan(introAt(0, 900));
    });

    it('spins at the base speed and slows down on hover (AC-006-14)', () => {
        const base = settle({ angle: 0, velocity: ORBIT.baseSpeed, impulse: 0 }, 60);
        expect(base.velocity).toBeCloseTo(ORBIT.baseSpeed);

        const hovered = settle(base, 60, true);
        expect(hovered.velocity).toBeCloseTo(ORBIT.baseSpeed * ORBIT.hoverFactor, 4);
    });

    it('scroll speeds it up in the scroll direction and decays in under a second', () => {
        const start: Motion = { angle: 0, velocity: ORBIT.baseSpeed, impulse: 0 };

        const down = settle(addScroll(start, 80), 10);
        expect(down.velocity).toBeGreaterThan(ORBIT.baseSpeed * 5);

        const up = settle(addScroll(start, -80), 10);
        expect(up.velocity).toBeLessThan(0);

        const later = settle(addScroll(start, 80), 60); // 1 s at 60 fps
        expect(Math.abs(later.velocity - ORBIT.baseSpeed)).toBeLessThan(ORBIT.baseSpeed * 0.5);
    });

    it('caps the impulse of a huge scroll jump', () => {
        expect(addScroll({ angle: 0, velocity: 0, impulse: 0 }, 100000).impulse).toBe(ORBIT.maxImpulse);
    });

    it('shrinks the cloud on phones', () => {
        expect(radiiFor(390, 844).x).toBeCloseTo(620 * 0.55);
        expect(radiiFor(1280, 900).x).toBe(620);
    });
});

describe('deck (CR-003)', () => {
    it('cycles the 8 selected templates with varied made-up players, in the visitor language', () => {
        const deck = buildDeck(templates, SAMPLE_VARIABLES.ranked, 'en', 34);

        expect(deck).toHaveLength(34);
        expect(deck.slice(0, 9).map((c) => c.template.slug)).toEqual([
            'card',
            'clockwork',
            'neon',
            'abyss',
            'esports',
            'spectral',
            'glass',
            'circuit',
            'card',
        ]);
        expect(new Set(deck.map((c) => c.variables.tier)).size).toBeGreaterThanOrEqual(8);
        expect(new Set(deck.map((c) => c.id)).size).toBe(34);
        deck.forEach((c) => {
            expect(c.config.locale).toBe('en');
            expect(c.config.size).toBe('md');
            expect(c.variables.winrate).toBeGreaterThan(0);
        });
        const apex = deck.find((c) => c.variables.tier === 'CHALLENGER')!;
        expect(apex.variables.division).toBeNull();
        expect(apex.variables.rank_label).toBe('Challenger');
    });

    it('is empty without templates', () => {
        expect(buildDeck([], SAMPLE_VARIABLES.ranked, 'es', 34)).toEqual([]);
    });
});
