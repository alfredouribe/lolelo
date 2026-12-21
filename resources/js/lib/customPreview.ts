import type { CodeRevisionData, CustomPreviewData, CustomPreviewRequestData, ErrorData } from '@/types/generated';

import { xsrfToken } from './tryPreview';

export type CustomPreviewOutcome =
    | { kind: 'ok'; data: CustomPreviewData }
    | { kind: 'error'; status: number; error: ErrorData }
    | { kind: 'invalid'; errors: Record<string, string> };

const headers = (): Record<string, string> => {
    const token = xsrfToken();
    return {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(token ? { 'X-XSRF-TOKEN': token } : {}),
    };
};

const fallback = (status: number): ErrorData => ({
    code: status === 429 ? 'RATE_LIMITED' : 'RIOT_UNAVAILABLE',
    message: '',
    retryAfter: null,
});

/** POST widgets.preview (AC-007-07, CR-004). Never throws on HTTP errors; aborts throw AbortError. */
export async function customPreview(
    body: CustomPreviewRequestData,
    signal?: AbortSignal,
): Promise<CustomPreviewOutcome> {
    let response: Response;
    try {
        response = await fetch(route('widgets.preview'), {
            method: 'POST',
            headers: headers(),
            credentials: 'same-origin',
            body: JSON.stringify(body),
            signal,
        });
    } catch (e) {
        if (e instanceof DOMException && e.name === 'AbortError') throw e;
        return { kind: 'error', status: 0, error: fallback(0) };
    }

    const json: unknown = await response.json().catch(() => null);

    if (response.ok && json && typeof json === 'object' && 'diagnostics' in json) {
        return { kind: 'ok', data: json as CustomPreviewData };
    }

    if (response.status === 422 && json && typeof json === 'object' && 'errors' in json) {
        const errors = (json as { errors: Record<string, string[]> }).errors;
        return { kind: 'invalid', errors: Object.fromEntries(Object.entries(errors).map(([k, v]) => [k, v[0] ?? ''])) };
    }

    const error = json && typeof json === 'object' && 'code' in json ? (json as ErrorData) : fallback(response.status);

    return { kind: 'error', status: response.status, error };
}

/** GET widgets.revisions.show (AC-007-14). Null on any failure. */
export async function fetchRevision(widgetId: string, revisionId: number): Promise<CodeRevisionData | null> {
    try {
        const response = await fetch(route('widgets.revisions.show', [widgetId, revisionId]), {
            headers: headers(),
            credentials: 'same-origin',
        });
        return response.ok ? ((await response.json()) as CodeRevisionData) : null;
    } catch {
        return null;
    }
}
