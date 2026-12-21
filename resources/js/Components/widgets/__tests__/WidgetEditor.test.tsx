import { act, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { readTryDraft, saveTryDraft } from '@/lib/tryDraft';
import { SAMPLE_VARIABLES } from '@/render/templates/samples';
import { formCalls, router, setFormErrors, setPageProps, sharedProps } from '@/test/inertia';
import { formPage, player } from '@/test/widgets';

import WidgetEditor from '../WidgetEditor';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

function mockLookup(body: unknown, status = 200) {
    return vi
        .spyOn(globalThis, 'fetch')
        .mockImplementation(() => Promise.resolve(new Response(JSON.stringify(body), { status })));
}

const okLookup = {
    player,
    status: 'ok',
    variables: { ...SAMPLE_VARIABLES.ranked, rank_label: 'Esmeralda IV', tier: 'EMERALD' },
};

beforeEach(() => {
    setPageProps(sharedProps());
    setFormErrors({});
    Object.values(formCalls).forEach((fn) => fn.mockReset());
});

afterEach(() => {
    vi.restoreAllMocks();
});

describe('WidgetEditor — create', () => {
    it('replaces the config with the new template defaults (AC-004-05)', () => {
        render(<WidgetEditor {...formPage(false)} />);
        const font = screen.getByLabelText('Fuente') as HTMLSelectElement;
        expect(font.value).toBe('inter');

        fireEvent.click(screen.getByRole('radio', { name: /Tarjeta/ }));

        expect(font.value).toBe('montserrat');
        expect(screen.getByTestId('widget-preview').querySelector('[data-template="card"]')).toBeTruthy();
    });

    it('shows sample data until a player is searched (AC-004-08)', () => {
        render(<WidgetEditor {...formPage(false)} />);
        expect(screen.getByText('Mostrando datos de ejemplo')).toBeTruthy();
    });

    it('searches the player and previews its real variables (AC-004-07/20)', async () => {
        const fetchMock = mockLookup(okLookup);
        render(<WidgetEditor {...formPage(false)} />);

        fireEvent.change(screen.getByRole('textbox', { name: 'Riot ID' }), { target: { value: ' Kaiser#LAN ' } });
        fireEvent.click(screen.getByRole('button', { name: 'Buscar' }));

        await waitFor(() => expect(screen.getByTestId('player-result')).toBeTruthy());
        const url = new URL(String(fetchMock.mock.calls[0]?.[0]), 'http://x');
        expect(url.searchParams.get('gameName')).toBe('Kaiser');
        expect(url.searchParams.get('tagLine')).toBe('LAN');
        expect(url.searchParams.get('platform')).toBe('LA1');
        expect(screen.getByTestId('widget-preview').textContent).toContain('Esmeralda IV');
        expect(screen.queryByText('Mostrando datos de ejemplo')).toBeNull();
    });

    it('shows the 404 message next to the Riot ID (AC-004-21)', async () => {
        mockLookup(
            { code: 'RIOT_ACCOUNT_NOT_FOUND', message: 'No encontramos la cuenta Nadie#LAN', retryAfter: null },
            404,
        );
        render(<WidgetEditor {...formPage(false)} />);

        fireEvent.change(screen.getByRole('textbox', { name: 'Riot ID' }), { target: { value: 'Nadie#LAN' } });
        fireEvent.click(screen.getByRole('button', { name: 'Buscar' }));

        await waitFor(() => expect(screen.getByText('No encontramos la cuenta Nadie#LAN')).toBeTruthy());
    });

    it('fills a default name and posts the parsed Riot ID (AC-004-04/09/22)', () => {
        render(<WidgetEditor {...formPage(false)} />);
        fireEvent.change(screen.getByRole('textbox', { name: 'Riot ID' }), { target: { value: 'Kaiser#LAN' } });

        expect((screen.getByLabelText('Nombre del widget') as HTMLInputElement).value).toBe(
            'Línea compacta — Kaiser#LAN',
        );

        fireEvent.click(screen.getAllByRole('button', { name: 'Crear widget' })[0]!);

        expect(formCalls.post).toHaveBeenCalledTimes(1);
        const [url, data] = formCalls.post.mock.calls[0]!;
        expect(url).toBe('/widgets');
        expect(data).toMatchObject({
            gameName: 'Kaiser',
            tagLine: 'LAN',
            platform: 'LA1',
            templateSlug: 'compact-line',
            isActive: true,
        });
    });

    it('warns about low contrast with an opaque background (AC-004-12)', () => {
        render(<WidgetEditor {...formPage(false)} />);
        expect(screen.queryByText(/contrasta poco/)).toBeNull();

        fireEvent.click(screen.getByRole('switch', { name: 'Fondo transparente' }));
        fireEvent.change(screen.getByRole('textbox', { name: 'Texto' }), { target: { value: '#111111' } });

        expect(screen.getByText(/contrasta poco/)).toBeTruthy();
    });

    it('shows server errors next to their controls (AC-004-11)', () => {
        setFormErrors({
            gameName: 'No encontramos la cuenta X#Y',
            'config.colors.text': 'Color inválido',
            widget: 'Límite',
        });
        render(<WidgetEditor {...formPage(false)} />);

        expect(screen.getByText('No encontramos la cuenta X#Y')).toBeTruthy();
        expect(screen.getByText('Color inválido')).toBeTruthy();
        expect(screen.getByRole('alert').textContent).toBe('Límite');
    });
});

describe('WidgetEditor — landing draft (AC-006-07)', () => {
    it('prefills the player, queue and template from ?draft=1 and searches it', async () => {
        saveTryDraft({ riotId: 'Kaiser#LAN', platform: 'LA2', queue: 'RANKED_FLEX_SR', templateSlug: 'vertical' });
        window.history.replaceState(null, '', '/widgets/create?draft=1');
        const fetch = mockLookup(okLookup);

        render(<WidgetEditor {...formPage(false)} />);

        expect((screen.getByRole('textbox', { name: 'Riot ID' }) as HTMLInputElement).value).toBe('Kaiser#LAN');
        expect((screen.getByRole('radio', { name: /Vertical/ }) as HTMLInputElement).checked).toBe(true);
        await waitFor(() => expect(fetch).toHaveBeenCalled());
        expect(String(fetch.mock.calls[0]![0])).toContain('platform=LA2');
        expect(String(fetch.mock.calls[0]![0])).toContain('queue=RANKED_FLEX_SR');
        expect(readTryDraft()).toBeNull();
        window.history.replaceState(null, '', '/');
    });

    it('ignores the draft without ?draft=1', () => {
        saveTryDraft({ riotId: 'Kaiser#LAN', platform: 'LA2', queue: 'RANKED_FLEX_SR', templateSlug: 'vertical' });
        render(<WidgetEditor {...formPage(false)} />);
        expect((screen.getByRole('textbox', { name: 'Riot ID' }) as HTMLInputElement).value).toBe('');
        sessionStorage.clear();
    });
});

describe('WidgetEditor — edit', () => {
    it('prefills the player, looks it up and shows the OBS panel (AC-004-09/23)', async () => {
        mockLookup(okLookup);
        render(<WidgetEditor {...formPage(true)} />);

        expect((screen.getByRole('textbox', { name: 'Riot ID' }) as HTMLInputElement).value).toBe('Kaiser#LAN');
        expect(screen.getByTestId('obs-panel').textContent).toContain('560 × 60');
        await waitFor(() => expect(screen.getByTestId('player-result')).toBeTruthy());
    });

    it('asks before resetting styles when the template changes (AC-004-05)', async () => {
        mockLookup(okLookup);
        render(<WidgetEditor {...formPage(true)} />);
        const font = screen.getByLabelText('Fuente') as HTMLSelectElement;

        fireEvent.click(screen.getByRole('radio', { name: /Tarjeta/ }));
        expect(screen.getByText('¿Restablecer estilos del template?')).toBeTruthy();

        await act(async () => {
            fireEvent.click(screen.getByRole('button', { name: 'No', hidden: true }));
        });
        expect(font.value).toBe('inter');
        expect(screen.getByTestId('widget-preview').querySelector('[data-template="card"]')).toBeTruthy();
    });

    it('saves with PUT and keeps the button disabled while unchanged (AC-004-10)', () => {
        mockLookup(okLookup);
        render(<WidgetEditor {...formPage(true)} />);
        const save = screen.getAllByRole('button', { name: 'Guardar' })[0] as HTMLButtonElement;
        expect(save.disabled).toBe(true);

        fireEvent.click(screen.getByRole('switch', { name: /Widget activo/ }));
        expect(save.disabled).toBe(false);
        fireEvent.click(save);

        const [url, data] = formCalls.put.mock.calls[0]!;
        expect(url).toBe('/widgets/9f1c2d3e-0000-4000-8000-000000000001');
        expect(data).toMatchObject({ isActive: false, gameName: 'Kaiser', tagLine: 'LAN' });
    });

    it('regenerates the public URL after confirming (AC-005-10)', async () => {
        mockLookup(okLookup);
        router.post.mockReset();
        render(<WidgetEditor {...formPage(true)} />);

        fireEvent.click(screen.getByRole('button', { name: 'Regenerar URL' }));
        expect(screen.getByText('¿Regenerar la URL?')).toBeTruthy();
        expect(router.post).not.toHaveBeenCalled();

        await act(async () => {
            fireEvent.click(screen.getByRole('button', { name: 'Regenerar', hidden: true }));
        });

        const [url, , opts] = router.post.mock.calls[0]!;
        expect(url).toBe('/widgets/9f1c2d3e-0000-4000-8000-000000000001/token');
        expect(opts).toMatchObject({ preserveState: true });
    });
});
