import { act, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { useState } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { SAMPLE_VARIABLES } from '@/render/templates/samples';
import { setPageProps, sharedProps } from '@/test/inertia';
import { formPage } from '@/test/widgets';
import type { CustomPreviewData } from '@/types/generated';

import CodeWorkspace, { type CodeWorkspaceProps } from '../CodeWorkspace';
import { PREVIEW_DEBOUNCE_MS } from '../useCodePreview';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));
vi.mock('../CodeEditor', () => import('./editorMock'));

const page = formPage(true);

function ok(overrides: Partial<CustomPreviewData> = {}): CustomPreviewData {
    return { html: '<p>Oro I</p>', css: '#w p{}', diagnostics: [], variables: SAMPLE_VARIABLES.ranked, ...overrides };
}

function mockFetch(...responses: [unknown, number?][]) {
    const queue = [...responses];
    return vi.spyOn(globalThis, 'fetch').mockImplementation(() => {
        const [body, status = 200] = queue.length > 1 ? queue.shift()! : queue[0]!;
        return Promise.resolve(new Response(JSON.stringify(body), { status }));
    });
}

function Harness(props: Partial<CodeWorkspaceProps> & { initialHtml?: string; initialCss?: string }) {
    const [code, setCode] = useState({
        html: props.initialHtml ?? '<p>{{ rank_label }}</p>',
        css: props.initialCss ?? 'p{}',
    });
    return (
        <CodeWorkspace
            widgetId="w1"
            html={code.html}
            css={code.css}
            onChange={setCode}
            savedHtml={props.initialHtml ?? '<p>{{ rank_label }}</p>'}
            savedCss={props.initialCss ?? 'p{}'}
            errors={{}}
            readOnly={false}
            starters={page.starters}
            revisions={[]}
            variables={page.templateVariables}
            filters={page.templateFilters}
            locale="es"
            player={null}
            playerHasData={false}
            {...props}
        />
    );
}

const flush = async (ms = PREVIEW_DEBOUNCE_MS) => {
    await act(async () => {
        vi.advanceTimersByTime(ms);
    });
    await act(async () => {
        await Promise.resolve();
    });
};

beforeEach(() => {
    setPageProps(sharedProps());
    vi.useFakeTimers({ shouldAdvanceTime: true });
});

afterEach(() => {
    vi.useRealTimers();
    vi.restoreAllMocks();
});

describe('CodeWorkspace — preview (AC-007-07)', () => {
    it('posts the code once, 400 ms after the last change, with the example source', async () => {
        const fetchMock = mockFetch([ok()]);
        render(<Harness />);
        await flush();
        expect(fetchMock).toHaveBeenCalledTimes(1);

        const editor = screen.getByTestId('code-editor-html');
        fireEvent.change(editor, { target: { value: '<p>a</p>' } });
        await flush(100);
        fireEvent.change(editor, { target: { value: '<p>ab</p>' } });
        await flush(PREVIEW_DEBOUNCE_MS - 150);
        expect(fetchMock).toHaveBeenCalledTimes(1);
        await flush(200);

        expect(fetchMock).toHaveBeenCalledTimes(2);
        const [url, init] = fetchMock.mock.calls[1]!;
        expect(url).toBe('/widgets/preview');
        expect(JSON.parse(String((init as RequestInit).body))).toMatchObject({
            html: '<p>ab</p>',
            css: 'p{}',
            locale: 'es',
            source: 'sample',
            sample: 'ranked',
        });
    });

    it('paints the result in a sandboxed iframe', async () => {
        mockFetch([ok()]);
        render(<Harness />);
        await flush();

        await waitFor(() => expect(screen.getByTestId('preview-frame')).toBeTruthy());
        const frame = screen.getByTestId('preview-frame');
        expect(frame.getAttribute('sandbox')).toBe('');
        expect(frame.getAttribute('srcdoc')).toContain('<div id="w"><p>Oro I</p></div>');
    });

    it('keeps the last valid preview marked "Desactualizada" and lists the errors (AC-007-06)', async () => {
        mockFetch(
            [ok()],
            [
                ok({
                    html: null,
                    css: null,
                    diagnostics: [
                        {
                            severity: 'error',
                            source: 'html',
                            line: 1,
                            column: 6,
                            code: 'UNKNOWN_VARIABLE',
                            message: 'La variable «nope» no existe.',
                        },
                    ],
                }),
            ],
        );
        render(<Harness />);
        await flush();
        await waitFor(() => expect(screen.getByTestId('preview-frame')).toBeTruthy());

        fireEvent.change(screen.getByTestId('code-editor-html'), { target: { value: '<p>{{ nope }}</p>' } });
        await flush();

        await waitFor(() => expect(screen.getByTestId('preview-outdated')).toBeTruthy());
        expect(screen.getByTestId('preview-frame').getAttribute('srcdoc')).toContain('Oro I');
        expect(screen.getByTestId('diagnostics').textContent).toContain('HTML 1:6');
        expect(screen.getByTestId('diagnostics').textContent).toContain('La variable «nope» no existe.');
    });

    it('says when there are too many previews (429)', async () => {
        mockFetch([{ message: 'Too Many Attempts.' }, 429]);
        render(<Harness />);
        await flush();

        await waitFor(() => expect(screen.getByText('Demasiadas actualizaciones, espera un momento.')).toBeTruthy());
    });

    it('sends nothing and shows the notice when read only (AC-007-02)', async () => {
        const fetchMock = mockFetch([ok()]);
        render(<Harness readOnly />);
        await flush();

        expect(fetchMock).not.toHaveBeenCalled();
        expect(screen.getByText(/pausado temporalmente/)).toBeTruthy();
        expect((screen.getByTestId('code-editor-html') as HTMLTextAreaElement).readOnly).toBe(true);
    });

    it('uses "Mi jugador" when the form player has data (AC-007-08)', async () => {
        const fetchMock = mockFetch([ok()]);
        render(
            <Harness
                player={{ gameName: 'Kaiser', tagLine: 'LAN', platform: 'LA1', queue: 'RANKED_SOLO_5x5' }}
                playerHasData
            />,
        );
        await flush();

        expect(JSON.parse(String((fetchMock.mock.calls[0]![1] as RequestInit).body))).toMatchObject({
            source: 'player',
            gameName: 'Kaiser',
            tagLine: 'LAN',
            platform: 'LA1',
            sample: null,
        });
    });
});

describe('CodeWorkspace — editing', () => {
    it('shows the size and the unsaved mark per tab (AC-007-11/12)', () => {
        mockFetch([ok()]);
        render(<Harness />);

        expect(screen.getByTestId('code-size').textContent).toBe('0,0 / 50 KB');
        expect(screen.getByTestId('tab-html').textContent).toBe('HTML');

        fireEvent.change(screen.getByTestId('code-editor-html'), { target: { value: 'x'.repeat(2048) } });

        expect(screen.getByTestId('code-size').textContent).toBe('2,0 / 50 KB');
        expect(screen.getByTestId('tab-html').textContent).toContain('•');
        expect(screen.getByTestId('tab-css').textContent).toBe('CSS');
    });

    it('blocks code over 50 KB without sending it (AC-007-12)', async () => {
        const fetchMock = mockFetch([ok()]);
        render(<Harness initialHtml={'x'.repeat(51201)} />);
        await flush();

        expect(fetchMock).not.toHaveBeenCalled();
        expect(screen.getByRole('alert').textContent).toContain('supera 50 KB');
    });

    it('offers the starters on an empty editor and asks before replacing code (AC-007-09)', async () => {
        mockFetch([ok()]);
        const { unmount } = render(<Harness initialHtml="" initialCss="" />);
        fireEvent.click(screen.getByRole('button', { name: 'Tarjeta' }));
        expect((screen.getByTestId('code-editor-html') as HTMLTextAreaElement).value).toBe(
            '<div class="card">{{ riot_id }}</div>',
        );
        unmount();

        render(<Harness />);
        expect(screen.queryByTestId('starter-cards')).toBeNull();
        fireEvent.change(screen.getByTestId('starter-select'), { target: { value: 'card' } });
        expect(screen.getByText('Se reemplazará tu código actual.')).toBeTruthy();
        fireEvent.click(screen.getByRole('button', { name: 'Reemplazar', hidden: true }));
        expect((screen.getByTestId('code-editor-css') as HTMLTextAreaElement).value).toBe('.card { padding: 8px }');
    });

    it('loads a version without saving and discards it (AC-007-14)', async () => {
        const fetchMock = vi.spyOn(globalThis, 'fetch').mockImplementation((url) =>
            Promise.resolve(
                String(url).includes('/revisions/')
                    ? new Response(
                          JSON.stringify({
                              id: 7,
                              createdAt: '2026-12-20T10:00:00Z',
                              html: '<b>v7</b>',
                              css: 'b{}',
                          }),
                      )
                    : new Response(JSON.stringify(ok())),
            ),
        );
        render(<Harness revisions={[{ id: 7, createdAt: '2026-12-20T10:00:00Z', sizeBytes: 1300 }]} />);

        fireEvent.click(screen.getByRole('button', { name: 'Ver' }));

        await waitFor(() =>
            expect((screen.getByTestId('code-editor-html') as HTMLTextAreaElement).value).toBe('<b>v7</b>'),
        );
        expect(fetchMock.mock.calls.some(([u]) => String(u) === '/widgets/w1/revisions/7')).toBe(true);
        expect(screen.getByText(/Cargaste una versión anterior/)).toBeTruthy();

        fireEvent.click(screen.getByRole('button', { name: 'Descartar' }));
        expect((screen.getByTestId('code-editor-html') as HTMLTextAreaElement).value).toBe('<p>{{ rank_label }}</p>');
    });

    it('lists the save errors of a field (AC-007-10)', () => {
        vi.spyOn(globalThis, 'fetch').mockImplementation(() => new Promise(() => {}));
        render(<Harness errors={{ customCss: 'L2:C9 No se permiten variables en el CSS.' }} />);

        expect(screen.getByTestId('diagnostics').textContent).toContain('CSS 2:9');
    });
});
