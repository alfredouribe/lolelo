import { describe, expect, it } from 'vitest';

import type { WidgetConfigData } from '@/types/generated';

import { formatWinrate, streakLong, streakShort } from './labels';
import { orderedFields, rootStyle, SCALE, withAlpha } from './styles';

const config: WidgetConfigData = {
    visibleFields: ['lp', 'emblem', 'rank'],
    colors: { text: '#FFFFFF', accent: '#C8AA6E', background: '#000000', win: '#00FF00', loss: '#FF0000' },
    fontFamily: 'roboto_mono',
    size: 'lg',
    align: 'right',
    transparentBackground: false,
    locale: 'es',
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
