import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import type { RenderBrandData, WidgetConfigData } from '@/types/generated';

import { NEUTRAL_LOOK, TURN_MS, lookFor, msUntilNext, startBrandFlip } from './brand';

const brand: RenderBrandData = { name: 'lolelo', host: 'lolelo.gg', everySeconds: 300, showSeconds: 3 };

const config: WidgetConfigData = {
    visibleFields: ['rank'],
    colors: { text: '#F5F5F5', accent: '#C8AA6E', background: '#0A0A0FCC', win: '#3FB950', loss: '#F85149' },
    fontFamily: 'montserrat',
    size: 'md',
    align: 'left',
    transparentBackground: false,
    locale: 'es',
    nameScale: 100,
};

/** A template-like widget: #widget > [data-template] > panel, with a measurable panel. */
function mountWidget(): HTMLElement {
    const root = document.createElement('div');
    root.id = 'widget';
    const tpl = document.createElement('div');
    tpl.setAttribute('data-template', 'card');
    const panel = document.createElement('div');
    panel.getBoundingClientRect = () =>
        ({ left: 10, top: 20, right: 310, bottom: 100, width: 300, height: 80 }) as DOMRect;
    tpl.appendChild(panel);
    root.appendChild(tpl);
    document.body.appendChild(root);
    return root;
}

const back = () => document.querySelector<HTMLElement>('[data-brand]');

// 12:04:59.000 UTC: the next flip is one second away (12:05:00).
const START = Date.UTC(2026, 11, 21, 12, 4, 59);

beforeEach(() => {
    vi.useFakeTimers();
    vi.setSystemTime(START);
});

afterEach(() => {
    vi.useRealTimers();
    document.body.innerHTML = '';
});

describe('msUntilNext', () => {
    it('aligns to the clock', () => {
        expect(msUntilNext(START, 300)).toBe(1000);
        expect(msUntilNext(Date.UTC(2026, 11, 21, 12, 5, 0), 300)).toBe(0);
        expect(msUntilNext(Date.UTC(2026, 11, 21, 12, 5, 10), 30)).toBe(20_000);
    });
});

describe('lookFor', () => {
    it('takes the widget font and colors; no background when transparent', () => {
        expect(lookFor(config)).toEqual({
            font: "'Montserrat', system-ui, sans-serif",
            text: '#F5F5F5',
            accent: '#C8AA6E',
            background: '#0A0A0FCC',
        });
        expect(lookFor({ ...config, transparentBackground: true }).background).toBeNull();
        expect(lookFor(null)).toBe(NEUTRAL_LOOK);
    });
});

describe('startBrandFlip (CR-008)', () => {
    it('turns at the next multiple of the period, shows the signature, then turns back', async () => {
        const root = mountWidget();
        const stop = startBrandFlip({
            root,
            brand,
            custom: false,
            config: () => config,
            visible: () => true,
            reducedMotion: false,
        });
        const front = root.firstElementChild as HTMLElement;

        await vi.advanceTimersByTimeAsync(999);
        expect(back()).toBeNull();

        await vi.advanceTimersByTimeAsync(1);
        expect(front.style.transform).toContain('rotateY(90deg)');
        const face = back()!;
        expect(face.textContent).toBe('lolelo·lolelo.gg');
        expect(face.style.left).toBe('10px');
        expect(face.style.width).toBe('300px');
        expect(face.style.height).toBe('80px');
        expect(face.style.background).toContain('rgba(10, 10, 15');
        expect((face.firstElementChild as HTMLElement).style.color).toBe('rgb(200, 170, 110)');

        await vi.advanceTimersByTimeAsync(TURN_MS * 2 + brand.showSeconds * 1000 - 1);
        expect(back()).not.toBeNull();

        await vi.advanceTimersByTimeAsync(TURN_MS * 2 + 1);
        expect(back()).toBeNull();
        expect(front.style.transform).toBe('');

        stop();
    });

    it('turns again one period later', async () => {
        const root = mountWidget();
        const stop = startBrandFlip({
            root,
            brand,
            custom: false,
            config: () => config,
            visible: () => true,
            reducedMotion: false,
        });

        await vi.advanceTimersByTimeAsync(1000 + TURN_MS * 4 + 3000);
        expect(back()).toBeNull();
        await vi.advanceTimersByTimeAsync(300_000 - (TURN_MS * 4 + 3000));
        expect(back()).not.toBeNull();
        stop();
    });

    it('does not turn when nothing is on screen', async () => {
        const root = mountWidget();
        const stop = startBrandFlip({
            root,
            brand,
            custom: false,
            config: () => config,
            visible: () => false,
            reducedMotion: false,
        });

        await vi.advanceTimersByTimeAsync(1000);
        expect(back()).toBeNull();
        stop();
    });

    it('fades instead of turning with reduced motion', async () => {
        const root = mountWidget();
        const stop = startBrandFlip({
            root,
            brand,
            custom: false,
            config: () => config,
            visible: () => true,
            reducedMotion: true,
        });

        await vi.advanceTimersByTimeAsync(1000);
        expect((root.firstElementChild as HTMLElement).style.opacity).toBe('0');
        expect((root.firstElementChild as HTMLElement).style.transform).toBe('');
        stop();
    });

    it('shows a neutral pill for custom-code widgets, outside the iframe', async () => {
        const root = document.createElement('div');
        root.appendChild(document.createElement('iframe'));
        document.body.appendChild(root);
        const stop = startBrandFlip({
            root,
            brand,
            custom: true,
            config: () => null,
            visible: () => true,
            reducedMotion: false,
        });

        await vi.advanceTimersByTimeAsync(1000);
        const face = back()!;
        expect(face.parentElement).toBe(document.body);
        expect(face.style.width).toBe('auto');
        expect(face.style.background).toContain('rgba(13, 13, 20');
        stop();
    });

    it('stops cleanly', async () => {
        const root = mountWidget();
        const stop = startBrandFlip({
            root,
            brand,
            custom: false,
            config: () => config,
            visible: () => true,
            reducedMotion: false,
        });
        stop();
        await vi.advanceTimersByTimeAsync(1000);
        expect(back()).toBeNull();
    });
});
