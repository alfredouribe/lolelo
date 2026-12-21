import { useCallback, useEffect, useRef, useState } from 'react';

import { type LookupOutcome, type LookupParams, lookupPlayer } from '@/lib/players';

/** Refetch cadence while a preview is shown (AC-003-11, AC-004-08). */
export const PENDING_REFETCH_MS = 5_000;
export const REFETCH_MS = 30_000;

export type LookupState =
    | { phase: 'idle' }
    | { phase: 'loading'; previous: LookupOutcome | null }
    | { phase: 'done'; outcome: LookupOutcome };

/**
 * Player search + preview for the widget editor. `search(params)` runs a lookup; while the result
 * is a player, it refetches every 5 s if `pending`, otherwise every 30 s. Changing params or
 * unmounting aborts the in-flight request.
 */
export function usePlayerLookup() {
    const [state, setState] = useState<LookupState>({ phase: 'idle' });
    const [params, setParams] = useState<LookupParams | null>(null);
    const controller = useRef<AbortController | null>(null);
    const lastOutcome = useRef<LookupOutcome | null>(null);

    const run = useCallback(async (p: LookupParams, quiet: boolean) => {
        controller.current?.abort();
        const ctrl = new AbortController();
        controller.current = ctrl;

        if (!quiet) {
            setState({ phase: 'loading', previous: lastOutcome.current });
        }

        try {
            const outcome = await lookupPlayer(p, ctrl.signal);
            lastOutcome.current = outcome;
            setState({ phase: 'done', outcome });
        } catch {
            // Aborted: a newer request owns the state.
        }
    }, []);

    const search = useCallback(
        (p: LookupParams) => {
            setParams(p);
            void run(p, false);
        },
        [run],
    );

    const reset = useCallback(() => {
        controller.current?.abort();
        lastOutcome.current = null;
        setParams(null);
        setState({ phase: 'idle' });
    }, []);

    const outcome = state.phase === 'done' ? state.outcome : null;
    const refetchMs =
        outcome?.kind === 'ok' ? (outcome.data.status === 'pending' ? PENDING_REFETCH_MS : REFETCH_MS) : null;

    useEffect(() => {
        if (params === null || refetchMs === null) {
            return;
        }
        const timer = window.setTimeout(() => void run(params, true), refetchMs);

        return () => window.clearTimeout(timer);
    }, [params, refetchMs, state, run]);

    useEffect(() => () => controller.current?.abort(), []);

    return { state, search, reset };
}
