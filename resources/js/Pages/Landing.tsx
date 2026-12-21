import { Head } from '@inertiajs/react';
import { useState } from 'react';

import Faq from '@/Components/landing/Faq';
import Features from '@/Components/landing/Features';
import Hero from '@/Components/landing/Hero';
import TemplateShowcase from '@/Components/landing/TemplateShowcase';
import TryItForm, { type TryRequest } from '@/Components/landing/TryItForm';
import TryItResult from '@/Components/landing/TryItResult';
import { useT } from '@/i18n';
import GuestLayout from '@/Layouts/GuestLayout';
import type { LandingPageData, TryPreviewResponseData } from '@/types/generated';

/**
 * home (006): hero, "Pruébalo con tu cuenta", template showcase, differentiators, FAQ. The footer
 * with the Riot notice and legal links comes from Shell. Meta description / Open Graph are rendered
 * server-side in app.blade.php (crawlers do not run JS).
 */
export default function Landing({ platforms, defaultPlatform, templates, sampleVariables }: LandingPageData) {
    const t = useT();
    const [tried, setTried] = useState<{ result: TryPreviewResponseData; request: TryRequest } | null>(null);

    return (
        <GuestLayout>
            <Head title={t('landing.metaTitle')} />
            <div className="flex flex-col gap-16">
                <Hero card={templates.find((x) => x.slug === 'card')} sample={sampleVariables} />

                <section
                    id="try"
                    aria-labelledby="try-title"
                    className="flex scroll-mt-6 flex-col gap-6 rounded-2xl border border-amber-500/30 bg-amber-500/[0.04] p-5 md:p-8"
                >
                    <div>
                        <h2 id="try-title" className="text-2xl font-bold tracking-tight">
                            {t('landing.tryTitle')}
                        </h2>
                        <p className="mt-1 text-neutral-400">{t('landing.trySubtitle')}</p>
                    </div>
                    <TryItForm
                        platforms={platforms}
                        defaultPlatform={defaultPlatform}
                        templates={templates}
                        onResult={(result, request) => setTried({ result, request })}
                    />
                    {tried && (
                        <TryItResult
                            key={`${tried.request.riotId}|${tried.request.platform}|${tried.request.queue}|${tried.result.templateSlug}`}
                            result={tried.result}
                            request={tried.request}
                            templates={templates}
                        />
                    )}
                </section>

                <TemplateShowcase templates={templates} sample={sampleVariables} />
                <Features />
                <Faq />
            </div>
        </GuestLayout>
    );
}
