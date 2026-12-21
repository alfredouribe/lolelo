import { fireEvent, render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { readTryDraft, saveTryDraft } from '@/lib/tryDraft';

import { setPageProps, sharedProps } from '@/test/inertia';
import { summary } from '@/test/widgets';

import Index from '../Dashboard/Index';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

const user = { id: 1, name: 'Ana', email: 'ana@example.com', avatarUrl: null, locale: 'es' as const };

describe('Dashboard/Index', () => {
    it('lists widget cards with copy and edit (AC-004-01)', () => {
        setPageProps(sharedProps({ auth: { user } }));
        render(<Index widgets={[summary]} limits={{ maxWidgets: 20, widgetsCount: 1 }} />);

        expect(screen.getByRole('heading', { name: 'Overlay principal' })).toBeTruthy();
        expect(screen.getByText('Activo')).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Copiar URL' })).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Editar' }).getAttribute('href')).toBe(`/widgets/${summary.id}/edit`);
        expect(screen.getByText('Aún no se ha abierto en OBS')).toBeTruthy();
    });

    it('labels custom-code widgets "Código" instead of a template (AC-007-16)', () => {
        setPageProps(sharedProps({ auth: { user } }));
        render(
            <Index
                widgets={[{ ...summary, mode: 'custom', templateSlug: null, templateName: null }]}
                limits={{ maxWidgets: 20, widgetsCount: 1 }}
            />,
        );

        expect(screen.getByText(/^Código · /)).toBeTruthy();
        expect(screen.queryByText(/Línea compacta/)).toBeNull();
    });

    it('shows the empty state (AC-004-02)', () => {
        setPageProps(sharedProps({ auth: { user } }));
        render(<Index widgets={[]} limits={{ maxWidgets: 20, widgetsCount: 0 }} />);

        expect(screen.getByRole('heading', { name: 'Crea tu primer widget' })).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Crear widget' }).getAttribute('href')).toBe('/widgets/create');
    });

    it('disables "Nuevo widget" at the limit (AC-004-03)', () => {
        setPageProps(sharedProps({ auth: { user } }));
        render(<Index widgets={[summary]} limits={{ maxWidgets: 20, widgetsCount: 20 }} />);

        const button = screen.getByRole('button', { name: 'Nuevo widget' }) as HTMLButtonElement;
        expect(button.disabled).toBe(true);
        expect(screen.getByText(/Llegaste al máximo de 20 widgets/)).toBeTruthy();
    });
});

describe('Dashboard/Index — landing draft (AC-006-07)', () => {
    afterEach(() => sessionStorage.clear());

    const draft = {
        riotId: 'ZetaMid#LAS1',
        platform: 'LA2',
        queue: 'RANKED_FLEX_SR',
        templateSlug: 'vertical',
    } as const;

    it('offers to continue with what was tried on the landing', () => {
        saveTryDraft(draft);
        setPageProps(sharedProps({ auth: { user } }));
        render(<Index widgets={[]} limits={{ maxWidgets: 20, widgetsCount: 0 }} />);

        expect(screen.getByText(/Probaste ZetaMid#LAS1/)).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Continuar' }).getAttribute('href')).toBe('/widgets/create?draft=1');
    });

    it('can discard the draft', () => {
        saveTryDraft(draft);
        setPageProps(sharedProps({ auth: { user } }));
        render(<Index widgets={[]} limits={{ maxWidgets: 20, widgetsCount: 0 }} />);

        fireEvent.click(screen.getByRole('button', { name: 'Descartar' }));

        expect(screen.queryByTestId('draft-banner')).toBeNull();
        expect(readTryDraft()).toBeNull();
    });

    it('shows nothing without a draft or at the widget limit', () => {
        setPageProps(sharedProps({ auth: { user } }));
        const { unmount } = render(<Index widgets={[]} limits={{ maxWidgets: 20, widgetsCount: 0 }} />);
        expect(screen.queryByTestId('draft-banner')).toBeNull();
        unmount();

        saveTryDraft(draft);
        render(<Index widgets={[summary]} limits={{ maxWidgets: 1, widgetsCount: 1 }} />);
        expect(screen.queryByTestId('draft-banner')).toBeNull();
    });
});
