import { Link, router, useForm } from '@inertiajs/react';
import { type FormEvent, lazy, Suspense, useCallback, useEffect, useId, useRef, useState } from 'react';

import ConfirmDialog from '@/Components/ConfirmDialog';
import { usePlayerLookup } from '@/hooks/usePlayerLookup';
import { useT } from '@/i18n';
import { contrastRatio, MIN_WIDGET_CONTRAST } from '@/lib/contrast';
import { formatRiotId, parseRiotId, splitRiotId } from '@/lib/riotId';
import { clearTryDraft, readTryDraft } from '@/lib/tryDraft';
import { SAMPLE_VARIABLES } from '@/render/templates/samples';
import { FONT_STACK } from '@/render/templates/styles';
import type {
    FontFamily,
    Locale,
    Queue,
    TemplateSlug,
    TextAlign,
    WidgetColorsData,
    WidgetConfigData,
    WidgetFormPageData,
    WidgetMode,
    WidgetSize,
    WidgetUpsertData,
    WidgetVariablesData,
} from '@/types/generated';

import { byteSize, MAX_CODE_BYTES } from './code/completions';
import DesignModeSwitch from './code/DesignModeSwitch';
import ColorInput from './ColorInput';
import FieldsChecklist from './FieldsChecklist';
import ObsUrlPanel from './ObsUrlPanel';
import PlayerSearch from './PlayerSearch';
import TemplatePicker from './TemplatePicker';
import WidgetPreview, { type PreviewMode } from './WidgetPreview';

const FONT_NAME: Record<FontFamily, string> = {
    inter: 'Inter',
    montserrat: 'Montserrat',
    poppins: 'Poppins',
    roboto_mono: 'Roboto Mono',
    bebas_neue: 'Bebas Neue',
};

// 007: CodeMirror and the rest of code mode load only when it is opened (AC-007-04).
const CodeWorkspace = lazy(() => import('./code/CodeWorkspace'));

const COLOR_KEYS: (keyof WidgetColorsData)[] = ['text', 'accent', 'background', 'win', 'loss'];

const input =
    'rounded-lg border border-neutral-700 bg-neutral-900 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none';

/** Create / edit form shared by `Widgets/Create` and `Widgets/Edit` (AC-004-04..15, 20..23). */
export default function WidgetEditor({
    widget,
    templates,
    platforms,
    defaultPlatform,
    options,
    customCodeEnabled,
    starters,
    revisions,
    templateVariables,
    templateFilters,
}: WidgetFormPageData) {
    const t = useT();
    const isNew = widget === null;
    const ids = {
        name: useId(),
        queue: useId(),
        font: useId(),
        size: useId(),
        nameScale: useId(),
        locale: useId(),
        nameError: useId(),
    };

    // AC-006-07: "Continuar donde quedaste" opens /widgets/create?draft=1 with what was tried on the landing.
    const [draft] = useState(() =>
        isNew && new URLSearchParams(window.location.search).get('draft') === '1' ? readTryDraft() : null,
    );
    const draftParts = draft ? splitRiotId(draft.riotId) : null;

    // The backend always sends the 4 system templates; WidgetFormPageData has no empty case.
    const initialTemplate = (templates.find((tpl) => tpl.slug === (widget?.templateSlug ?? draft?.templateSlug)) ??
        templates[0])!;

    const form = useForm<WidgetUpsertData>({
        name: widget?.name ?? '',
        gameName: widget?.player.gameName ?? draftParts?.gameName ?? '',
        tagLine: widget?.player.tagLine ?? draftParts?.tagLine ?? '',
        platform: widget?.player.platform ?? draft?.platform ?? defaultPlatform,
        templateSlug: initialTemplate.slug,
        queue: widget?.queue ?? draft?.queue ?? options.queues[0] ?? 'RANKED_SOLO_5x5',
        config: widget?.config ?? initialTemplate.defaultConfig,
        isActive: widget?.isActive ?? true,
        mode: widget?.mode ?? 'template',
        customHtml: widget?.customHtml ?? '',
        customCss: widget?.customCss ?? '',
    });
    const { data } = form;
    /** The form always holds a template, also in code mode, so switching back finds it (AC-007-03). */
    const slug = data.templateSlug ?? initialTemplate.slug;
    const isCustom = data.mode === 'custom';
    /** Code as last saved: the "•" per tab (AC-007-11) and "Descartar" of a loaded version (AC-007-14). */
    const [savedCode, setSavedCode] = useState({ html: widget?.customHtml ?? '', css: widget?.customCss ?? '' });
    const errors = form.errors as Record<string, string | undefined>;

    const [riotIdInput, setRiotIdInput] = useState(widget?.player.riotId ?? draft?.riotId ?? '');
    const [nameTouched, setNameTouched] = useState(!isNew);
    const [resetTo, setResetTo] = useState<TemplateSlug | null>(null);
    const [deleting, setDeleting] = useState(false);
    const [regenerating, setRegenerating] = useState(false);
    const submitting = useRef(false);
    const lookup = usePlayerLookup();
    /** Riot ID + platform of the last search, to re-fetch when queue / widget language change. */
    const searched = useRef<string | null>(null);

    const templateName = (slug: TemplateSlug) => templates.find((tpl) => tpl.slug === slug)?.name ?? slug;

    // ------------------------------------------------------------------ player search

    const search = useCallback(
        (riotId: string, platform: WidgetUpsertData['platform'], queue: Queue, locale: Locale) => {
            const parts = parseRiotId(riotId);
            if (!parts) return;
            searched.current = `${riotId}|${platform}`;
            lookup.search({ ...parts, platform, queue, locale });
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [lookup.search],
    );

    // Edit: show the real data of the followed player right away (AC-004-23).
    useEffect(() => {
        if (widget) search(widget.player.riotId, widget.player.platform, widget.queue, widget.config.locale);
        else if (draft) {
            search(draft.riotId, draft.platform, draft.queue, initialTemplate.defaultConfig.locale);
            clearTryDraft();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    // Queue or widget language changed → new variables for the same player (AC-004-07).
    useEffect(() => {
        if (searched.current === `${riotIdInput}|${data.platform}`) {
            search(riotIdInput, data.platform, data.queue, data.config.locale);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [data.queue, data.config.locale]);

    const changeRiotId = (value: string) => {
        setRiotIdInput(value);
        const parts = splitRiotId(value);
        form.setData((d) => ({ ...d, gameName: parts.gameName, tagLine: parts.tagLine }));
        if (searched.current !== null) {
            searched.current = null;
            lookup.reset();
        }
    };

    const changePlatform = (platform: WidgetUpsertData['platform']) => {
        form.setData('platform', platform);
        if (searched.current !== null) {
            searched.current = null;
            lookup.reset();
        }
    };

    // Default name "{template} — {riotId}" until the user types one (AC-004-04).
    useEffect(() => {
        if (nameTouched) return;
        const parts = parseRiotId(riotIdInput);
        const design = isCustom ? t('code.defaultName') : templateName(slug);
        const name = parts ? `${design} — ${formatRiotId(parts)}` : design;
        form.setData('name', name.slice(0, 60));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [nameTouched, riotIdInput, slug, isCustom]);

    const chooseMode = (mode: WidgetMode) => form.setData('mode', mode);

    // ------------------------------------------------------------------ template + config

    const chooseTemplate = (slug: TemplateSlug) => {
        if (slug === data.templateSlug) return;
        if (isNew) {
            applyTemplate(slug, true);
        } else {
            setResetTo(slug); // AC-004-05: ask on existing widgets
        }
    };

    const applyTemplate = (slug: TemplateSlug, resetStyles: boolean) => {
        const template = templates.find((tpl) => tpl.slug === slug);
        form.setData((d) => ({
            ...d,
            templateSlug: slug,
            config: resetStyles && template ? template.defaultConfig : d.config,
        }));
        setResetTo(null);
    };

    const setConfig = <K extends keyof WidgetConfigData>(key: K, value: WidgetConfigData[K]) =>
        form.setData((d) => ({ ...d, config: { ...d.config, [key]: value } }));

    const setColor = (key: keyof WidgetColorsData, value: string) =>
        form.setData((d) => ({ ...d, config: { ...d.config, colors: { ...d.config.colors, [key]: value } } }));

    const lowContrast =
        !data.config.transparentBackground &&
        contrastRatio(data.config.colors.text, data.config.colors.background) < MIN_WIDGET_CONTRAST;

    // ------------------------------------------------------------------ preview

    const outcome =
        lookup.state.phase === 'done'
            ? lookup.state.outcome
            : lookup.state.phase === 'loading'
              ? lookup.state.previous
              : null;

    let variables: WidgetVariablesData = SAMPLE_VARIABLES.ranked;
    let mode: PreviewMode = 'sample';
    if (outcome?.kind === 'ok') {
        const { status, variables: v } = outcome.data;
        if (status === 'pending') mode = 'pending';
        else if (v && (status === 'ok' || status === 'stale')) {
            variables = v;
            mode = status === 'ok' ? 'live' : 'stale';
        }
    }

    // ------------------------------------------------------------------ save / delete / leave guard

    useEffect(() => {
        if (!form.isDirty) return;

        const off = router.on('before', (event) => {
            if (!submitting.current && !window.confirm(t('editor.unsaved'))) {
                event.preventDefault();
            }
        });
        const beforeUnload = (event: BeforeUnloadEvent) => {
            event.preventDefault();
            event.returnValue = '';
        };
        window.addEventListener('beforeunload', beforeUnload);

        return () => {
            off();
            window.removeEventListener('beforeunload', beforeUnload);
        };
    }, [form.isDirty, t]);

    const codeTooLarge =
        isCustom &&
        (byteSize(data.customHtml ?? '') > MAX_CODE_BYTES || byteSize(data.customCss ?? '') > MAX_CODE_BYTES);
    const playerParts = parseRiotId(riotIdInput);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (codeTooLarge) return; // AC-007-12: blocked here before the backend's TOO_LARGE
        submitting.current = true;
        const opts = {
            preserveScroll: true,
            onSuccess: () => {
                form.setDefaults();
                setSavedCode({ html: data.customHtml ?? '', css: data.customCss ?? '' });
            },
            onFinish: () => {
                submitting.current = false;
            },
        };
        if (widget) form.put(route('widgets.update', widget.id), opts);
        else form.post(route('widgets.store'), opts);
    };

    const destroy = () => {
        if (!widget) return;
        submitting.current = true;
        router.delete(route('widgets.destroy', widget.id), {
            onFinish: () => {
                submitting.current = false;
                setDeleting(false);
            },
        });
    };

    // AC-005-10. preserveState keeps unsaved edits; the guard is skipped like a submit.
    const regenerateToken = () => {
        if (!widget) return;
        submitting.current = true;
        setRegenerating(true);
        router.post(
            route('widgets.token.regenerate', widget.id),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => {
                    submitting.current = false;
                    setRegenerating(false);
                },
            },
        );
    };

    // ------------------------------------------------------------------ view

    return (
        <form onSubmit={submit} noValidate className="flex flex-col gap-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <Link href={route('dashboard')} className="text-xs text-neutral-400 hover:text-white">
                        ← {t('editor.back')}
                    </Link>
                    <h1 className="text-2xl font-bold">{isNew ? t('editor.createTitle') : t('editor.editTitle')}</h1>
                </div>
                <SaveButton
                    processing={form.processing}
                    isNew={isNew}
                    disabled={(!isNew && !form.isDirty) || codeTooLarge}
                />
            </div>

            {errors.widget && (
                <p role="alert" className="rounded-lg border border-red-900 bg-red-950/40 p-3 text-sm text-red-300">
                    {errors.widget}
                </p>
            )}

            <div className="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
                {/* ---------------------------------------------------- controls */}
                <div className="flex flex-col gap-8">
                    <DesignModeSwitch value={data.mode} onChange={chooseMode} customAvailable={customCodeEnabled} />
                    {!isCustom && (
                        <TemplatePicker
                            templates={templates}
                            value={slug}
                            onChange={chooseTemplate}
                            label={t('editor.template')}
                        />
                    )}
                    {errors.templateSlug && <p className="text-sm text-red-400">{errors.templateSlug}</p>}

                    <section className="flex flex-col gap-4">
                        <h2 className="text-sm font-medium text-neutral-300">{t('editor.player')}</h2>
                        <PlayerSearch
                            riotId={riotIdInput}
                            onRiotIdChange={changeRiotId}
                            platform={data.platform}
                            onPlatformChange={changePlatform}
                            platforms={platforms}
                            onSearch={() => search(riotIdInput, data.platform, data.queue, data.config.locale)}
                            state={lookup.state}
                            errors={{
                                gameName: errors.gameName,
                                tagLine: errors.tagLine,
                                platform: errors.platform,
                                riot: errors.riot,
                            }}
                        />
                        <div className="flex flex-col gap-1.5">
                            <label htmlFor={ids.queue} className="text-sm font-medium">
                                {t('editor.queue')}
                            </label>
                            <select
                                id={ids.queue}
                                value={data.queue}
                                onChange={(e) => form.setData('queue', e.target.value as Queue)}
                                className={input}
                            >
                                {options.queues.map((q) => (
                                    <option key={q} value={q}>
                                        {t(`widget.queue.${q}`)}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </section>

                    <div className="flex flex-col gap-1.5">
                        <label htmlFor={ids.name} className="text-sm font-medium">
                            {t('editor.name')}
                        </label>
                        <input
                            id={ids.name}
                            value={data.name}
                            maxLength={60}
                            onChange={(e) => {
                                setNameTouched(true);
                                form.setData('name', e.target.value);
                            }}
                            aria-invalid={errors.name ? true : undefined}
                            aria-describedby={errors.name ? ids.nameError : undefined}
                            className={input}
                        />
                        {errors.name ? (
                            <p id={ids.nameError} className="text-sm text-red-400">
                                {errors.name}
                            </p>
                        ) : (
                            <p className="text-xs text-neutral-500">{t('editor.nameHint')}</p>
                        )}
                    </div>

                    {isCustom && (
                        <LocaleSelect
                            id={ids.locale}
                            value={data.config.locale}
                            locales={options.locales}
                            onChange={(locale) => setConfig('locale', locale)}
                        />
                    )}

                    <section className={`flex flex-col gap-6 ${isCustom ? 'hidden' : ''}`}>
                        <h2 className="text-sm font-medium text-neutral-300">{t('editor.style')}</h2>

                        <FieldsChecklist
                            all={options.fields}
                            value={data.config.visibleFields}
                            onChange={(fields) => setConfig('visibleFields', fields)}
                            error={errors['config.visibleFields']}
                        />

                        <fieldset className="flex flex-col gap-3">
                            <legend className="mb-2 text-sm font-medium">{t('editor.colors')}</legend>
                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                {COLOR_KEYS.map((key) => (
                                    <ColorInput
                                        key={key}
                                        label={t(`editor.color.${key}`)}
                                        value={data.config.colors[key]}
                                        onChange={(hex) => setColor(key, hex)}
                                        error={errors[`config.colors.${key}`]}
                                    />
                                ))}
                            </div>
                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    role="switch"
                                    checked={data.config.transparentBackground}
                                    onChange={(e) => setConfig('transparentBackground', e.target.checked)}
                                    className="accent-amber-500"
                                />
                                {t('editor.transparent')}
                            </label>
                            {lowContrast && (
                                <p role="status" className="text-xs text-amber-300">
                                    {t('editor.lowContrast', {
                                        ratio: contrastRatio(
                                            data.config.colors.text,
                                            data.config.colors.background,
                                        ).toFixed(1),
                                    })}
                                </p>
                            )}
                        </fieldset>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="flex flex-col gap-1.5">
                                <label htmlFor={ids.font} className="text-sm font-medium">
                                    {t('editor.font')}
                                </label>
                                <select
                                    id={ids.font}
                                    value={data.config.fontFamily}
                                    onChange={(e) => setConfig('fontFamily', e.target.value as FontFamily)}
                                    style={{ fontFamily: FONT_STACK[data.config.fontFamily] }}
                                    className={input}
                                >
                                    {options.fonts.map((font) => (
                                        <option key={font} value={font} style={{ fontFamily: FONT_STACK[font] }}>
                                            {FONT_NAME[font]}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="flex flex-col gap-1.5">
                                <label htmlFor={ids.size} className="text-sm font-medium">
                                    {t('editor.size')}
                                </label>
                                <select
                                    id={ids.size}
                                    value={data.config.size}
                                    onChange={(e) => setConfig('size', e.target.value as WidgetSize)}
                                    className={input}
                                >
                                    {options.sizes.map((size) => (
                                        <option key={size} value={size}>
                                            {t(`editor.size.${size}`)}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            {!isCustom && (
                                <div className="flex flex-col gap-1.5">
                                    <div className="flex items-baseline justify-between">
                                        <label htmlFor={ids.nameScale} className="text-sm font-medium">
                                            {t('editor.nameScale')}
                                        </label>
                                        <output
                                            htmlFor={ids.nameScale}
                                            className="text-sm text-neutral-400 tabular-nums"
                                        >
                                            {data.config.nameScale} %
                                        </output>
                                    </div>
                                    <input
                                        id={ids.nameScale}
                                        type="range"
                                        min={50}
                                        max={150}
                                        step={5}
                                        value={data.config.nameScale}
                                        aria-valuetext={`${data.config.nameScale} %`}
                                        onChange={(e) => setConfig('nameScale', Number(e.target.value))}
                                        className="h-9 accent-amber-500"
                                    />
                                    {errors['config.nameScale'] && (
                                        <p className="text-sm text-red-400">{errors['config.nameScale']}</p>
                                    )}
                                </div>
                            )}
                            <fieldset className="flex flex-col gap-1.5">
                                <legend className="mb-1.5 text-sm font-medium">{t('editor.align')}</legend>
                                <div className="inline-flex overflow-hidden rounded-lg border border-neutral-700">
                                    {options.aligns.map((align: TextAlign) => (
                                        <label
                                            key={align}
                                            className={`flex-1 cursor-pointer px-3 py-1.5 text-center text-sm has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-amber-400 ${
                                                data.config.align === align
                                                    ? 'bg-amber-500 text-neutral-950'
                                                    : 'text-neutral-300 hover:bg-neutral-800'
                                            }`}
                                        >
                                            <input
                                                type="radio"
                                                name="align"
                                                value={align}
                                                checked={data.config.align === align}
                                                onChange={() => setConfig('align', align)}
                                                className="sr-only"
                                            />
                                            {t(`editor.align.${align}`)}
                                        </label>
                                    ))}
                                </div>
                            </fieldset>
                            {!isCustom && (
                                <LocaleSelect
                                    id={ids.locale}
                                    value={data.config.locale}
                                    locales={options.locales}
                                    onChange={(locale) => setConfig('locale', locale)}
                                />
                            )}
                        </div>
                    </section>

                    <label className="flex items-start gap-3 rounded-xl border border-neutral-800 p-4">
                        <input
                            type="checkbox"
                            role="switch"
                            checked={data.isActive}
                            onChange={(e) => form.setData('isActive', e.target.checked)}
                            className="mt-1 accent-amber-500"
                        />
                        <span className="flex flex-col">
                            <span className="text-sm font-medium">{t('editor.active')}</span>
                            <span className="text-xs text-neutral-500">{t('editor.activeHint')}</span>
                        </span>
                    </label>

                    <div className="flex flex-wrap items-center gap-3">
                        <SaveButton
                            processing={form.processing}
                            isNew={isNew}
                            disabled={(!isNew && !form.isDirty) || codeTooLarge}
                        />
                        {widget && (
                            <button
                                type="button"
                                onClick={() => setDeleting(true)}
                                className="ml-auto rounded-lg border border-red-800 px-4 py-2 text-sm text-red-300 hover:bg-red-950"
                            >
                                {t('editor.delete')}
                            </button>
                        )}
                    </div>
                </div>

                {/* ---------------------------------------------------- preview */}
                <div className="flex flex-col gap-6 lg:sticky lg:top-6 lg:self-start">
                    {!isCustom && <WidgetPreview slug={slug} config={data.config} variables={variables} mode={mode} />}
                    {widget && (
                        <ObsUrlPanel
                            url={widget.publicUrl}
                            slug={isCustom ? null : slug}
                            size={data.config.size}
                            onRegenerate={regenerateToken}
                            regenerating={regenerating}
                        />
                    )}
                </div>
            </div>

            {isCustom && (
                <Suspense fallback={<p className="text-sm text-neutral-500">{t('code.loading')}</p>}>
                    <CodeWorkspace
                        widgetId={widget?.id ?? null}
                        html={data.customHtml ?? ''}
                        css={data.customCss ?? ''}
                        onChange={({ html, css }) => form.setData((d) => ({ ...d, customHtml: html, customCss: css }))}
                        savedHtml={savedCode.html}
                        savedCss={savedCode.css}
                        errors={{ customHtml: errors.customHtml, customCss: errors.customCss }}
                        readOnly={!customCodeEnabled}
                        starters={starters}
                        revisions={revisions}
                        variables={templateVariables}
                        filters={templateFilters}
                        locale={data.config.locale}
                        player={playerParts ? { ...playerParts, platform: data.platform, queue: data.queue } : null}
                        playerHasData={mode === 'live' || mode === 'stale'}
                    />
                </Suspense>
            )}

            <ConfirmDialog
                open={resetTo !== null}
                title={t('editor.resetTitle')}
                confirmLabel={t('common.yes')}
                cancelLabel={t('common.no')}
                onConfirm={() => resetTo && applyTemplate(resetTo, true)}
                onCancel={() => resetTo && applyTemplate(resetTo, false)}
            >
                {t('editor.resetText')}
            </ConfirmDialog>

            <ConfirmDialog
                open={deleting}
                danger
                title={t('editor.deleteTitle')}
                confirmLabel={t('editor.deleteConfirm')}
                cancelLabel={t('common.cancel')}
                onConfirm={destroy}
                onCancel={() => setDeleting(false)}
            >
                {t('editor.deleteText')}
            </ConfirmDialog>
        </form>
    );
}

function LocaleSelect({
    id,
    value,
    locales,
    onChange,
}: {
    id: string;
    value: Locale;
    locales: Locale[];
    onChange: (locale: Locale) => void;
}) {
    const t = useT();
    return (
        <div className="flex flex-col gap-1.5">
            <label htmlFor={id} className="text-sm font-medium">
                {t('editor.widgetLocale')}
            </label>
            <select id={id} value={value} onChange={(e) => onChange(e.target.value as Locale)} className={input}>
                {locales.map((locale) => (
                    <option key={locale} value={locale}>
                        {t(`locale.${locale}`)}
                    </option>
                ))}
            </select>
        </div>
    );
}

function SaveButton({ processing, isNew, disabled }: { processing: boolean; isNew: boolean; disabled: boolean }) {
    const t = useT();
    return (
        <button
            type="submit"
            disabled={processing || disabled}
            className="rounded-lg bg-amber-500 px-5 py-2 text-sm font-semibold text-neutral-950 hover:bg-amber-400 disabled:cursor-not-allowed disabled:opacity-50"
        >
            {processing ? t('editor.saving') : isNew ? t('editor.create') : t('editor.save')}
        </button>
    );
}
