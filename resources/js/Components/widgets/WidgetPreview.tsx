import { useState } from 'react';

import { useT } from '@/i18n';
import { TEMPLATES } from '@/render/templates';
import type { TemplateSlug, WidgetConfigData, WidgetVariablesData } from '@/types/generated';

export type PreviewMode = 'live' | 'stale' | 'pending' | 'sample';

type Props = {
    slug: TemplateSlug;
    config: WidgetConfigData;
    variables: WidgetVariablesData;
    mode: PreviewMode;
};

/**
 * The same component the OBS render uses (D-04), drawn on a checkerboard so transparency is
 * visible, with a light/dark toggle (AC-004-07/08). Config changes re-render locally, no request.
 */
export default function WidgetPreview({ slug, config, variables, mode }: Props) {
    const t = useT();
    const [dark, setDark] = useState(true);
    const Template = TEMPLATES[slug];
    const [a, b] = dark ? ['#1f1f23', '#2a2a30'] : ['#e5e5e5', '#ffffff'];

    return (
        <section className="flex flex-col gap-2" aria-label={t('preview.title')}>
            <div className="flex items-center justify-between">
                <h2 className="text-sm font-medium">{t('preview.title')}</h2>
                <button
                    type="button"
                    onClick={() => setDark((d) => !d)}
                    aria-pressed={!dark}
                    className="rounded-md px-2 py-1 text-xs text-neutral-400 hover:bg-neutral-800"
                >
                    {dark ? t('preview.light') : t('preview.dark')}
                </button>
            </div>

            <div
                data-testid="widget-preview"
                className="relative flex min-h-48 items-center overflow-auto rounded-xl border border-neutral-800 p-6"
                style={{
                    backgroundImage: `conic-gradient(${a} 25%, ${b} 0 50%, ${a} 0 75%, ${b} 0)`,
                    backgroundSize: '24px 24px',
                }}
            >
                {mode === 'pending' ? (
                    <div className="flex w-full flex-col items-center gap-3" role="status">
                        <span className="h-10 w-64 max-w-full animate-pulse rounded-full bg-neutral-500/40" />
                        <span className="text-xs text-neutral-300">{t('preview.pending')}</span>
                    </div>
                ) : (
                    <div className="w-full">
                        <Template config={config} variables={variables} />
                    </div>
                )}
            </div>

            {mode === 'sample' && <p className="text-xs text-amber-300">{t('preview.sample')}</p>}
            {mode === 'stale' && <p className="text-xs text-neutral-500">{t('preview.stale')}</p>}
        </section>
    );
}
