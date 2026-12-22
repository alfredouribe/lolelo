import { Head } from '@inertiajs/react';
import { useState } from 'react';

import HeroCloud from '@/Components/landing/cloud/HeroCloud';
import Faq from '@/Components/landing/Faq';
import Features from '@/Components/landing/Features';
import LanguageSwitch from '@/Components/landing/LanguageSwitch';
import TryItForm, { type TryRequest } from '@/Components/landing/TryItForm';
import TryItResult from '@/Components/landing/TryItResult';
import { useT } from '@/i18n';
import GuestLayout from '@/Layouts/GuestLayout';
import type { LandingPageData, TemplateSlug, TryPreviewResponseData } from '@/types/generated';

const RIOT_ID_INPUT = 'try-riot-id';

/**
 * home (006 + CR-003): orbiting-cloud hero, "Pruébalo con tu cuenta", differentiators, FAQ. The footer
 * with the Riot notice and legal links comes from Shell. Meta description / Open Graph are rendered
 * server-side in app.blade.php (crawlers do not run JS).
 */
export default function Landing({ platforms, defaultPlatform, templates, sampleVariables }: LandingPageData) {
    const t = useT();
    const [tried, setTried] = useState<{ result: TryPreviewResponseData; request: TryRequest } | null>(null);
    const [templateSlug, setTemplateSlug] = useState<TemplateSlug>('card');

    // From the hero dialog (AC-006-16): preselect the template, go to the form, focus the Riot ID.
    const tryTemplate = (slug: TemplateSlug) => {
        setTemplateSlug(slug);
        const reduce =
            typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        document.getElementById('try')?.scrollIntoView?.({ behavior: reduce ? 'auto' : 'smooth' });
        document.getElementById(RIOT_ID_INPUT)?.focus({ preventScroll: true });
    };

    const nav = (
        <nav className="text-ink-300 hidden items-center gap-5 text-sm md:flex">
            <a href="#try" className="hover:text-white">
                {t('landing.navTry')}
            </a>
            <a href="#features" className="hover:text-white">
                {t('landing.navFeatures')}
            </a>
            <a href="#faq" className="hover:text-white">
                {t('landing.navFaq')}
            </a>
        </nav>
    );

    return (
        <GuestLayout
            nav={nav}
            footer={<LanguageSwitch />}
            hero={(header) => (
                <HeroCloud header={header} templates={templates} sample={sampleVariables} onTry={tryTemplate} />
            )}
        >
            <Head title={t('landing.metaTitle')} />
            {/* CR-011: everything here sits below the 220 vh hero; skip its style and paint (14 live
                template previews) until the visitor gets close. */}
            <div className="flex flex-col gap-16 [contain-intrinsic-size:auto_2600px] [content-visibility:auto]">
                <section
                    id="try"
                    aria-labelledby="try-title"
                    className="border-brand-500/30 bg-brand-500/[0.04] flex scroll-mt-6 flex-col gap-6 rounded-2xl border p-5 md:p-8"
                >
                    <div>
                        <h2 id="try-title" className="text-2xl font-bold tracking-tight">
                            {t('landing.tryTitle')}
                        </h2>
                        <p className="text-ink-400 mt-1">{t('landing.trySubtitle')}</p>
                    </div>
                    <TryItForm
                        platforms={platforms}
                        defaultPlatform={defaultPlatform}
                        templates={templates}
                        templateSlug={templateSlug}
                        onTemplateSlugChange={setTemplateSlug}
                        riotIdInputId={RIOT_ID_INPUT}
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

                <Features />
                <Faq />
            </div>
        </GuestLayout>
    );
}
