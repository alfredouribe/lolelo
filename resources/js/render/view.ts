import type { WidgetRenderData, WidgetVariablesData } from '@/types/generated';

/**
 * What the widget paints for a response (AC-005-04): ok/stale → its data; unavailable → its
 * data or, failing that, the last data ever painted; pending/disabled → nothing.
 */
export function visibleVariables(
    data: WidgetRenderData,
    lastKnown: WidgetVariablesData | null,
): WidgetVariablesData | null {
    switch (data.status) {
        case 'ok':
        case 'stale':
            return data.variables;
        case 'unavailable':
            return data.variables ?? lastKnown;
        default:
            return null;
    }
}

export type CustomPaint = { hash: string; html: string };

/**
 * The custom-code counterpart of visibleVariables (AC-009-12, AC-005-04): ok/stale → its html;
 * unavailable → its html or the last one painted; pending/disabled → nothing.
 */
export function visibleCustom(data: WidgetRenderData, lastKnown: CustomPaint | null): CustomPaint | null {
    const own =
        data.customHtml !== null && data.customHash !== null ? { hash: data.customHash, html: data.customHtml } : null;
    switch (data.status) {
        case 'ok':
        case 'stale':
            return own;
        case 'unavailable':
            return own ?? lastKnown;
        default:
            return null;
    }
}

/** render.show URL → render.data URL, keeping the query string (stubs read ?status=). */
export function dataUrl(location: Pick<Location, 'pathname' | 'search'>): string {
    return `${location.pathname.replace(/\/+$/, '')}/data${location.search}`;
}

/** Q-005-2: `?bg=checker` paints a checkerboard behind the widget, only to test in a browser. */
export const CHECKER_BACKGROUND = 'repeating-conic-gradient(#9ca3af 0% 25%, #e5e7eb 0% 50%) 50% / 20px 20px';
