import { describe, expect, it, vi } from 'vitest';

import type { WidgetRenderData } from '@/types/generated';

import { backoffSeconds, startPoller, type PollerOptions } from './poller';

function payload(over: Partial<WidgetRenderData> = {}): WidgetRenderData {
    return {
        templateSlug: 'card',
        templateVersion: 1,
        config: {
            visibleFields: ['rank'],
            colors: { text: '#FFFFFF', accent: '#C89B3C', background: '#000000', win: '#00FF00', loss: '#FF0000' },
            fontFamily: 'inter',
            size: 'md',
            align: 'left',
            transparentBackground: true,
            locale: 'es',
            nameScale: 100,
        },
        status: 'ok',
        variables: null,
        pollIntervalSeconds: 45,
        serverTime: '2026-12-20T12:00:00Z',
        brand: { name: 'lolelo', host: 'lolelo.gg', everySeconds: 300, showSeconds: 3 },
        customHtml: null,
        customCss: null,
        customHash: null,
        ...over,
    };
}

const json = (body: unknown, status = 200) =>
    new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

/** Drives the poller by hand: each tick runs the next scheduled timer and records its delay. */
function harness(responses: Array<Response | Error>, over: Partial<PollerOptions> = {}) {
    const delays: number[] = [];
    let next: (() => void) | null = null;
    const fetchFn = vi.fn(async () => {
        const r = responses.shift();
        if (!r) throw new Error('no more responses');
        if (r instanceof Error) throw r;
        return r;
    });
    const options: PollerOptions = {
        url: '/w/abc/data',
        templateVersion: 1,
        firstDelaySeconds: 45,
        onData: vi.fn(),
        onGone: vi.fn(),
        reload: vi.fn(),
        fetchFn: fetchFn as unknown as typeof fetch,
        setTimer: (fn, ms) => {
            delays.push(ms / 1000);
            next = fn;
            return delays.length;
        },
        clearTimer: () => {
            next = null;
        },
        ...over,
    };
    const poller = startPoller(options);

    return {
        options,
        poller,
        delays,
        fetchFn,
        async tick() {
            const fn = next;
            next = null;
            fn?.();
            await vi.waitFor(() => expect(fetchFn).toHaveBeenCalled());
            await new Promise((r) => setTimeout(r, 0));
            await new Promise((r) => setTimeout(r, 0));
        },
        hasNext: () => next !== null,
    };
}

describe('backoffSeconds', () => {
    it('doubles from 30 s up to 300 s', () => {
        expect([1, 2, 3, 4, 5, 9].map(backoffSeconds)).toEqual([30, 60, 120, 240, 300, 300]);
    });
});

describe('startPoller', () => {
    it('waits the first interval, then uses the interval of the last response', async () => {
        const h = harness([json(payload({ pollIntervalSeconds: 5, status: 'pending' })), json(payload())]);
        expect(h.delays).toEqual([45]);

        await h.tick();
        expect(h.options.onData).toHaveBeenCalledWith(expect.objectContaining({ status: 'pending' }));
        expect(h.delays).toEqual([45, 5]);

        await h.tick();
        expect(h.delays).toEqual([45, 5, 45]);
    });

    it('fetches without cookies and without cache', async () => {
        const h = harness([json(payload())]);
        await h.tick();
        expect(h.fetchFn).toHaveBeenCalledWith(
            '/w/abc/data',
            expect.objectContaining({ credentials: 'omit', cache: 'no-store' }),
        );
    });

    it('backs off on network errors, 429 and 5xx, keeping what is painted', async () => {
        const h = harness([
            new TypeError('offline'),
            json({ code: 'RATE_LIMITED' }, 429),
            json({}, 503),
            json(payload()),
            new TypeError('offline'),
        ]);

        await h.tick();
        await h.tick();
        await h.tick();
        expect(h.delays).toEqual([45, 30, 60, 120]);
        expect(h.options.onData).not.toHaveBeenCalled();

        await h.tick(); // success → normal interval, failures reset
        await h.tick();
        expect(h.delays).toEqual([45, 30, 60, 120, 45, 30]);
    });

    it('stops and clears on 404', async () => {
        const h = harness([json({ code: 'WIDGET_NOT_FOUND' }, 404)]);
        await h.tick();
        expect(h.options.onGone).toHaveBeenCalledOnce();
        expect(h.hasNext()).toBe(false);
    });

    it('reloads when templateVersion changes', async () => {
        const h = harness([json(payload({ templateVersion: 2 }))]);
        await h.tick();
        expect(h.options.reload).toHaveBeenCalledOnce();
        expect(h.options.onData).not.toHaveBeenCalled();
        expect(h.hasNext()).toBe(false);
    });

    it('can be stopped', () => {
        const h = harness([]);
        h.poller.stop();
        expect(h.hasNext()).toBe(false);
    });
});
