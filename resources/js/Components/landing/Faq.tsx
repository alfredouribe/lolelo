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
            <div className="divide-ink-800 border-ink-800 divide-y rounded-xl border">
                {([1, 2, 3] as const).map((n) => (
                    <details key={n} className="group px-4 py-3">
                        <summary className="cursor-pointer list-none font-medium marker:hidden">
                            <span className="text-brand-400 mr-2 inline-block transition-transform group-open:rotate-90">
                                ›
                            </span>
                            {t(`landing.faq${n}Q`)}
                        </summary>
                        <p className="text-ink-400 mt-2 pl-5 text-sm">{t(`landing.faq${n}A`, { app: appName })}</p>
                    </details>
                ))}
            </div>
        </section>
    );
}
