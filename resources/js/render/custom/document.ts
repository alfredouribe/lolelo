/**
 * The `srcdoc` of a custom widget (AC-009-12), shared by the OBS render and the editor preview
 * (AC-007-07) so both paint the same thing. The HTML and CSS arrive already sanitized by the
 * backend (009); this only wraps them. The iframe that holds it must be `sandbox=""`: no scripts,
 * no same origin.
 */

const IMAGE_HOSTS = ['https://ddragon.leagueoflegends.com', 'https://raw.communitydragon.org'];

/** [family, weight, file] of the self-hosted widget fonts (public/fonts, D-12), served with CORS by frame.fonts. */
const FONTS: [string, number, string][] = [
    ['Inter', 400, 'inter-latin-400-normal'],
    ['Inter', 700, 'inter-latin-700-normal'],
    ['Montserrat', 400, 'montserrat-latin-400-normal'],
    ['Montserrat', 700, 'montserrat-latin-700-normal'],
    ['Poppins', 400, 'poppins-latin-400-normal'],
    ['Poppins', 700, 'poppins-latin-700-normal'],
    ['Roboto Mono', 400, 'roboto-mono-latin-400-normal'],
    ['Roboto Mono', 700, 'roboto-mono-latin-700-normal'],
    ['Bebas Neue', 400, 'bebas-neue-latin-400-normal'],
];

export function fontFaces(origin: string): string {
    return FONTS.map(
        ([family, weight, file]) =>
            `@font-face{font-family:'${family}';font-style:normal;font-weight:${weight};font-display:block;src:url('${origin}/frame-fonts/${file}.woff2') format('woff2')}`,
    ).join('');
}

export function contentSecurityPolicy(origin: string): string {
    return `default-src 'none'; style-src 'unsafe-inline'; img-src ${IMAGE_HOSTS.join(' ')} data:; font-src ${origin}`;
}

/** `</style` inside the CSS would end the element; the backend already escapes it, this is a second guard. */
function safeCss(css: string): string {
    return css.replace(/<\/(style)/gi, '<\\/$1');
}

export function buildSrcdoc(html: string, css: string, origin: string): string {
    return (
        '<!doctype html><html><head><meta charset="utf-8">' +
        `<meta http-equiv="Content-Security-Policy" content="${contentSecurityPolicy(origin)}">` +
        `<style>${fontFaces(origin)}html,body{margin:0;padding:0;background:transparent}</style>` +
        `<style>${safeCss(css)}</style>` +
        `</head><body><div id="w">${html}</div></body></html>`
    );
}
