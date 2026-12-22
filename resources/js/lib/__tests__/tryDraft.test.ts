import { afterEach, describe, expect, it } from 'vitest';

import { clearTryDraft, readTryDraft, saveTryDraft } from '../tryDraft';
import { xsrfToken } from '../tryPreview';

const draft = { riotId: 'Kaiser#LAN', platform: 'LA1', queue: 'RANKED_SOLO_5x5', templateSlug: 'card' } as const;

afterEach(() => sessionStorage.clear());

describe('tryDraft', () => {
    it('saves, reads and clears the draft', () => {
        expect(readTryDraft()).toBeNull();
        saveTryDraft(draft);
        expect(readTryDraft()).toEqual(draft);
        clearTryDraft();
        expect(readTryDraft()).toBeNull();
    });

    it('ignores broken or incomplete values', () => {
        sessionStorage.setItem('showmelo.tryDraft', '{nope');
        expect(readTryDraft()).toBeNull();
        sessionStorage.setItem('showmelo.tryDraft', JSON.stringify({ riotId: 'Kaiser#LAN' }));
        expect(readTryDraft()).toBeNull();
    });
});

describe('xsrfToken', () => {
    it('reads and decodes the XSRF-TOKEN cookie', () => {
        expect(xsrfToken('a=1; XSRF-TOKEN=abc%3D%3D; b=2')).toBe('abc==');
        expect(xsrfToken('a=1')).toBeNull();
    });
});
