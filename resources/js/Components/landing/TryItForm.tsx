import { useId, useState } from 'react';

import TemplatePicker from '@/Components/widgets/TemplatePicker';
import { useT } from '@/i18n';
import { parseRiotId } from '@/lib/riotId';
import { tryPreview } from '@/lib/tryPreview';
import type {
    Platform,
    PlatformOptionData,
    Queue,
    TemplateSlug,
    TemplateSummaryData,
    TryPreviewResponseData,
} from '@/types/generated';

export type TryRequest = { riotId: string; platform: Platform; queue: Queue; templateSlug: TemplateSlug };

type Props = {
    platforms: PlatformOptionData[];
    defaultPlatform: Platform;
    templates: TemplateSummaryData[];
    onResult: (result: TryPreviewResponseData, request: TryRequest) => void;
    /** Optional controlled template (the hero dialog preselects one, AC-006-16). */
    templateSlug?: TemplateSlug;
    onTemplateSlugChange?: (slug: TemplateSlug) => void;
    /** id for the Riot ID input, so the hero can focus it. */
    riotIdInputId?: string;
};

const QUEUES: Queue[] = ['RANKED_SOLO_5x5', 'RANKED_FLEX_SR'];

/** "Pruébalo con tu cuenta": Riot ID, server, queue, template (AC-006-02/05/12). Keeps the input on errors. */
export default function TryItForm({
    platforms,
    defaultPlatform,
    templates,
    onResult,
    templateSlug: controlledSlug,
    onTemplateSlugChange,
    riotIdInputId,
}: Props) {
    const t = useT();
    const generatedRiotId = useId();
    const ids = {
        riotId: riotIdInputId ?? generatedRiotId,
        platform: useId(),
        queue: useId(),
        error: useId(),
        trust: useId(),
    };
    const [riotId, setRiotId] = useState('');
    const [platform, setPlatform] = useState<Platform>(defaultPlatform);
    const [queue, setQueue] = useState<Queue>('RANKED_SOLO_5x5');
    const [ownSlug, setOwnSlug] = useState<TemplateSlug>('card');
    const templateSlug = controlledSlug ?? ownSlug;
    const setTemplateSlug = onTemplateSlugChange ?? setOwnSlug;
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [riotIdError, setRiotIdError] = useState<string | null>(null);

    const platformLabel = platforms.find((p) => p.value === platform)?.label ?? platform;

    const submit = async (event: { preventDefault(): void }) => {
        event.preventDefault();
        setError(null);
        const parsed = parseRiotId(riotId);
        if (!parsed) {
            setRiotIdError(t('editor.riotIdInvalid'));
            return;
        }
        setRiotIdError(null);
        setSubmitting(true);
        const outcome = await tryPreview({ ...parsed, platform, queue, templateSlug });
        setSubmitting(false);

        if (outcome.kind === 'ok') {
            onResult(outcome.data, { riotId, platform, queue, templateSlug });
        } else if (outcome.kind === 'invalid') {
            setRiotIdError(outcome.errors.gameName ?? outcome.errors.tagLine ?? null);
            setError(outcome.errors.platform ?? outcome.errors.queue ?? outcome.errors.templateSlug ?? null);
        } else if (outcome.status === 404) {
            setRiotIdError(outcome.error.message || t('landing.tryNotFound', { riotId, platform: platformLabel }));
        } else if (outcome.status === 429) {
            setError(t('landing.tryTooMany', { seconds: outcome.error.retryAfter ?? 60 }));
        } else {
            setError(t('landing.tryRiotDown'));
        }
    };

    const input =
        'rounded-lg border border-neutral-700 bg-neutral-900 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none disabled:opacity-60';

    return (
        <form onSubmit={submit} noValidate className="flex flex-col gap-5" aria-busy={submitting}>
            <div className="grid gap-3 sm:grid-cols-[2fr_1.4fr_1fr]">
                <div className="flex flex-col gap-1">
                    <label htmlFor={ids.riotId} className="text-sm font-medium">
                        {t('editor.riotId')}
                    </label>
                    <input
                        id={ids.riotId}
                        value={riotId}
                        onChange={(e) => setRiotId(e.target.value)}
                        placeholder={t('editor.riotIdPlaceholder')}
                        autoComplete="off"
                        spellCheck={false}
                        disabled={submitting}
                        aria-invalid={riotIdError ? true : undefined}
                        aria-describedby={riotIdError ? ids.error : ids.trust}
                        className={input}
                    />
                    {riotIdError && (
                        <p id={ids.error} className="text-xs text-red-400">
                            {riotIdError}
                        </p>
                    )}
                </div>
                <div className="flex flex-col gap-1">
                    <label htmlFor={ids.platform} className="text-sm font-medium">
                        {t('editor.platform')}
                    </label>
                    <select
                        id={ids.platform}
                        value={platform}
                        onChange={(e) => setPlatform(e.target.value as Platform)}
                        disabled={submitting}
                        className={input}
                    >
                        {platforms.map((p) => (
                            <option key={p.value} value={p.value}>
                                {p.label}
                            </option>
                        ))}
                    </select>
                </div>
                <div className="flex flex-col gap-1">
                    <label htmlFor={ids.queue} className="text-sm font-medium">
                        {t('editor.queue')}
                    </label>
                    <select
                        id={ids.queue}
                        value={queue}
                        onChange={(e) => setQueue(e.target.value as Queue)}
                        disabled={submitting}
                        className={input}
                    >
                        {QUEUES.map((q) => (
                            <option key={q} value={q}>
                                {t(`widget.queue.${q}`)}
                            </option>
                        ))}
                    </select>
                </div>
            </div>

            <fieldset disabled={submitting} className="contents">
                <TemplatePicker
                    templates={templates}
                    value={templateSlug}
                    onChange={setTemplateSlug}
                    label={t('landing.tryTemplate')}
                />
            </fieldset>

            {error && (
                <p
                    role="alert"
                    className="rounded-lg border border-red-500/40 bg-red-500/10 px-3 py-2 text-sm text-red-300"
                >
                    {error}
                </p>
            )}

            <div className="flex flex-wrap items-center gap-4">
                <button
                    type="submit"
                    disabled={submitting}
                    className="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-5 py-2.5 text-sm font-semibold text-neutral-950 hover:bg-amber-400 disabled:opacity-70"
                >
                    {submitting && (
                        <span
                            aria-hidden="true"
                            className="h-4 w-4 animate-spin rounded-full border-2 border-neutral-950/30 border-t-neutral-950"
                        />
                    )}
                    {submitting ? t('landing.trySubmitting') : t('landing.trySubmit')}
                </button>
                <p id={ids.trust} className="text-xs text-neutral-400">
                    {t('landing.tryTrust')}
                </p>
            </div>
        </form>
    );
}
