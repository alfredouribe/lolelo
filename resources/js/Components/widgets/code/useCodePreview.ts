import { useEffect, useRef, useState } from 'react';

import { customPreview } from '@/lib/customPreview';
import type { CodeDiagnosticData, CustomPreviewRequestData, ErrorData, WidgetVariablesData } from '@/types/generated';

import { byteSize, MAX_CODE_BYTES } from './completions';

export const PREVIEW_DEBOUNCE_MS = 400;

export type PreviewSourceRequest = Omit<CustomPreviewRequestData, 'html' | 'css'>;

export type CodePreviewState = {
    /** Last preview without errors: kept on screen while the code has errors (AC-007-07). */
    html: string | null;
    css: string | null;
    /** The code changed into something with errors since `html` was painted. */
    outdated: boolean;
    loading: boolean;
    diagnostics: CodeDiagnosticData[];
    variables: WidgetVariablesData | null;
    error: { status: number; error: ErrorData } | null;
};

const initial: CodePreviewState = {
    html: null,
    css: null,
    outdated: false,
    loading: false,
    diagnostics: [],
    variables: null,
    error: null,
};

/**
 * Live preview of the custom code (AC-007-07): POST widgets.preview 400 ms after the last change;
 * a newer request aborts the one in flight. Over 50 KB nothing is sent (AC-007-12). `enabled`
 * false (kill switch) sends nothing.
 */
export function useCodePreview(
    html: string,
    css: string,
    source: PreviewSourceRequest,
    enabled = true,
): CodePreviewState {
    const [state, setState] = useState<CodePreviewState>(initial);
    const sourceKey = JSON.stringify(source);
    const latest = useRef(0);

    useEffect(() => {
        if (!enabled || html.trim() === '' || byteSize(html) > MAX_CODE_BYTES || byteSize(css) > MAX_CODE_BYTES) {
            setState((s) => ({ ...s, loading: false, outdated: s.html !== null && html.trim() !== '' }));
            return;
        }

        const controller = new AbortController();
        const id = ++latest.current;
        setState((s) => ({ ...s, loading: true }));

        const timer = window.setTimeout(() => {
            customPreview({ ...(JSON.parse(sourceKey) as PreviewSourceRequest), html, css }, controller.signal)
                .then((outcome) => {
                    if (id !== latest.current) return;
                    setState((s) => {
                        if (outcome.kind === 'ok') {
                            const { data } = outcome;
                            const painted = data.html !== null;
                            return {
                                html: painted ? data.html : s.html,
                                css: painted ? data.css : s.css,
                                outdated: !painted && s.html !== null,
                                loading: false,
                                diagnostics: data.diagnostics,
                                variables: data.variables,
                                error: null,
                            };
                        }
                        if (outcome.kind === 'invalid') {
                            return {
                                ...s,
                                loading: false,
                                outdated: s.html !== null,
                                error: {
                                    status: 422,
                                    error: {
                                        code: 'VALIDATION_FAILED',
                                        message: Object.values(outcome.errors)[0] ?? '',
                                        retryAfter: null,
                                    },
                                },
                            };
                        }
                        return {
                            ...s,
                            loading: false,
                            outdated: s.html !== null,
                            error: { status: outcome.status, error: outcome.error },
                        };
                    });
                })
                .catch(() => {
                    // aborted by a newer change
                });
        }, PREVIEW_DEBOUNCE_MS);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [html, css, sourceKey, enabled]);

    return state;
}
