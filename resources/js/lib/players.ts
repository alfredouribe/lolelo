import type { ErrorData, PlayerLookupData, PlayerLookupQueryData } from '@/types/generated';

export type LookupParams = Omit<PlayerLookupQueryData, 'locale'> & { locale?: PlayerLookupQueryData['locale'] };

export type LookupOutcome =
    | { kind: 'ok'; data: PlayerLookupData }
    | { kind: 'error'; status: number; error: ErrorData }
    | { kind: 'invalid'; errors: Partial<Record<keyof PlayerLookupQueryData, string>> };

/** GET players.lookup (contract: PlayerLookupData | ErrorData | 422). Never throws on HTTP errors. */
export async function lookupPlayer(params: LookupParams, signal?: AbortSignal): Promise<LookupOutcome> {
    const query = Object.fromEntries(Object.entries(params).filter(([, v]) => v !== undefined && v !== null)) as Record<
        string,
        string
    >;

    let response: Response;
    try {
        response = await fetch(`${route('players.lookup')}?${new URLSearchParams(query)}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal,
        });
    } catch (e) {
        if (e instanceof DOMException && e.name === 'AbortError') {
            throw e;
        }
        return { kind: 'error', status: 0, error: { code: 'RIOT_UNAVAILABLE', message: '', retryAfter: null } };
    }

    const body: unknown = await response.json().catch(() => null);

    if (response.ok && body && typeof body === 'object' && 'player' in body) {
        return { kind: 'ok', data: body as PlayerLookupData };
    }

    if (response.status === 422 && body && typeof body === 'object' && 'errors' in body) {
        const errors = (body as { errors: Record<string, string[]> }).errors;
        return {
            kind: 'invalid',
            errors: Object.fromEntries(Object.entries(errors).map(([k, v]) => [k, v[0] ?? ''])),
        };
    }

    const error =
        body && typeof body === 'object' && 'code' in body
            ? (body as ErrorData)
            : { code: 'RIOT_UNAVAILABLE' as const, message: '', retryAfter: null };

    return { kind: 'error', status: response.status, error };
}
