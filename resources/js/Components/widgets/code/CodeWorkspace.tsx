import { useMemo, useRef, useState } from 'react';

import { useT } from '@/i18n';
import type {
    CodeRevisionData,
    CodeRevisionSummaryData,
    CodeSource,
    CodeStarterData,
    CustomPreviewSample,
    CustomPreviewSource,
    Locale,
    Platform,
    Queue,
    TemplateFilterDocData,
    TemplateVariableDocData,
} from '@/types/generated';

import CodeEditor, { type CodeEditorHandle } from './CodeEditor';
import CodePreview from './CodePreview';
import { byteSize, MAX_CODE_BYTES, parseFieldError } from './completions';
import DiagnosticsList, { type ListedDiagnostic } from './DiagnosticsList';
import { formatKb } from './format';
import RevisionsPanel from './RevisionsPanel';
import StarterMenu from './StarterMenu';
import { type PreviewSourceRequest, useCodePreview } from './useCodePreview';

export type PreviewPlayer = { gameName: string; tagLine: string; platform: Platform; queue: Queue };

export type CodeWorkspaceProps = {
    widgetId: string | null;
    html: string;
    css: string;
    onChange: (code: { html: string; css: string }) => void;
    /** Saved code, for the "•" of unsaved changes per tab (AC-007-11) and "Descartar". */
    savedHtml: string;
    savedCss: string;
    /** Save errors per field ("L1:C6 message" lines, AC-007-10). */
    errors: { customHtml?: string; customCss?: string };
    /** Kill switch off (AC-007-02): read only, no preview. */
    readOnly: boolean;
    starters: CodeStarterData[];
    revisions: CodeRevisionSummaryData[];
    variables: TemplateVariableDocData[];
    filters: TemplateFilterDocData[];
    locale: Locale;
    /** The form's player when its Riot ID is complete, for "Mi jugador" (AC-007-08). */
    player: PreviewPlayer | null;
    /** The form's player already has data: "Mi jugador" is the default source. */
    playerHasData: boolean;
};

const TABS: CodeSource[] = ['html', 'css'];

/** Code mode of the widget editor (AC-007-04..14): editor + diagnostics + preview + versions. */
export default function CodeWorkspace(props: CodeWorkspaceProps) {
    const { html, css, onChange, savedHtml, savedCss, errors, readOnly, locale, player } = props;
    const t = useT();
    const [tab, setTab] = useState<CodeSource>('html');
    const [source, setSource] = useState<CustomPreviewSource>(props.playerHasData && player ? 'player' : 'sample');
    const [sample, setSample] = useState<CustomPreviewSample>('ranked');
    const [loadedRevision, setLoadedRevision] = useState<string | null>(null);
    const editors = { html: useRef<CodeEditorHandle>(null), css: useRef<CodeEditorHandle>(null) };

    const effectiveSource: CustomPreviewSource = source === 'player' && player ? 'player' : 'sample';
    const request: PreviewSourceRequest = useMemo(
        () =>
            effectiveSource === 'player' && player
                ? { locale, source: 'player', sample: null, ...player }
                : { locale, source: 'sample', sample, gameName: null, tagLine: null, platform: null, queue: null },
        [effectiveSource, player, locale, sample],
    );
    const preview = useCodePreview(html, css, request, !readOnly);

    const sizes = { html: byteSize(html), css: byteSize(css) };
    const values = { html, css };
    const saved = { html: savedHtml, css: savedCss };

    // Live diagnostics; the save errors only while the preview has not reported errors itself.
    const diagnostics: ListedDiagnostic[] = preview.diagnostics.map((d) => ({ ...d }));
    if (!diagnostics.some((d) => d.severity === 'error')) {
        for (const [field, source] of [
            ['customHtml', 'html'],
            ['customCss', 'css'],
        ] as const) {
            for (const e of parseFieldError(errors[field] ?? '')) diagnostics.push({ ...e, source, severity: 'error' });
        }
    }

    const set = (code: Partial<{ html: string; css: string }>) => onChange({ html, css, ...code });

    const pickStarter = (starter: CodeStarterData) => {
        setLoadedRevision(null);
        onChange({ html: starter.html, css: starter.css });
    };

    const loadRevision = (revision: CodeRevisionData) => {
        setLoadedRevision(revision.createdAt);
        onChange({ html: revision.html, css: revision.css });
    };

    const goTo = (d: ListedDiagnostic) => {
        setTab(d.source);
        // After the tab is visible.
        window.setTimeout(() => editors[d.source].current?.goTo(d.line, d.column), 0);
    };

    const empty = html.trim() === '' && css.trim() === '';

    return (
        <section className="grid gap-6 xl:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]" data-testid="code-workspace">
            <div className="flex min-w-0 flex-col gap-3">
                {readOnly && (
                    <p
                        role="status"
                        className="rounded-lg border border-amber-800 bg-amber-950/40 p-3 text-sm text-amber-200"
                    >
                        {t('code.paused')}
                    </p>
                )}

                {empty && !readOnly && (
                    <StarterMenu variant="cards" starters={props.starters} hasContent={false} onPick={pickStarter} />
                )}

                {loadedRevision && (
                    <div
                        role="status"
                        className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-sky-800 bg-sky-950/40 p-3 text-sm text-sky-200"
                    >
                        <span>{t('code.revisionLoaded')}</span>
                        <button
                            type="button"
                            onClick={() => {
                                setLoadedRevision(null);
                                onChange({ html: savedHtml, css: savedCss });
                            }}
                            className="rounded-md border border-sky-700 px-2 py-0.5 text-xs hover:bg-sky-900"
                        >
                            {t('code.discard')}
                        </button>
                    </div>
                )}

                <div className="flex flex-wrap items-end justify-between gap-2 border-b border-neutral-800">
                    <div role="tablist" className="flex gap-1">
                        {TABS.map((name) => (
                            <button
                                key={name}
                                type="button"
                                role="tab"
                                aria-selected={tab === name}
                                onClick={() => setTab(name)}
                                className={`-mb-px rounded-t-md border-b-2 px-4 py-1.5 text-sm font-medium ${
                                    tab === name
                                        ? 'border-amber-500 text-white'
                                        : 'border-transparent text-neutral-400 hover:text-neutral-200'
                                }`}
                                data-testid={`tab-${name}`}
                            >
                                {name.toUpperCase()}
                                {values[name] !== saved[name] && (
                                    <span className="ml-1 text-amber-400" aria-label={t('code.unsavedTab')}>
                                        •
                                    </span>
                                )}
                            </button>
                        ))}
                    </div>
                    <div className="flex items-center gap-3 pb-1.5">
                        {!readOnly && (
                            <StarterMenu starters={props.starters} hasContent={!empty} onPick={pickStarter} />
                        )}
                        <span
                            className={`text-xs tabular-nums ${sizes[tab] > MAX_CODE_BYTES ? 'text-red-400' : 'text-neutral-500'}`}
                            data-testid="code-size"
                        >
                            {formatKb(sizes[tab], locale)} / 50 KB
                        </span>
                    </div>
                </div>

                <div className="h-[460px] overflow-hidden rounded-lg border border-neutral-800">
                    {TABS.map((name) => (
                        <div key={name} className={`h-full ${tab === name ? '' : 'hidden'}`} role="tabpanel">
                            <CodeEditor
                                ref={editors[name]}
                                language={name}
                                label={t('code.editorLabel', { lang: name.toUpperCase() })}
                                value={values[name]}
                                onChange={(value) => set({ [name]: value })}
                                readOnly={readOnly}
                                diagnostics={diagnostics.filter((d) => d.source === name)}
                                variables={props.variables}
                                filters={props.filters}
                                previewValues={preview.variables as Record<string, unknown> | null}
                            />
                        </div>
                    ))}
                </div>

                {(sizes.html > MAX_CODE_BYTES || sizes.css > MAX_CODE_BYTES) && (
                    <p role="alert" className="text-sm text-red-400">
                        {t('code.tooLarge')}
                    </p>
                )}

                <DiagnosticsList items={diagnostics} onGo={goTo} />
            </div>

            <div className="flex min-w-0 flex-col gap-4 xl:sticky xl:top-6 xl:self-start">
                <CodePreview
                    preview={preview}
                    source={effectiveSource}
                    sample={sample}
                    onSource={setSource}
                    onSample={setSample}
                    playerAvailable={player !== null}
                    disabled={readOnly}
                />
                {props.widgetId && (
                    <RevisionsPanel
                        widgetId={props.widgetId}
                        revisions={props.revisions}
                        onLoad={loadRevision}
                        disabled={readOnly}
                    />
                )}
            </div>
        </section>
    );
}
