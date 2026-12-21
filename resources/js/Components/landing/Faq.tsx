import { usePage } from '@inertiajs/react';

import { useT } from '@/i18n';
import type { SharedPropsData } from '@/types/generated';

/** Short FAQ (AC-006-01): OBS setup, price, Riot affiliation. Native <details>, no JS needed. */
export default function Faq() {
    const t = useT();
    const { appName } = usePage<SharedPropsData>().props;

    return (
        <section id="faq" className="flex scroll-mt-20 flex-col gap-4" aria-labelledby="faq-title">
            <h2 id="faq-title" className="text-2xl font-bold tracking-tight">
                {t('landing.faqTitle')}
            </h2>
            <div className="divide-y divide-neutral-800 rounded-xl border border-neutral-800">
                {([1, 2, 3] as const).map((n) => (
                    <details key={n} className="group px-4 py-3">
                        <summary className="cursor-pointer list-none font-medium marker:hidden">
                            <span className="mr-2 inline-block text-amber-400 transition-transform group-open:rotate-90">
                                ›
                            </span>
                            {t(`landing.faq${n}Q`)}
                        </summary>
                        <p className="mt-2 pl-5 text-sm text-neutral-400">{t(`landing.faq${n}A`, { app: appName })}</p>
                    </details>
                ))}
            </div>
        </section>
    );
}
