import { usePage } from '@inertiajs/react';

import { useT } from '@/i18n';
import type { SharedPropsData } from '@/types/generated';

const FEATURES = [
    { key: 1, tag: null },
    { key: 2, tag: null },
    { key: 3, tag: null },
    { key: 4, tag: 'landing.beta' },
    { key: 5, tag: 'landing.soon' },
] as const;

/** Differentiators (AC-006-01): minimal to themed templates, auto refresh, no linking; code mode in beta (007) and session stats "soon". */
export default function Features() {
    const t = useT();
    const { appName } = usePage<SharedPropsData>().props;

    return (
        <section id="features" className="flex scroll-mt-20 flex-col gap-6" aria-labelledby="features-title">
            <h2 id="features-title" className="text-2xl font-bold tracking-tight">
                {t('landing.featuresTitle', { app: appName })}
            </h2>
            <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {FEATURES.map(({ key, tag }) => (
                    <li key={key} className="rounded-xl border border-neutral-800 bg-neutral-900/50 p-4">
                        <h3 className="flex items-center gap-2 font-semibold">
                            {t(`landing.feature${key}Title`)}
                            {tag && (
                                <span className="rounded-full bg-neutral-800 px-2 py-0.5 text-[0.65rem] font-medium tracking-wide text-neutral-300 uppercase">
                                    {t(tag)}
                                </span>
                            )}
                        </h3>
                        <p className="mt-1 text-sm text-neutral-400">{t(`landing.feature${key}Body`)}</p>
                    </li>
                ))}
            </ul>
        </section>
    );
}
