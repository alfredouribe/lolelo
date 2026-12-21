import {
    autocompletion,
    closeBrackets,
    closeBracketsKeymap,
    completionKeymap,
    type CompletionSource,
} from '@codemirror/autocomplete';
import { defaultKeymap, history, historyKeymap, indentWithTab } from '@codemirror/commands';
import { css as cssLanguage } from '@codemirror/lang-css';
import { html as htmlLanguage } from '@codemirror/lang-html';
import {
    bracketMatching,
    foldGutter,
    foldKeymap,
    HighlightStyle,
    indentOnInput,
    syntaxHighlighting,
} from '@codemirror/language';
import { type Diagnostic as CmDiagnostic, lintGutter, setDiagnostics } from '@codemirror/lint';
import { highlightSelectionMatches, search, searchKeymap } from '@codemirror/search';
import { Compartment, EditorState, type Extension } from '@codemirror/state';
import {
    drawSelection,
    EditorView,
    highlightActiveLine,
    highlightActiveLineGutter,
    hoverTooltip,
    keymap,
    lineNumbers,
} from '@codemirror/view';
import { tags } from '@lezer/highlight';
import { forwardRef, useEffect, useImperativeHandle, useRef } from 'react';

import type { CodeDiagnosticData, CodeSource, TemplateFilterDocData, TemplateVariableDocData } from '@/types/generated';

import { completionContext, insideTag, suggestions, wordAt } from './completions';

export type CodeEditorHandle = {
    /** Moves the cursor to a 1-based line/column and focuses the editor (AC-007-06). */
    goTo: (line: number, column: number) => void;
};

type Props = {
    value: string;
    onChange: (value: string) => void;
    language: CodeSource;
    label: string;
    readOnly?: boolean;
    diagnostics: Pick<CodeDiagnosticData, 'line' | 'column' | 'message' | 'severity'>[];
    variables: TemplateVariableDocData[];
    filters: TemplateFilterDocData[];
    /** Values of the current preview, shown on hover (AC-007-05). */
    previewValues?: Record<string, unknown> | null;
};

const theme = EditorView.theme(
    {
        '&': { backgroundColor: '#0a0a0a', color: '#e5e5e5', fontSize: '13px', height: '100%' },
        '.cm-scroller': { fontFamily: "'Roboto Mono', ui-monospace, monospace", lineHeight: '1.6' },
        '.cm-content': { caretColor: '#f59e0b' },
        '.cm-cursor': { borderLeftColor: '#f59e0b' },
        '.cm-gutters': { backgroundColor: '#0a0a0a', color: '#525252', border: 'none' },
        '.cm-activeLine, .cm-activeLineGutter': { backgroundColor: '#ffffff08' },
        '&.cm-focused .cm-selectionBackground, .cm-selectionBackground, ::selection': { backgroundColor: '#f59e0b33' },
        '.cm-tooltip': { backgroundColor: '#171717', border: '1px solid #404040', color: '#e5e5e5' },
        '.cm-tooltip-autocomplete > ul > li[aria-selected]': { backgroundColor: '#f59e0b', color: '#0a0a0a' },
        '.cm-panels': { backgroundColor: '#171717', color: '#e5e5e5' },
        '.cm-searchMatch': { backgroundColor: '#f59e0b44' },
        '.cm-hover': { padding: '6px 8px', maxWidth: '320px', fontSize: '12px' },
    },
    { dark: true },
);

const highlight = HighlightStyle.define([
    { tag: tags.tagName, color: '#fca5a5' },
    { tag: tags.attributeName, color: '#fdba74' },
    { tag: [tags.string, tags.attributeValue], color: '#86efac' },
    { tag: tags.comment, color: '#737373', fontStyle: 'italic' },
    { tag: [tags.propertyName], color: '#93c5fd' },
    { tag: [tags.number, tags.unit], color: '#fcd34d' },
    { tag: [tags.keyword, tags.modifier, tags.atom], color: '#c4b5fd' },
    { tag: [tags.className, tags.labelName], color: '#fde68a' },
    { tag: tags.angleBracket, color: '#a3a3a3' },
]);

/** Line/column (1-based, from the backend) → document offset, clamped to the document. */
function offsetOf(state: EditorState, line: number, column: number): number {
    const l = state.doc.line(Math.min(Math.max(line, 1), state.doc.lines));
    return Math.min(l.from + Math.max(column - 1, 0), l.to);
}

function format(value: unknown): string {
    if (value === null || value === undefined) return 'null';
    return typeof value === 'string' ? `"${value}"` : String(value);
}

/**
 * CodeMirror 6 editor of one tab (AC-007-04/05/06). Loaded only in code mode (lazy chunk).
 * Esc then Tab leaves the editor (CodeMirror's own escape for indentWithTab).
 */
const CodeEditor = forwardRef<CodeEditorHandle, Props>(function CodeEditor(
    { value, onChange, language, label, readOnly = false, diagnostics, variables, filters, previewValues },
    ref,
) {
    const host = useRef<HTMLDivElement>(null);
    const view = useRef<EditorView | null>(null);
    const readOnlyCompartment = useRef(new Compartment());
    // Read by the extensions, which are built once.
    const live = useRef({ onChange, variables, filters, previewValues });
    live.current = { onChange, variables, filters, previewValues };

    useImperativeHandle(ref, () => ({
        goTo(line, column) {
            const v = view.current;
            if (!v) return;
            const at = offsetOf(v.state, line, column);
            v.dispatch({ selection: { anchor: at }, scrollIntoView: true });
            v.focus();
        },
    }));

    useEffect(() => {
        if (!host.current) return;

        const complete: CompletionSource = (context) => {
            const line = context.state.doc.lineAt(context.pos);
            const before = line.text.slice(0, context.pos - line.from);
            const where = completionContext(before);
            if (!where) return null;
            const options = suggestions(where, live.current.variables, live.current.filters);
            if (options.length === 0 && !context.explicit) return null;

            return {
                from: line.from + where.from,
                options: options.map((s) => ({
                    label: s.label,
                    detail: s.detail,
                    info: s.info,
                    apply: s.apply,
                    type: s.type,
                })),
                validFor: /^[a-z_]*$/,
            };
        };

        const hover = hoverTooltip((v, pos) => {
            const line = v.state.doc.lineAt(pos);
            const offset = pos - line.from;
            if (!insideTag(line.text, offset)) return null;
            const found = wordAt(line.text, offset);
            if (!found) return null;

            const variable = live.current.variables.find((d) => d.name === found.word);
            const filter = variable ? undefined : live.current.filters.find((d) => d.name === found.word);
            if (!variable && !filter) return null;

            return {
                pos: line.from + found.from,
                end: line.from + found.to,
                above: true,
                create() {
                    const dom = document.createElement('div');
                    dom.className = 'cm-hover';
                    const title = document.createElement('strong');
                    title.textContent = variable
                        ? `${variable.name}: ${variable.type}${variable.nullable ? '?' : ''}`
                        : filter!.signature;
                    const text = document.createElement('p');
                    text.textContent = variable ? variable.description : filter!.description;
                    const example = document.createElement('p');
                    example.style.color = '#a3a3a3';
                    const values = live.current.previewValues;
                    example.textContent =
                        variable && values && variable.name in values
                            ? `= ${format(values[variable.name])}`
                            : `${variable ? variable.example : filter!.example}`;
                    dom.append(title, text, example);
                    return { dom };
                },
            };
        });

        const extensions: Extension[] = [
            lineNumbers(),
            highlightActiveLineGutter(),
            foldGutter(),
            lintGutter(),
            history(),
            drawSelection(),
            indentOnInput(),
            bracketMatching(),
            closeBrackets(),
            highlightActiveLine(),
            highlightSelectionMatches(),
            search({ top: true }),
            language === 'html' ? htmlLanguage() : cssLanguage(),
            syntaxHighlighting(highlight),
            autocompletion({ override: language === 'html' ? [complete] : undefined, activateOnTyping: true }),
            hover,
            keymap.of([
                ...closeBracketsKeymap,
                ...defaultKeymap,
                ...searchKeymap,
                ...historyKeymap,
                ...foldKeymap,
                ...completionKeymap,
                indentWithTab,
            ]),
            theme,
            readOnlyCompartment.current.of([EditorState.readOnly.of(readOnly), EditorView.editable.of(!readOnly)]),
            EditorView.contentAttributes.of({ 'aria-label': label }),
            EditorView.updateListener.of((update) => {
                if (update.docChanged) live.current.onChange(update.state.doc.toString());
            }),
        ];

        view.current = new EditorView({
            parent: host.current,
            state: EditorState.create({ doc: value, extensions }),
        });

        return () => {
            view.current?.destroy();
            view.current = null;
        };
        // Built once per tab; value/readOnly/diagnostics sync below.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [language]);

    // External value changes (starter, revision): replace the document.
    useEffect(() => {
        const v = view.current;
        if (v && v.state.doc.toString() !== value) {
            v.dispatch({ changes: { from: 0, to: v.state.doc.length, insert: value } });
        }
    }, [value]);

    useEffect(() => {
        view.current?.dispatch({
            effects: readOnlyCompartment.current.reconfigure([
                EditorState.readOnly.of(readOnly),
                EditorView.editable.of(!readOnly),
            ]),
        });
    }, [readOnly]);

    useEffect(() => {
        const v = view.current;
        if (!v) return;
        const items: CmDiagnostic[] = diagnostics.map((d) => {
            const from = offsetOf(v.state, d.line, d.column);
            const lineEnd = v.state.doc.lineAt(from).to;
            const word = /^[^\s<>{}]+/.exec(v.state.sliceDoc(from, lineEnd))?.[0].length ?? 1;
            return { from, to: Math.min(from + Math.max(word, 1), lineEnd), severity: d.severity, message: d.message };
        });
        v.dispatch(setDiagnostics(v.state, items));
    }, [diagnostics]);

    return <div ref={host} className="h-full min-h-[320px] overflow-hidden" data-testid={`code-editor-${language}`} />;
});

export default CodeEditor;
