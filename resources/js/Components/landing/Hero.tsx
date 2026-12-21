import { Link, usePage } from '@inertiajs/react';

import GoogleSignInButton from '@/Components/GoogleSignInButton';
import { useT } from '@/i18n';
import { routeIf } from '@/lib/routes';
import { TEMPLATES } from '@/render/templates';
import type { SharedPropsData, TemplateSummaryData, WidgetVariablesData } from '@/types/generated';

type Props = { card: TemplateSummaryData | undefined; sample: WidgetVariablesData };

/** Headline + main CTA (AC-006-01/08) with a live card next to it. */
export default function Hero({ card, sample }: Props) {
    const t = useT();
    const { auth } = usePage<SharedPropsData>().props;
    const dashboard = routeIf('dashboard');
    const Card = TEMPLATES.card;

    return (
        <section className="grid items-center gap-10 py-6 md:grid-cols-[1.3fr_1fr] md:py-12">
            <div className="flex flex-col gap-5">
                <h1 className="text-4xl font-bold tracking-tight text-balance md:text-5xl">{t('landing.heroTitle')}</h1>
                <p className="text-lg text-pretty text-neutral-300">{t('landing.heroSubtitle')}</p>
                <div className="flex flex-wrap items-center gap-3">
                    {auth.user && dashboard ? (
                        <Link
                            href={dashboard}
                            className="rounded-lg bg-amber-500 px-5 py-2.5 text-sm font-semibold text-neutral-950 hover:bg-amber-400"
                        >
                            {t('landing.goToPanel')}
                        </Link>
                    ) : (
                        <GoogleSignInButton className="px-5 py-2.5" />
                    )}
                    <a href="#try" className="text-sm font-medium text-amber-300 hover:text-amber-200">
                        {t('landing.tryLink')} ↓
                    </a>
                </div>
            </div>
            {card && (
                <div
                    aria-hidden="true"
                    className="flex justify-center rounded-2xl border border-neutral-800 bg-gradient-to-br from-neutral-800/60 to-neutral-900 p-8"
                >
                    <Card config={{ ...card.defaultConfig, transparentBackground: false }} variables={sample} />
                </div>
            )}
        </section>
    );
}
