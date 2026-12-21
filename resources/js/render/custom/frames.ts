import { buildSrcdoc } from './document';

/**
 * Double-buffered sandboxed iframes of a custom widget (AC-009-12/13). A new hash loads its
 * document in a second, hidden iframe and swaps it in on `load`, so OBS never shows an empty
 * frame. The same hash does nothing. Plain DOM: no framework, nothing of the user's code
 * ever touches the parent page.
 */
export class CustomFrames {
    private current: HTMLIFrameElement | null = null;
    private pending: HTMLIFrameElement | null = null;
    /** Last hash asked for (shown or loading). */
    private hash: string | null = null;
    private visibleHash: string | null = null;

    constructor(
        private readonly container: HTMLElement,
        private readonly origin: string,
    ) {}

    /** Paints `html` (already sanitized by the backend) with the widget's compiled `css`. */
    show(hash: string, html: string, css: string): void {
        if (hash === this.hash) return;
        this.hash = hash;

        // A newer document replaces one that has not finished loading.
        this.pending?.remove();

        const frame = createFrame(buildSrcdoc(html, css, this.origin));
        frame.style.visibility = 'hidden';
        this.pending = frame;

        frame.addEventListener(
            'load',
            () => {
                if (this.pending !== frame) return;
                frame.style.visibility = 'visible';
                this.current?.remove();
                this.current = frame;
                this.pending = null;
                this.visibleHash = hash;
            },
            { once: true },
        );

        this.container.appendChild(frame);
    }

    /** Nothing to show (pending, disabled, token gone). */
    clear(): void {
        this.pending?.remove();
        this.current?.remove();
        this.pending = null;
        this.current = null;
        this.hash = null;
        this.visibleHash = null;
    }

    get shownHash(): string | null {
        return this.visibleHash;
    }
}

function createFrame(srcdoc: string): HTMLIFrameElement {
    const frame = document.createElement('iframe');
    // No allow-scripts, no allow-same-origin: an opaque origin that cannot run anything (C-SEC-5).
    frame.setAttribute('sandbox', '');
    frame.setAttribute('title', 'widget');
    frame.setAttribute('scrolling', 'no');
    frame.setAttribute('aria-hidden', 'true');
    frame.srcdoc = srcdoc;
    // Inline styles would need style-src 'unsafe-inline' on the parent page: CSSOM is allowed.
    Object.assign(frame.style, {
        position: 'fixed',
        inset: '0',
        width: '100vw',
        height: '100vh',
        border: '0',
        background: 'transparent',
        colorScheme: 'normal',
    });
    return frame;
}
