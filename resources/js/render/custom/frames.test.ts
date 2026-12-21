import { beforeEach, describe, expect, it } from 'vitest';

import { CustomFrames } from './frames';

let container: HTMLDivElement;
let frames: CustomFrames;

const iframes = () => [...container.querySelectorAll('iframe')];
const load = (frame: HTMLIFrameElement) => frame.dispatchEvent(new Event('load'));

beforeEach(() => {
    container = document.createElement('div');
    document.body.replaceChildren(container);
    frames = new CustomFrames(container, 'https://render.test');
});

describe('CustomFrames (AC-009-12/13)', () => {
    it('creates a sandboxed iframe with no permissions and the srcdoc of AC-009-12', () => {
        frames.show('h1', '<p>Oro I</p>', '#w p{}');
        const [frame] = iframes();

        expect(frame!.getAttribute('sandbox')).toBe('');
        expect(frame!.srcdoc).toContain('<div id="w"><p>Oro I</p></div>');
        expect(frame!.srcdoc).toContain('#w p{}');
    });

    it('keeps the old frame until the new one has loaded, then swaps', () => {
        frames.show('h1', '<p>1</p>', '');
        load(iframes()[0]!);
        expect(frames.shownHash).toBe('h1');

        frames.show('h2', '<p>2</p>', '');
        expect(iframes()).toHaveLength(2);
        expect(iframes()[1]!.style.visibility).toBe('hidden');
        expect(frames.shownHash).toBe('h1');

        load(iframes()[1]!);
        expect(iframes()).toHaveLength(1);
        expect(iframes()[0]!.srcdoc).toContain('<p>2</p>');
        expect(iframes()[0]!.style.visibility).toBe('visible');
        expect(frames.shownHash).toBe('h2');
    });

    it('does nothing when the hash did not change', () => {
        frames.show('h1', '<p>1</p>', '');
        const first = iframes()[0];
        load(first!);

        frames.show('h1', '<p>1</p>', '');

        expect(iframes()).toEqual([first]);
    });

    it('drops a document that is still loading when a newer one arrives', () => {
        frames.show('h1', '<p>1</p>', '');
        load(iframes()[0]!);
        frames.show('h2', '<p>2</p>', '');
        frames.show('h3', '<p>3</p>', '');

        expect(iframes()).toHaveLength(2);
        load(iframes()[1]!);
        expect(frames.shownHash).toBe('h3');
        expect(iframes()[0]!.srcdoc).toContain('<p>3</p>');
    });

    it('clears everything', () => {
        frames.show('h1', '<p>1</p>', '');
        load(iframes()[0]!);
        frames.clear();

        expect(iframes()).toHaveLength(0);
        expect(frames.shownHash).toBeNull();

        frames.show('h1', '<p>1</p>', '');
        expect(iframes()).toHaveLength(1);
    });
});
