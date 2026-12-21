import { describe, expect, it } from 'vitest';

import type { TemplateFilterDocData, TemplateVariableDocData } from '@/types/generated';

import { byteSize, completionContext, insideTag, parseFieldError, suggestions, wordAt } from './completions';

const variables: TemplateVariableDocData[] = [
    { name: 'lp', type: 'number', nullable: true, description: 'LP', example: '57' },
    { name: 'level', type: 'number', nullable: false, description: 'Nivel', example: '342' },
    { name: 'rank_label', type: 'string', nullable: false, description: 'Rango', example: 'Oro I' },
];
const filters: TemplateFilterDocData[] = [
    { name: 'upper', signature: 'upper', description: 'Mayúsculas', example: 'ORO' },
    { name: 'default', signature: 'default("x")', description: 'Valor si es nulo', example: '—' },
];

describe('completionContext (AC-007-05)', () => {
    it('offers variables right after {{', () => {
        expect(completionContext('<p>{{ ')).toEqual({ kind: 'variable', from: 6, prefix: '' });
        expect(completionContext('<p>{{l')).toEqual({ kind: 'variable', from: 5, prefix: 'l' });
    });

    it('offers filters after a pipe', () => {
        expect(completionContext('{{ lp | up')).toEqual({ kind: 'filter', from: 8, prefix: 'up' });
        expect(completionContext('{{ lp |')).toEqual({ kind: 'filter', from: 7, prefix: '' });
    });

    it('offers if / unless after {{#, then variables', () => {
        expect(completionContext('{{#')).toEqual({ kind: 'block', from: 3, prefix: '' });
        expect(completionContext('{{#un')).toEqual({ kind: 'block', from: 3, prefix: 'un' });
        expect(completionContext('{{#if wi')).toEqual({ kind: 'variable', from: 6, prefix: 'wi' });
    });

    it('offers nothing outside a tag or in closing tags', () => {
        expect(completionContext('<p>lp')).toBeNull();
        expect(completionContext('{{ lp }} ')).toBeNull();
        expect(completionContext('{{/if')).toBeNull();
        expect(completionContext('{{ lp | default("x')).toBeNull();
    });
});

describe('suggestions', () => {
    it('filters variables by prefix with type and example', () => {
        const list = suggestions({ kind: 'variable', from: 0, prefix: 'l' }, variables, filters);
        expect(list.map((s) => s.label)).toEqual(['lp', 'level']);
        expect(list[0]).toMatchObject({ detail: 'number?', info: 'LP — 57' });
    });

    it('lists filters and blocks', () => {
        expect(suggestions({ kind: 'filter', from: 0, prefix: '' }, variables, filters).map((s) => s.label)).toEqual([
            'upper',
            'default',
        ]);
        expect(suggestions({ kind: 'block', from: 0, prefix: 'i' }, variables, filters).map((s) => s.label)).toEqual([
            'if',
        ]);
    });
});

describe('hover helpers', () => {
    it('finds the word under the cursor inside a tag', () => {
        const line = '<p>{{ rank_label | upper }}</p>';
        expect(wordAt(line, 9)).toEqual({ word: 'rank_label', from: 6, to: 16 });
        expect(insideTag(line, 9)).toBe(true);
        expect(insideTag(line, 1)).toBe(false);
    });
});

describe('parseFieldError', () => {
    it('reads the L:C lines of a save error', () => {
        expect(parseFieldError('L1:C6 La variable «nope» no existe.\nL3:C2 Otro')).toEqual([
            { line: 1, column: 6, message: 'La variable «nope» no existe.' },
            { line: 3, column: 2, message: 'Otro' },
        ]);
    });
});

it('counts bytes like the backend', () => {
    expect(byteSize('ñ')).toBe(2);
});
