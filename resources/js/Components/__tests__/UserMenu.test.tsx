import { fireEvent, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { setPageProps, sharedProps } from '@/test/inertia';
import type { AuthUserData } from '@/types/generated';

import UserMenu from '../UserMenu';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

const user: AuthUserData = { id: 1, name: 'Streamer Demo', email: 'demo@example.com', avatarUrl: null, locale: 'es' };

describe('UserMenu', () => {
    beforeEach(() => setPageProps(sharedProps({ auth: { user } })));

    it('shows the name and initials when there is no avatar', () => {
        render(<UserMenu user={user} />);

        expect(screen.getByText('Streamer Demo')).toBeTruthy();
        expect(screen.getByText('SD')).toBeTruthy();
    });

    it('opens with Perfil and Cerrar sesión, and closes with Escape', () => {
        render(<UserMenu user={user} />);
        const button = screen.getByRole('button', { name: 'Menú de usuario' });

        expect(screen.queryByRole('menu')).toBeNull();
        fireEvent.click(button);

        expect(button.getAttribute('aria-expanded')).toBe('true');
        expect(screen.getByRole('menuitem', { name: 'Perfil' }).getAttribute('href')).toBe('/profile');
        const logout = screen.getByRole('menuitem', { name: 'Cerrar sesión' });
        expect(logout.getAttribute('data-method')).toBe('post');
        expect(logout.getAttribute('data-href')).toBe('/logout');

        fireEvent.keyDown(document, { key: 'Escape' });
        expect(screen.queryByRole('menu')).toBeNull();
    });

    it('follows the user locale', () => {
        setPageProps(sharedProps({ locale: 'en', auth: { user } }));
        render(<UserMenu user={user} />);
        fireEvent.click(screen.getByRole('button', { name: 'User menu' }));

        expect(screen.getByRole('menuitem', { name: 'Sign out' })).toBeTruthy();
    });
});
