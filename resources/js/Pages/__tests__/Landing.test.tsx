import { act, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { readTryDraft } from '@/lib/tryDraft';
import { SAMPLE_VARIABLES } from '@/render/templates/samples';
import { router, setPageProps, sharedProps } from '@/test/inertia';
import { configs, templates } from '@/test/widgets';
import type { LandingPageData, TryPreviewResponseData } from '@/types/generated';

import Landing from '../Landing';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

const page: LandingPageData = {
    platforms: [
        { value: 'LA1', label: 'Latinoamérica Norte (LA1)', region: 'americas' },
        { value: 'EUW1', label: 'Europa Oeste (EUW1)', region: 'europe' },
    ],
    defaultPlatform: 'LA1',
    templates,
    sampleVariables: SAMPLE_VARIABLES.ranked,
};

const ok: TryPreviewResponseData = { templateSlug: 'card', config: configs.card, variables: SAMPLE_VARIABLES.master };

function respond(body: unknown, status = 200) {
    return vi
        .spyOn(globalThis, 'fetch')
        .mockImplementation(() => Promise.resolve(new Response(JSON.stringify(body), { status })));
}

const riotIdBox = () => screen.getByRole('textbox', { name: 'Riot ID' }) as HTMLInputElement;
const submit = () => screen.getByRole('button', { name: 'Ver mi widget' });

beforeEach(() => {
    setPageProps(sharedProps());
    sessionStorage.clear();
});

afterEach(() => {
    vi.restoreAllMocks();
});

describe('Landing', () => {
    it('shows hero, showcase, features, FAQ and the sign-in CTA (AC-006-01)', () => {
        render(<Landing {...page} />);

        expect(screen.getByRole('heading', { level: 1 }).textContent).toContain('Tu rango de LoL');
        expect(screen.getAllByText('Entrar con Google').length).toBeGreaterThan(0);
        expect(screen.getByRole('heading', { name: '4 diseños listos para usar' })).toBeTruthy();
        expect(screen.getAllByText('Próximamente')).toHaveLength(2);
        expect(screen.getByText('¿Es oficial de Riot?')).toBeTruthy();
    });

    it('offers the dashboard to signed-in users (AC-006-08)', () => {
        setPageProps(
            sharedProps({
                auth: { user: { name: 'Ana', email: 'ana@example.com', avatarUrl: null, locale: 'es' } },
            } as never),
        );
        render(<Landing {...page} />);
        expect(screen.getByRole('link', { name: 'Ir a mi panel' }).getAttribute('href')).toBe('/dashboard');
    });

    it('validates the Riot ID before sending', () => {
        const fetch = respond(ok);
        render(<Landing {...page} />);

        fireEvent.change(riotIdBox(), { target: { value: 'Kaiser' } });
        fireEvent.click(submit());

        expect(screen.getByText(/Escribe el Riot ID completo/)).toBeTruthy();
        expect(fetch).not.toHaveBeenCalled();
    });

    it('posts the parsed Riot ID and shows the preview (AC-006-02/03/12)', async () => {
        const fetch = respond(ok);
        render(<Landing {...page} />);

        fireEvent.change(riotIdBox(), { target: { value: 'ZetaMid#LAS1' } });
        fireEvent.change(screen.getByLabelText('Servidor'), { target: { value: 'EUW1' } });
        fireEvent.click(submit());

        expect((screen.getByRole('button', { name: 'Buscando…' }) as HTMLButtonElement).disabled).toBe(true);
        expect(riotIdBox().disabled).toBe(true);

        await waitFor(() => expect(screen.getByTestId('try-result')).toBeTruthy());
        const [url, init] = fetch.mock.calls[0]!;
        expect(url).toBe('/try/preview');
        expect(JSON.parse(String(init?.body))).toEqual({
            gameName: 'ZetaMid',
            tagLine: 'LAS1',
            platform: 'EUW1',
            queue: 'RANKED_SOLO_5x5',
            templateSlug: 'card',
        });
        expect(screen.getByTestId('widget-preview').querySelector('[data-template="card"]')).toBeTruthy();
        expect(riotIdBox().value).toBe('ZetaMid#LAS1');
    });

    it('switches template locally, without a new request (AC-006-03)', async () => {
        const fetch = respond(ok);
        render(<Landing {...page} />);
        fireEvent.change(riotIdBox(), { target: { value: 'ZetaMid#LAS1' } });
        fireEvent.click(submit());
        await waitFor(() => expect(screen.getByTestId('try-result')).toBeTruthy());

        const pickers = screen.getAllByRole('radio', { name: /Vertical/ });
        fireEvent.click(pickers[pickers.length - 1]!);

        expect(screen.getByTestId('widget-preview').querySelector('[data-template="vertical"]')).toBeTruthy();
        expect(fetch).toHaveBeenCalledTimes(1);
    });

    it.each([
        [
            404,
            {
                code: 'RIOT_ACCOUNT_NOT_FOUND',
                message: 'No encontramos Nadie#LAN en Latinoamérica Norte (LA1)',
                retryAfter: null,
            },
            'No encontramos Nadie#LAN',
        ],
        [429, { code: 'RATE_LIMITED', message: '', retryAfter: 42 }, 'Hiciste muchas pruebas, espera 42 s'],
        [503, { code: 'RIOT_UNAVAILABLE', message: '', retryAfter: null }, 'Riot no responde, intenta en un momento'],
    ])('shows the %i error and keeps the input (AC-006-05)', async (status, body, text) => {
        respond(body, status);
        render(<Landing {...page} />);
        fireEvent.change(riotIdBox(), { target: { value: 'Nadie#LAN' } });
        fireEvent.click(submit());

        await waitFor(() => expect(screen.getByText(new RegExp(text))).toBeTruthy());
        expect(riotIdBox().value).toBe('Nadie#LAN');
        expect(screen.queryByTestId('try-result')).toBeNull();
    });

    it('keeps a draft and goes to the login with the CTA (AC-006-07)', async () => {
        respond(ok);
        const assign = vi.fn();
        vi.spyOn(window, 'location', 'get').mockReturnValue({ ...window.location, assign });
        render(<Landing {...page} />);
        fireEvent.change(riotIdBox(), { target: { value: 'ZetaMid#LAS1' } });
        fireEvent.click(submit());
        await waitFor(() => expect(screen.getByTestId('try-result')).toBeTruthy());

        await act(async () => {
            fireEvent.click(screen.getByRole('button', { name: 'Crear mi widget con este jugador' }));
        });

        expect(readTryDraft()).toEqual({
            riotId: 'ZetaMid#LAS1',
            platform: 'LA1',
            queue: 'RANKED_SOLO_5x5',
            templateSlug: 'card',
        });
        expect(assign).toHaveBeenCalledWith('/auth/google/redirect');
        expect(router.visit).not.toHaveBeenCalled();
    });
});
