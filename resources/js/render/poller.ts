import type { WidgetRenderData } from '@/types/generated';

/**
 * render.data poller (AC-005-02/05/06, 005 edge cases). Chained setTimeout:
 * - next delay = pollIntervalSeconds of the LAST response (the server decides, BR-005-2);
 * - network error / 429 / 5xx → keep what is painted, back off 30 → 60 → 120 → 240 → 300 s;
 * - 404 → the token is gone: stop and clear;
 * - templateVersion changed → reload the page to load the new bundle (cache-busting after a deploy).
 */
export const BACKOFF_BASE_SECONDS = 30;
export const BACKOFF_MAX_SECONDS = 300;

export function backoffSeconds(failures: number): number {
    return Math.min(BACKOFF_BASE_SECONDS * 2 ** Math.max(0, failures - 1), BACKOFF_MAX_SECONDS);
}

export interface PollerOptions {
    url: string;
    templateVersion: number;
    firstDelaySeconds: number;
    onData: (data: WidgetRenderData) => void;
    onGone: () => void;
    reload: () => void;
    fetchFn?: typeof fetch;
    setTimer?: (fn: () => void, ms: number) => unknown;
    clearTimer?: (id: unknown) => void;
}

export interface Poller {
    stop: () => void;
}

export function startPoller(options: PollerOptions): Poller {
    const fetchFn = options.fetchFn ?? ((input, init) => fetch(input, init));
    const setTimer = options.setTimer ?? ((fn, ms) => setTimeout(fn, ms));
    const clearTimer = options.clearTimer ?? ((id) => clearTimeout(id as ReturnType<typeof setTimeout>));

    let failures = 0;
    let stopped = false;
    let timer: unknown = null;

    const schedule = (seconds: number) => {
        if (!stopped) {
            timer = setTimer(tick, seconds * 1000);
        }
    };

    async function tick(): Promise<void> {
        let response: Response;
        try {
            response = await fetchFn(options.url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                credentials: 'omit',
            });
        } catch {
            failures++;
            schedule(backoffSeconds(failures));
            return;
        }

        if (stopped) {
            return;
        }

        if (response.status === 404) {
            stopped = true;
            options.onGone();
            return;
        }

        if (!response.ok) {
            failures++;
            schedule(backoffSeconds(failures));
            return;
        }

        let data: WidgetRenderData;
        try {
            data = (await response.json()) as WidgetRenderData;
        } catch {
            failures++;
            schedule(backoffSeconds(failures));
            return;
        }

        if (data.templateVersion !== options.templateVersion) {
            stopped = true;
            options.reload();
            return;
        }

        failures = 0;
        options.onData(data);
        schedule(data.pollIntervalSeconds);
    }

    schedule(options.firstDelaySeconds);

    return {
        stop() {
            stopped = true;
            if (timer !== null) {
                clearTimer(timer);
            }
        },
    };
}
