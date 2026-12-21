import { act, renderHook, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/test/inertia';
import type { PlayerLookupData } from '@/types/generated';

import { PENDING_REFETCH_MS, REFETCH_MS, usePlayerLookup } from '../usePlayerLookup';

const params = { gameName: 'Kaiser', tagLine: 'LAN', platform: 'LA1', queue: 'RANKED_SOLO_5x5' } as const;

const player = {
    riotId: 'Kaiser#LAN',
    gameName: 'Kaiser',
    tagLine: 'LAN',
    platform: 'LA1',
    region: 'americas',
    level: 342,
    iconUrl: null,
    lastSyncedAt: null,
    lastSyncError: null,
} satisfies PlayerLookupData['player'];

const json = (status: number, body: unknown) =>
    Promise.resolve(new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } }));

describe('usePlayerLookup', () => {
    const fetchMock = vi.fn();

    beforeEach(() => {
        vi.stubGlobal('fetch', fetchMock);
        fetchMock.mockReset();
    });
    afterEach(() => vi.useRealTimers());

    it('calls players.lookup with the query and exposes the player', async () => {
        fetchMock.mockImplementation(() => json(200, { player, status: 'ok', variables: null }));
        const { result } = renderHook(() => usePlayerLookup());

        act(() => result.current.search(params));
        expect(result.current.state.phase).toBe('loading');

        await waitFor(() => expect(result.current.state.phase).toBe('done'));
        expect(fetchMock.mock.calls[0]?.[0]).toBe(
            '/players/lookup?gameName=Kaiser&tagLine=LAN&platform=LA1&queue=RANKED_SOLO_5x5',
        );
        const state = result.current.state;
        expect(state.phase === 'done' && state.outcome.kind === 'ok' && state.outcome.data.player.riotId).toBe(
            'Kaiser#LAN',
        );
    });

    it('maps 404 ErrorData and 422 validation errors', async () => {
        fetchMock
            .mockReturnValueOnce(
                json(404, { code: 'RIOT_ACCOUNT_NOT_FOUND', message: 'No encontramos', retryAfter: null }),
            )
            .mockImplementationOnce(() =>
                json(422, { message: 'x', errors: { tagLine: ['El formato no es válido.'] } }),
            );
        const { result } = renderHook(() => usePlayerLookup());

        act(() => result.current.search(params));
        await waitFor(() => expect(result.current.state.phase).toBe('done'));
        expect(result.current.state).toMatchObject({
            outcome: { kind: 'error', status: 404, error: { code: 'RIOT_ACCOUNT_NOT_FOUND' } },
        });

        act(() => result.current.search({ ...params, tagLine: '#' }));
        await waitFor(() => expect(result.current.state).toMatchObject({ outcome: { kind: 'invalid' } }));
        expect(result.current.state).toMatchObject({ outcome: { errors: { tagLine: 'El formato no es válido.' } } });
    });

    it('refetches every 5 s while pending, then every 30 s', async () => {
        vi.useFakeTimers({ shouldAdvanceTime: true });
        fetchMock
            .mockImplementationOnce(() => json(200, { player, status: 'pending', variables: null }))
            .mockImplementation(() => json(200, { player, status: 'ok', variables: null }));
        const { result } = renderHook(() => usePlayerLookup());

        act(() => result.current.search(params));
        await waitFor(() => expect(result.current.state.phase).toBe('done'));
        expect(fetchMock).toHaveBeenCalledTimes(1);

        await act(async () => vi.advanceTimersByTime(PENDING_REFETCH_MS));
        await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
        await waitFor(() => expect(result.current.state).toMatchObject({ outcome: { data: { status: 'ok' } } }));

        await act(async () => vi.advanceTimersByTime(PENDING_REFETCH_MS));
        expect(fetchMock).toHaveBeenCalledTimes(2);

        await act(async () => vi.advanceTimersByTime(REFETCH_MS));
        await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(3));
    });

    it('does not refetch after an error, and reset goes back to idle', async () => {
        vi.useFakeTimers({ shouldAdvanceTime: true });
        fetchMock.mockImplementation(() => json(503, { code: 'RIOT_UNAVAILABLE', message: 'x', retryAfter: null }));
        const { result } = renderHook(() => usePlayerLookup());

        act(() => result.current.search(params));
        await waitFor(() => expect(result.current.state.phase).toBe('done'));
        await act(async () => vi.advanceTimersByTime(REFETCH_MS * 2));
        expect(fetchMock).toHaveBeenCalledTimes(1);

        act(() => result.current.reset());
        expect(result.current.state.phase).toBe('idle');
    });
});
