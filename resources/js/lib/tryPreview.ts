import type { ErrorData, TryPreviewRequestData, TryPreviewResponseData } from '@/types/generated';

export type TryOutcome =
    | { kind: 'ok'; data: TryPreviewResponseData }
    | { kind: 'error'; status: number; error: ErrorData }
    | { kind: 'invalid'; errors: Partial<Record<keyof TryPreviewRequestData, string>> };

/** Laravel's XSRF-TOKEN cookie, sent back as X-XSRF-TOKEN (CSRF of the main domain, AC-006-03). */
export function xsrfToken(cookie: string = document.cookie): string | null {
    const match = cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='));
    return match ? decodeURIComponent(match.slice('XSRF-TOKEN='.length)) : null;
}

/** POST try.preview (contract: TryPreviewResponseData | ErrorData | 422). Never throws on HTTP errors. */
export async function tryPreview(body: TryPreviewRequestData): Promise<TryOutcome> {
    const token = xsrfToken();
    let response: Response;
    try {
        response = await fetch(route('try.preview'), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(token ? { 'X-XSRF-TOKEN': token } : {}),
            },
            credentials: 'same-origin',
            body: JSON.stringify(body),
        });
    } catch {
        return { kind: 'error', status: 0, error: { code: 'RIOT_UNAVAILABLE', message: '', retryAfter: null } };
    }

    const json: unknown = await response.json().catch(() => null);

    if (response.ok && json && typeof json === 'object' && 'variables' in json) {
        return { kind: 'ok', data: json as TryPreviewResponseData };
    }

    if (response.status === 422 && json && typeof json === 'object' && 'errors' in json) {
        const errors = (json as { errors: Record<string, string[]> }).errors;
        return { kind: 'invalid', errors: Object.fromEntries(Object.entries(errors).map(([k, v]) => [k, v[0] ?? ''])) };
    }

    const error =
        json && typeof json === 'object' && 'code' in json
            ? (json as ErrorData)
            : { code: 'RIOT_UNAVAILABLE' as const, message: '', retryAfter: null };

    return { kind: 'error', status: response.status, error };
}
