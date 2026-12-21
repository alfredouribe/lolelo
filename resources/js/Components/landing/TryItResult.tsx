import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';

import TemplatePicker from '@/Components/widgets/TemplatePicker';
import WidgetPreview from '@/Components/widgets/WidgetPreview';
import { useT } from '@/i18n';
import { routeIf } from '@/lib/routes';
import { saveTryDraft } from '@/lib/tryDraft';
import type { SharedPropsData, TemplateSlug, TemplateSummaryData, TryPreviewResponseData } from '@/types/generated';

import type { TryRequest } from './TryItForm';

type Props = { result: TryPreviewResponseData; request: TryRequest; templates: TemplateSummaryData[] };

/**
 * The visitor's real stats in the chosen template (AC-006-03). Switching template is local: only
 * the slug and its default config change, no request. CTA → draft + login (AC-006-07).
 */
export default function TryItResult({ result, request, templates }: Props) {
    const t = useT();
    const { auth } = usePage<SharedPropsData>().props;
    const [slug, setSlug] = useState<TemplateSlug>(result.templateSlug);
    const config = slug === result.templateSlug ? result.config : templates.find((x) => x.slug === slug)?.defaultConfig;

    const login = routeIf('auth.google.redirect');
    const create = routeIf('widgets.create');
    const target = auth.user ? (create ? `${create}?draft=1` : null) : login;

    const start = () => {
        if (!target) return;
        saveTryDraft({ ...request, templateSlug: slug });
        if (auth.user) router.visit(target);
        else window.location.assign(target); // OAuth needs a full-page redirect
    };

    return (
        <section className="try-in flex flex-col gap-5" aria-live="polite" data-testid="try-result">
            <h3 className="text-lg font-semibold">{t('landing.resultTitle')}</h3>
            {config && <WidgetPreview slug={slug} config={config} variables={result.variables} mode="live" />}
            {result.variables.tier === null && <p className="text-sm text-amber-300">{t('landing.resultUnranked')}</p>}
            <TemplatePicker
                templates={templates}
                value={slug}
                onChange={setSlug}
                label={t('landing.resultChangeTemplate')}
            />
            {target && (
                <div>
                    <button
                        type="button"
                        onClick={start}
                        className="rounded-lg bg-amber-500 px-5 py-2.5 text-sm font-semibold text-neutral-950 hover:bg-amber-400"
                    >
                        {t('landing.resultCta')}
                    </button>
                </div>
            )}
        </section>
    );
}
