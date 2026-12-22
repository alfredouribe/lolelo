import { describe, expect, it, vi } from 'vitest';

import type { WidgetConfigData } from '@/types/generated';

import { formatWinrate, streakLong, streakShort } from './labels';
import { fitName, NAME_FONT, nameFont, orderedFields, rootStyle, SCALE, scheduleFit, withAlpha } from './styles';

const config: WidgetConfigData = {
    visibleFields: ['lp', 'emblem', 'rank'],
    colors: { text: '#FFFFFF', accent: '#C8AA6E', background: '#000000', win: '#00FF00', loss: '#FF0000' },
    fontFamily: 'roboto_mono',
    size: 'lg',
    align: 'right',
    transparentBackground: false,
    locale: 'es',
    nameScale: 100,
};

describe('styles', () => {
    it('scales sm 0.75 · md 1 · lg 1.5 · xl 2 (AC-004-18)', () => {
        expect(SCALE).toEqual({ sm: 0.75, md: 1, lg: 1.5, xl: 2 });
        expect(rootStyle(config).fontSize).toBe('24px');
        expect(rootStyle(config).textAlign).toBe('right');
    });

    it('keeps the user order of visible fields, restricted to the allowed ones', () => {
        expect(orderedFields(config, ['emblem', 'rank', 'lp'])).toEqual(['lp', 'emblem', 'rank']);
        expect(orderedFields(config, ['rank'])).toEqual(['rank']);
    });

    it('applies opacity to 6 and 8 digit hex colors', () => {
        expect(withAlpha('#C8AA6E', 0.5)).toBe('#C8AA6E80');
        expect(withAlpha('#0A0A0FCC', 0.5)).toBe('#0A0A0F66');
        expect(withAlpha('#ffffff', 2)).toBe('#FFFFFFFF');
    });
});

describe('name fit (AC-004-18, AC-004-27, CR-009)', () => {
    /** A box whose content width follows the text font, like the real layout. */
    function boxes(client: number, natural: number, scale = '1') {
        const box = document.createElement('span');
        const text = document.createElement('span');
        box.style.setProperty('--w-name-scale', scale);
        const fit = () => Number(/\* ([\d.]+)em/.exec(text.style.fontSize)?.[1] ?? 1);
        Object.defineProperty(box, 'clientWidth', { value: client });
        Object.defineProperty(box, 'scrollWidth', { get: () => Math.ceil(natural * Number(scale) * fit()) });
        return { box, text };
    }

    it('passes nameScale to the templates as --w-name-scale', () => {
        expect(rootStyle(config)).toHaveProperty('--w-name-scale', '1');
        expect(rootStyle({ ...config, nameScale: 75 })).toHaveProperty('--w-name-scale', '0.75');
    });

    it('leaves a name that fits at the scaled size', () => {
        const { box, text } = boxes(200, 200);
        fitName(box, text);
        expect(text.style.fontSize).toBe(NAME_FONT);
    });

    it('shrinks a long name just enough to fit', () => {
        const { box, text } = boxes(181, 200);
        fitName(box, text);
        expect(text.style.fontSize).toBe(nameFont(0.9));
    });

    it('never goes below 65 %, the ellipsis covers the rest', () => {
        const { box, text } = boxes(100, 400);
        fitName(box, text);
        expect(text.style.fontSize).toBe(nameFont(0.65));
    });

    it('keeps measuring when the width is not linear', () => {
        const box = document.createElement('span');
        const text = document.createElement('span');
        const fit = () => Number(/\* ([\d.]+)em/.exec(text.style.fontSize)?.[1] ?? 1);
        Object.defineProperty(box, 'clientWidth', { value: 224 });
        // 30 px of letter-spacing that does not shrink with the font.
        Object.defineProperty(box, 'scrollWidth', { get: () => Math.ceil(30 + 250 * fit()) });
        fitName(box, text);
        expect(box.scrollWidth).toBeLessThanOrEqual(224);
    });

    it('lets a big nameScale shrink down to 65 % of the template size', () => {
        const { box, text } = boxes(130, 200, '1.5');
        fitName(box, text);
        // 0.65 / 1.5 ≈ 0.433 of the scaled size = 0.65 of the template size.
        expect(box.scrollWidth).toBeLessThanOrEqual(130);
        expect(text.style.fontSize).toBe(nameFont(0.433));
    });

    it('batches every queued name into one frame (CR-011)', () => {
        const frames: FrameRequestCallback[] = [];
        const raf = vi.spyOn(window, 'requestAnimationFrame').mockImplementation((cb) => frames.push(cb));
        const a = boxes(181, 200);
        const b = boxes(100, 400);
        document.body.append(a.box, b.box);

        scheduleFit(a.box, a.text);
        scheduleFit(b.box, b.text);
        expect(frames).toHaveLength(1);
        expect(a.text.style.fontSize).toBe('');

        frames[0]!(0);
        expect(a.text.style.fontSize).toBe(nameFont(0.9));
        expect(b.text.style.fontSize).toBe(nameFont(0.65));
        raf.mockRestore();
        a.box.remove();
        b.box.remove();
    });

    it('skips hidden boxes', () => {
        const { box, text } = boxes(0, 300);
        fitName(box, text);
        expect(text.style.fontSize).toBe(NAME_FONT);
    });
});

describe('labels', () => {
    it('formats streaks in both locales (AC-004-19)', () => {
        expect(streakShort(3, 'win', 'es')).toBe('3V');
        expect(streakShort(-4, 'loss', 'en')).toBe('4L');
        expect(streakLong(3, 'win', 'es')).toBe('3 victorias seguidas');
        expect(streakLong(-2, 'loss', 'en')).toBe('2 losses in a row');
    });

    it('rounds the winrate', () => {
        expect(formatWinrate(54.6)).toBe('55%');
    });
});
