import { act, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { readTryDraft, saveTryDraft } from '@/lib/tryDraft';
import { SAMPLE_VARIABLES } from '@/render/templates/samples';
import { formCalls, router, setFormErrors, setPageProps, sharedProps } from '@/test/inertia';
import { formPage, player } from '@/test/widgets';

import WidgetEditor from '../WidgetEditor';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));
vi.mock('../code/CodeEditor', () => import('../code/__tests__/editorMock'));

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

    it('scales the name with a slider, live in the preview, and posts it (AC-004-27/28)', () => {
        render(<WidgetEditor {...formPage(false)} />);
        fireEvent.click(screen.getByRole('radio', { name: /Tarjeta/ }));
        const slider = screen.getByRole('slider', { name: 'Tamaño del nombre' }) as HTMLInputElement;
        expect(slider.value).toBe('100');
        expect([slider.min, slider.max, slider.step]).toEqual(['50', '150', '5']);

        fireEvent.change(slider, { target: { value: '70' } });

        expect(screen.getByText('70 %')).toBeTruthy();
        const root = screen.getByTestId('widget-preview').querySelector('[data-template="card"]') as HTMLElement;
        expect(root.style.getPropertyValue('--w-name-scale')).toBe('0.7');
        fireEvent.click(screen.getAllByRole('button', { name: 'Crear widget' })[0]!);
        const [, data] = formCalls.post.mock.calls[0]!;
        expect(data).toMatchObject({ config: { nameScale: 70 } });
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

describe('WidgetEditor — code mode (007)', () => {
    const previewOk = { html: '<p>Oro I</p>', css: '', diagnostics: [], variables: SAMPLE_VARIABLES.ranked };

    it('switches to code, hides the template controls and keeps the code when going back (AC-007-03)', async () => {
        mockLookup(previewOk);
        render(<WidgetEditor {...formPage(false)} />);

        fireEvent.click(screen.getByRole('radio', { name: /Código/ }));

        expect(await screen.findByTestId('code-workspace')).toBeTruthy();
        expect(screen.queryByRole('radio', { name: /Tarjeta/ })).toBeNull();
        expect(screen.queryByTestId('widget-preview')).toBeNull();
        expect(screen.getByText('Función nueva: si algo no se ve bien, avísanos')).toBeTruthy();
        expect(screen.getByLabelText('Idioma del widget')).toBeTruthy();
        expect(screen.queryByRole('slider', { name: 'Tamaño del nombre' })).toBeNull();

        fireEvent.click(screen.getByRole('button', { name: 'Línea compacta' }));
        fireEvent.click(screen.getByRole('radio', { name: 'Plantilla' }));
        expect(screen.queryByTestId('code-workspace')).toBeNull();
        expect(screen.getByTestId('widget-preview')).toBeTruthy();

        fireEvent.click(screen.getByRole('radio', { name: /Código/ }));
        const editor = (await screen.findByTestId('code-editor-html')) as HTMLTextAreaElement;
        expect(editor.value).toBe('<div class="w">{{ rank_label }}</div>');
    });

    it('saves in code mode with the code (AC-007-10)', async () => {
        mockLookup(previewOk);
        render(<WidgetEditor {...formPage(false)} />);
        fireEvent.change(screen.getByRole('textbox', { name: 'Riot ID' }), { target: { value: 'Kaiser#LAN' } });
        fireEvent.click(screen.getByRole('radio', { name: /Código/ }));
        fireEvent.click(await screen.findByRole('button', { name: 'Tarjeta' }));

        fireEvent.click(screen.getAllByRole('button', { name: 'Crear widget' })[0]!);

        const [, data] = formCalls.post.mock.calls[0]!;
        expect(data).toMatchObject({
            mode: 'custom',
            customHtml: '<div class="card">{{ riot_id }}</div>',
            customCss: '.card { padding: 8px }',
            name: 'Widget de código — Kaiser#LAN',
        });
    });

    it('hides "Código" for new widgets while the kill switch is off (AC-007-02)', () => {
        render(<WidgetEditor {...formPage(false)} customCodeEnabled={false} />);
        expect(screen.queryByRole('radio', { name: /Código/ })).toBeNull();
    });

    it('opens an existing custom widget read only while the kill switch is off (AC-007-02)', async () => {
        const fetchMock = mockLookup(previewOk);
        const page = formPage(true);
        page.widget = {
            ...page.widget!,
            mode: 'custom',
            templateSlug: null,
            customHtml: '<b>{{ lp }}</b>',
            customCss: 'b{}',
            codeRevision: 2,
        };
        render(<WidgetEditor {...page} customCodeEnabled={false} />);

        const editor = (await screen.findByTestId('code-editor-html')) as HTMLTextAreaElement;
        expect(editor.readOnly).toBe(true);
        expect(editor.value).toBe('<b>{{ lp }}</b>');
        expect(screen.getByText(/pausado temporalmente/)).toBeTruthy();
        expect(fetchMock.mock.calls.some(([u]) => String(u) === '/widgets/preview')).toBe(false);
    });
});
