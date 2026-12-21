import { useT } from '@/i18n';
import { OBS_SIZE, SCALE } from '@/render/templates';
import type { TemplateSlug, WidgetSize } from '@/types/generated';

import CopyButton from './CopyButton';

type Props = { url: string; slug: TemplateSlug; size: WidgetSize };

/** Public URL + OBS Browser Source instructions with a size suggestion (AC-004-09). */
export default function ObsUrlPanel({ url, slug, size }: Props) {
    const t = useT();
    const width = Math.round(OBS_SIZE[slug].width * SCALE[size]);
    const height = Math.round(OBS_SIZE[slug].height * SCALE[size]);

    return (
        <section
            className="flex flex-col gap-3 rounded-xl border border-amber-500/40 bg-amber-500/5 p-4"
            data-testid="obs-panel"
        >
            <h2 className="text-sm font-semibold text-amber-300">{t('obs.title')}</h2>
            <div className="flex flex-wrap items-center gap-2">
                <input
                    readOnly
                    value={url}
                    aria-label={t('obs.title')}
                    onFocus={(e) => e.currentTarget.select()}
                    className="min-w-0 flex-1 rounded-md border border-neutral-700 bg-neutral-950 px-2 py-1.5 font-mono text-xs"
                />
                <CopyButton text={url} />
            </div>
            <ol className="list-decimal space-y-1 pl-5 text-xs text-neutral-300">
                <li>{t('obs.step1')}</li>
                <li>{t('obs.step2', { width, height })}</li>
                <li>{t('obs.step3')}</li>
            </ol>
            <p className="text-xs text-neutral-500">{t('obs.private')}</p>
        </section>
    );
}
