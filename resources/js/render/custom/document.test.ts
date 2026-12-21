import { describe, expect, it } from 'vitest';

import { buildSrcdoc, contentSecurityPolicy } from './document';

describe('buildSrcdoc (AC-009-12)', () => {
    const doc = buildSrcdoc('<p>Oro I</p>', '#w p { color: red }', 'https://render.test');

    it('wraps the html in #w and the css in a style element', () => {
        expect(doc).toContain('<div id="w"><p>Oro I</p></div>');
        expect(doc).toContain('<style>#w p { color: red }</style>');
        expect(doc.startsWith('<!doctype html>')).toBe(true);
    });

    it('sets the CSP with the image hosts and the render origin for fonts', () => {
        expect(contentSecurityPolicy('https://render.test')).toBe(
            "default-src 'none'; style-src 'unsafe-inline'; img-src https://ddragon.leagueoflegends.com https://raw.communitydragon.org data:; font-src https://render.test",
        );
        expect(doc).toContain('http-equiv="Content-Security-Policy"');
    });

    it('declares the 9 font faces from the render origin', () => {
        expect(doc.match(/@font-face/g)).toHaveLength(9);
        expect(doc).toContain("url('https://render.test/frame-fonts/inter-latin-400-normal.woff2')");
    });

    it('cannot be closed from the css', () => {
        expect(buildSrcdoc('', 'a{}</style><script>x()</script>', 'o')).not.toContain('</style><script>');
    });
});
