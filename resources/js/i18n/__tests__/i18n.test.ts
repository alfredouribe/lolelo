import { describe, expect, it } from 'vitest';

import en from '../en';
import es from '../es';
import { translate } from '../index';

describe('i18n', () => {
    it('has the same keys in es and en', () => {
        expect(Object.keys(en).sort()).toEqual(Object.keys(es).sort());
    });

    it('translates by locale', () => {
        expect(translate('es', 'nav.logout')).toBe('Cerrar sesión');
        expect(translate('en', 'nav.logout')).toBe('Sign out');
    });

    it('replaces every :param occurrence', () => {
        expect(translate('es', 'danger.confirmLabel', { email: 'a@b.com' })).toBe('Escribe a@b.com para confirmar');
        expect(translate('en', 'legal.riotNotice', { app: 'lolelo' })).toMatch(/^lolelo isn't endorsed by Riot Games/);
    });
});
