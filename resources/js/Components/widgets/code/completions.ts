import type { TemplateFilterDocData, TemplateVariableDocData } from '@/types/generated';

/**
 * Autocomplete inside `{{ … }}` (AC-007-05), without CodeMirror so it can be tested alone.
 * `before` is the text of the current line up to the cursor.
 */
export type CompletionContext =
    | { kind: 'variable'; from: number; prefix: string }
    | { kind: 'filter'; from: number; prefix: string }
    | { kind: 'block'; from: number; prefix: string };

export type Suggestion = { label: string; detail: string; info: string; apply: string; type: string };

/** Where the cursor is inside an open `{{`, if it is. Offsets are relative to `before`. */
export function completionContext(before: string): CompletionContext | null {
    const open = before.lastIndexOf('{{');
    if (open === -1 || before.indexOf('}}', open) !== -1) return null;

    const inside = before.slice(open + 2);

    const block = /^#\s*([a-z]*)$/.exec(inside);
    if (block) return { kind: 'block', from: before.length - block[1]!.length, prefix: block[1]! };

    // After a block keyword the condition is a variable: {{#if wins}}, {{#unless streak}}
    const condition = /^#\s*(?:if|unless)\s+([a-z_]*)$/.exec(inside);
    if (condition) return { kind: 'variable', from: before.length - condition[1]!.length, prefix: condition[1]! };

    if (inside.startsWith('/') || inside.startsWith('else') || inside.startsWith('#')) return null;

    const filter = /\|\s*([a-z_]*)$/.exec(inside);
    if (filter) return { kind: 'filter', from: before.length - filter[1]!.length, prefix: filter[1]! };

    const variable = /^\s*([a-z_]*)$/.exec(inside);
    if (variable) return { kind: 'variable', from: before.length - variable[1]!.length, prefix: variable[1]! };

    return null;
}

const BLOCKS: Suggestion[] = [
    { label: 'if', detail: '{{#if x}}…{{/if}}', info: '', apply: 'if ', type: 'keyword' },
    { label: 'unless', detail: '{{#unless x}}…{{/unless}}', info: '', apply: 'unless ', type: 'keyword' },
];

export function suggestions(
    context: CompletionContext,
    variables: TemplateVariableDocData[],
    filters: TemplateFilterDocData[],
): Suggestion[] {
    const starts = (label: string) => label.startsWith(context.prefix);

    switch (context.kind) {
        case 'block':
            return BLOCKS.filter((b) => starts(b.label));
        case 'filter':
            return filters
                .filter((f) => starts(f.name))
                .map((f) => ({
                    label: f.name,
                    detail: f.signature,
                    info: `${f.description} — ${f.example}`,
                    apply: f.name,
                    type: 'function',
                }));
        case 'variable':
            return variables
                .filter((v) => starts(v.name))
                .map((v) => ({
                    label: v.name,
                    detail: v.nullable ? `${v.type}?` : v.type,
                    info: `${v.description} — ${v.example}`,
                    apply: v.name,
                    type: 'variable',
                }));
    }
}

/** The `[a-z_]` word around `pos` in `line`, for hover (AC-007-05). */
export function wordAt(line: string, pos: number): { word: string; from: number; to: number } | null {
    let from = pos;
    let to = pos;
    while (from > 0 && /[a-z_]/.test(line[from - 1]!)) from--;
    while (to < line.length && /[a-z_]/.test(line[to]!)) to++;
    if (from === to) return null;

    return { word: line.slice(from, to), from, to };
}

/** Whether offset `pos` of `line` is inside a `{{ … }}`. */
export function insideTag(line: string, pos: number): boolean {
    const open = line.lastIndexOf('{{', pos);
    if (open === -1) return false;
    const close = line.indexOf('}}', open);

    return close === -1 || close >= pos;
}

/** "L3:C7 message" lines of a save error (SaveCustomCode) → line, column, message. */
export function parseFieldError(text: string): { line: number; column: number; message: string }[] {
    return text
        .split('\n')
        .map((row) => /^L(\d+):C(\d+) (.*)$/.exec(row))
        .filter((m): m is RegExpExecArray => m !== null)
        .map((m) => ({ line: Number(m[1]), column: Number(m[2]), message: m[3]! }));
}

/** UTF-8 size, as the backend counts it (TOO_LARGE, AC-007-12). */
export function byteSize(text: string): number {
    return new TextEncoder().encode(text).length;
}

export const MAX_CODE_BYTES = 50 * 1024;
