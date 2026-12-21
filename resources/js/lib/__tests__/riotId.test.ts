import { describe, expect, it } from 'vitest';

import { contrastRatio } from '../contrast';
import { formatRiotId, parseRiotId, splitRiotId } from '../riotId';

describe('parseRiotId (AC-004-20)', () => {
    it.each([
        ['Kaiser#LAN', { gameName: 'Kaiser', tagLine: 'LAN' }],
        ['  Kaiser # LAN ', { gameName: 'Kaiser', tagLine: 'LAN' }],
        ['Hide on bush#KR1', { gameName: 'Hide on bush', tagLine: 'KR1' }],
        ['A#B#C12', { gameName: 'A#B', tagLine: 'C12' }],
        ['Ñandú#ÑÑ', { gameName: 'Ñandú', tagLine: 'ÑÑ' }],
    ])('parses %j', (input, expected) => {
        expect(parseRiotId(input)).toEqual(expected);
    });

    it.each(['Kaiser', 'Ka#LAN', 'Kaiser#L', 'Kaiser#TOOLONG', 'Kaiser#LA N', '#LAN', 'Supercalifragilist#LAN'])(
        'rejects %j',
        (input) => {
            expect(parseRiotId(input)).toBeNull();
        },
    );

    it('splits without validating and formats back', () => {
        expect(splitRiotId('Kaiser')).toEqual({ gameName: 'Kaiser', tagLine: '' });
        expect(formatRiotId({ gameName: 'Kaiser', tagLine: 'LAN' })).toBe('Kaiser#LAN');
    });
});

describe('contrastRatio (AC-004-12)', () => {
    it('matches the WCAG reference values', () => {
        expect(contrastRatio('#000000', '#FFFFFF')).toBeCloseTo(21, 1);
        expect(contrastRatio('#FFFFFF', '#FFFFFF')).toBeCloseTo(1, 5);
        expect(contrastRatio('#767676', '#FFFFFF')).toBeCloseTo(4.54, 1);
    });

    it('ignores alpha', () => {
        expect(contrastRatio('#F5F5F5', '#0A0A0FCC')).toBeCloseTo(contrastRatio('#F5F5F5', '#0A0A0F'), 5);
    });
});
