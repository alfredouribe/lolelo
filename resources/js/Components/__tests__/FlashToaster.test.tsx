import { act, fireEvent, render, screen } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { setPageProps, sharedProps } from '@/test/inertia';

import FlashToaster from '../FlashToaster';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

describe('FlashToaster', () => {
    beforeEach(() => {
        setPageProps(sharedProps());
        vi.useFakeTimers();
    });
    afterEach(() => vi.useRealTimers());

    it('announces messages in a role=status region', () => {
        render(<FlashToaster flash={{ success: 'Perfil actualizado', error: null }} />);

        const region = screen.getByRole('status');
        expect(region.textContent).toContain('Perfil actualizado');
    });

    it('renders nothing visible without messages', () => {
        render(<FlashToaster flash={{ success: null, error: null }} />);

        expect(screen.getByRole('status').textContent).toBe('');
    });

    it('can be dismissed and auto-dismisses', () => {
        const { rerender } = render(
            <FlashToaster flash={{ success: null, error: 'No se pudo iniciar sesión con Google' }} />,
        );

        fireEvent.click(screen.getByRole('button', { name: 'Cerrar aviso' }));
        expect(screen.getByRole('status').textContent).toBe('');

        rerender(<FlashToaster flash={{ success: 'Perfil actualizado', error: null }} />);
        expect(screen.getByRole('status').textContent).toContain('Perfil actualizado');

        act(() => vi.advanceTimersByTime(6000));
        expect(screen.getByRole('status').textContent).toBe('');
    });
});
