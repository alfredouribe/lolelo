import { act, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { readTryDraft } from '@/lib/tryDraft';
import { SAMPLE_VARIABLES } from '@/render/templates/samples';
import { router, setPageProps, sharedProps } from '@/test/inertia';
import { allTemplates, configs } from '@/test/widgets';
import type { LandingPageData, TryPreviewResponseData } from '@/types/generated';

import Landing from '../Landing';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

const page: LandingPageData = {
    platforms: [
        { value: 'LA1', label: 'Latinoamérica Norte (LA1)', region: 'americas' },
        { value: 'EUW1', label: 'Europa Oeste (EUW1)', region: 'europe' },
    ],
    defaultPlatform: 'LA1',
    templates: allTemplates,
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
    it('shows the cloud hero, features, FAQ and the sign-in CTA (AC-006-01, CR-003)', async () => {
        render(<Landing {...page} />);
        // CR-011: the headline is there at once; the cloud mounts once the page has loaded.
        expect(screen.queryByTestId('card-cloud')).toBeNull();
        await screen.findByTestId('card-cloud');

        expect(screen.getByRole('heading', { level: 1 }).textContent).toContain('Tu próximo overlay de LoL');
        expect(screen.getByRole('link', { name: /Pruébalo sin cuenta/ }).getAttribute('href')).toBe('#try');
        expect(screen.getAllByText('Entrar con Google').length).toBeGreaterThan(0);
        // 34 live cards on desktop, mounted a few at a time; only the first 8 are in the tab order.
        await waitFor(
            () =>
                expect(screen.getByTestId('card-cloud').querySelectorAll('[data-card] [data-template]')).toHaveLength(
                    34,
                ),
            { timeout: 15_000 },
        );
        expect(screen.getAllByRole('button', { name: /^Ver .+ · / })).toHaveLength(8);
        expect(screen.getAllByText('Próximamente')).toHaveLength(1);
        expect(screen.getByText('Beta')).toBeTruthy();
        expect(screen.getByText('14 diseños para OBS que se actualizan solos')).toBeTruthy();
        expect(screen.getByText('¿Es oficial de Riot?')).toBeTruthy();
    }, 20_000);

    it('shows the ShowmElo logo in the header and the footer (CR-010)', () => {
        render(<Landing {...page} />);
        const home = screen.getAllByRole('link', { name: 'ShowmElo' })[0]!;
        expect(home.querySelector('img[src$="showmelo-horizontal-color-fondo-oscuro.svg"]')).toBeTruthy();
        expect(screen.getByText('Your rank. Your style.')).toBeTruthy();
    });

    it('offers the dashboard to signed-in users (AC-006-08)', () => {
        setPageProps(
            sharedProps({
                auth: { user: { name: 'Ana', email: 'ana@example.com', avatarUrl: null, locale: 'es' } },
            } as never),
        );
        render(<Landing {...page} />);
        const links = screen.getAllByRole('link', { name: /Ir a mi panel/ });
        expect(links.length).toBeGreaterThan(0);
        links.forEach((link) => expect(link.getAttribute('href')).toBe('/dashboard'));
        // The language selector is for guests only (CR-007).
        expect(screen.queryByRole('group', { name: 'Idioma' })).toBeNull();
    });

    it('lets a guest switch the landing language (CR-007)', () => {
        render(<Landing {...page} />);
        const group = screen.getByRole('group', { name: 'Idioma' });
        const spanish = screen.getByRole('button', { name: 'Español' });
        const english = screen.getByRole('button', { name: 'English' });
        expect(group.contains(english)).toBe(true);
        expect(spanish.getAttribute('aria-pressed')).toBe('true');
        expect(english.getAttribute('lang')).toBe('en');

        fireEvent.click(spanish);
        expect(router.post).not.toHaveBeenCalled();

        fireEvent.click(english);
        expect(router.post).toHaveBeenCalledWith(
            '/locale',
            { locale: 'en' },
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('opens a cloud card and preselects its template in the form (AC-006-15/16)', async () => {
        render(<Landing {...page} />);
        await screen.findByTestId('card-cloud');
        const dialog = () => screen.getByTestId('cloud-preview').closest('dialog')!;

        // Card order cycles the selection of 8: card → clockwork → neon → … (CR-006).
        fireEvent.click(screen.getAllByRole('button', { name: /^Ver .+ · / })[2]!);
        expect(screen.getByTestId('cloud-preview').querySelector('[data-template="neon"]')).toBeTruthy();
        expect(dialog().hasAttribute('open')).toBe(true);

        fireEvent(dialog(), new Event('cancel', { cancelable: true }));
        expect(screen.queryByTestId('cloud-preview')).toBeNull();

        fireEvent.click(screen.getAllByRole('button', { name: /^Ver .+ · / })[2]!);
        fireEvent.click(screen.getByRole('button', { name: /Probar con mi Riot ID/ }));

        expect(screen.queryByTestId('cloud-preview')).toBeNull();
        expect((screen.getByRole('radio', { name: /^Neón/ }) as HTMLInputElement).checked).toBe(true);
        expect(document.activeElement).toBe(riotIdBox());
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
