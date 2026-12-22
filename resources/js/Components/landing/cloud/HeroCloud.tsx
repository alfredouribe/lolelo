import '@fontsource/instrument-serif/latin-400-italic.css';

import { Link, usePage } from '@inertiajs/react';
import { type CSSProperties, Fragment, type ReactNode, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { flushSync } from 'react-dom';

import { useMediaQuery } from '@/hooks/useMediaQuery';
import { useT } from '@/i18n';
import { routeIf } from '@/lib/routes';
import type { SharedPropsData, TemplateSlug, TemplateSummaryData, WidgetVariablesData } from '@/types/generated';

import CardCloud from './CardCloud';
import CloudPreviewDialog, { PREVIEW_TRANSITION } from './CloudPreviewDialog';
import { type DeckCard, buildDeck } from './deck';

type Props = {
    /** The site header, drawn transparent over the scene and kept in place while the scene is sticky. */
    header: ReactNode;
    templates: TemplateSummaryData[];
    sample: WidgetVariablesData;
    /** "Probar con mi Riot ID" in the preview dialog (AC-006-16). */
    onTry: (slug: TemplateSlug) => void;
};

type ViewTransitionDocument = Document & {
    startViewTransition?: (update: () => void) => { finished: Promise<void> };
};

type IdleWindow = Window & {
    requestIdleCallback?: (cb: () => void, opts?: { timeout: number }) => number;
    cancelIdleCallback?: (id: number) => void;
};

/**
 * CR-011: true once the page has loaded and the browser is idle (at most 1.5 s later). The cloud
 * mounts then, so its ~30 live widgets, images and fonts do not compete with the headline (LCP).
 */
function useAfterLoad(): boolean {
    const [ready, setReady] = useState(false);

    useEffect(() => {
        const w = window as IdleWindow;
        let idle = 0;
        const start = () => {
            if (w.requestIdleCallback) idle = w.requestIdleCallback(() => setReady(true), { timeout: 1500 });
            else idle = window.setTimeout(() => setReady(true), 200);
        };
        if (document.readyState === 'complete') start();
        else window.addEventListener('load', start, { once: true });
        return () => {
            window.removeEventListener('load', start);
            if (w.cancelIdleCallback) w.cancelIdleCallback(idle);
            else window.clearTimeout(idle);
        };
    }, []);

    return ready;
}

/**
 * Landing hero (CR-003): full-screen dark scene, 220 vh tall so scrolling spins the cloud while the
 * scene stays sticky. Headline and CTA sit above the cloud (z 200), the cloud never covers them.
 */
export default function HeroCloud({ header, templates, sample, onTry }: Props) {
    const t = useT();
    const { auth, locale } = usePage<SharedPropsData>().props;
    const reducedMotion = useMediaQuery('(prefers-reduced-motion: reduce)');
    const mobile = useMediaQuery('(max-width: 767px)');
    const dashboard = routeIf('dashboard');

    const cards = useMemo(
        () => buildDeck(templates, sample, locale, mobile ? 18 : 34),
        [templates, sample, locale, mobile],
    );
    const [active, setActive] = useState<DeckCard | null>(null);
    const cloudReady = useAfterLoad();
    const activeTile = useRef<HTMLElement | null>(null);

    const transition = useCallback(
        (update: () => void, tile: HTMLElement | null, direction: 'open' | 'close') => {
            const doc = document as ViewTransitionDocument;
            if (!doc.startViewTransition || reducedMotion || !tile) {
                update();
                return;
            }
            if (direction === 'open') tile.style.viewTransitionName = PREVIEW_TRANSITION;
            const vt = doc.startViewTransition(() => {
                // Old snapshot: the tile has the name. New snapshot: the dialog preview has it.
                tile.style.viewTransitionName = direction === 'open' ? '' : PREVIEW_TRANSITION;
                flushSync(update);
            });
            vt.finished.finally(() => {
                tile.style.viewTransitionName = '';
            });
        },
        [reducedMotion],
    );

    const open = (card: DeckCard, tile: HTMLElement) => {
        activeTile.current = tile;
        transition(() => setActive(card), tile, 'open');
    };
    const close = () => transition(() => setActive(null), activeTile.current, 'close');
    const tryIt = (card: DeckCard) => {
        // Close first: <dialog>.close() hands focus back to the tile, so the form must focus after it.
        flushSync(() => setActive(null));
        onTry(card.template.slug);
    };

    const words = (text: string) => text.split(' ').filter(Boolean);
    const line1 = words(t('landing.heroLine1'));
    const line2 = words(t('landing.heroLine2'));
    const accentDelay = 0.3 + (line1.length + line2.length) * 0.06;
    // Real spaces between the word spans, so the heading reads (and is announced) as a sentence.
    const word = (w: string, i: number): ReactNode => (
        <Fragment key={`${w}-${i}`}>
            <span className="inline-block overflow-hidden pb-[0.08em] align-bottom">
                <span className="hero-word inline-block" style={{ animationDelay: `${0.3 + i * 0.06}s` }}>
                    {w}
                </span>
            </span>{' '}
        </Fragment>
    );

    return (
        <section className="bg-ink-950 relative h-[220vh]" aria-labelledby="hero-title">
            <div className="sticky top-0 z-[300]">{header}</div>
            <div className="sticky top-0 -mt-16 h-svh overflow-hidden">
                <div className="pointer-events-none absolute inset-0 z-[200] flex items-center justify-center px-6 pt-16">
                    <div className="flex max-w-4xl flex-col items-center gap-6 text-center">
                        <p
                            className="hero-fade bg-ink-900/80 pointer-events-auto inline-flex items-center gap-2 rounded-full border border-white/10 px-3 py-1 text-xs font-medium text-white/70 backdrop-blur-sm"
                            style={{ animationDelay: '0.2s' }}
                        >
                            <span aria-hidden="true" className="bg-brand-400 h-1.5 w-1.5 rounded-full" />
                            {t('landing.heroBadge', { count: templates.length })}
                        </p>

                        <h1
                            id="hero-title"
                            className="pointer-events-auto font-['Inter_UI',ui-sans-serif,system-ui,sans-serif] text-5xl leading-[1.05] font-medium tracking-[-0.04em] text-white [text-shadow:0_2px_24px_#0d0d14] md:text-7xl"
                        >
                            <span className="block">{line1.map(word)}</span>
                            <span className="block">
                                {line2.map((w, i) => word(w, line1.length + i))}
                                <span className="relative inline-block overflow-visible pb-[0.08em] align-bottom">
                                    <span
                                        className="hero-word inline-block font-['Instrument_Serif',ui-serif,Georgia,serif] text-[1.14em] font-normal tracking-[-0.01em] italic"
                                        style={{ animationDelay: `${accentDelay}s` }}
                                    >
                                        {t('landing.heroAccent')}
                                    </span>
                                    <svg
                                        aria-hidden="true"
                                        viewBox="0 0 200 20"
                                        preserveAspectRatio="none"
                                        className="text-brand-400 absolute -bottom-[0.06em] left-0 h-[0.18em] w-full overflow-visible"
                                    >
                                        <path
                                            className="hero-underline"
                                            pathLength={1}
                                            d="M3 13 C 40 5, 90 4, 130 9 S 185 15, 197 7"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="5"
                                            strokeLinecap="round"
                                            style={{ animationDelay: `${accentDelay + 0.35}s` } as CSSProperties}
                                        />
                                    </svg>
                                </span>
                            </span>
                        </h1>

                        <p
                            className="hero-fade max-w-xl text-base text-pretty text-white/70 [text-shadow:0_1px_14px_#0d0d14,0_0_4px_#0d0d14] md:text-lg"
                            style={{ animationDelay: `${accentDelay + 0.2}s` }}
                        >
                            {t('landing.heroLead1')}
                            <br className="hidden sm:block" /> {t('landing.heroLead2')}
                        </p>

                        <div
                            className="hero-fade pointer-events-auto"
                            style={{ animationDelay: `${accentDelay + 0.3}s` }}
                        >
                            {auth.user && dashboard ? (
                                <Link
                                    href={dashboard}
                                    className="bg-brand-500 text-ink-950 hover:bg-brand-400 inline-flex h-10 items-center rounded-full px-6 text-sm font-medium"
                                >
                                    {t('landing.goToPanel')} →
                                </Link>
                            ) : (
                                <a
                                    href="#try"
                                    className="bg-brand-500 text-ink-950 hover:bg-brand-400 focus-visible:outline-brand-400 inline-flex h-10 items-center rounded-full px-6 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2"
                                >
                                    {t('landing.tryLink')} →
                                </a>
                            )}
                        </div>
                    </div>
                </div>

                {cloudReady && (
                    <CardCloud
                        cards={cards}
                        tileWidth={mobile ? 96 : 132}
                        paused={active !== null}
                        reducedMotion={reducedMotion}
                        label={(card) =>
                            t('landing.cloudCardLabel', {
                                template: card.template.name,
                                rank: card.variables.rank_label,
                            })
                        }
                        onOpen={open}
                    />
                )}

                <div
                    className="hero-fade pointer-events-none absolute inset-x-0 bottom-6 z-[200] flex justify-center px-6"
                    style={{ animationDelay: `${accentDelay + 0.5}s` }}
                >
                    <p className="bg-ink-900/80 inline-flex items-center gap-2 rounded-full border border-white/10 px-3.5 py-1.5 text-xs font-medium text-white/70 shadow-sm backdrop-blur-sm">
                        <svg aria-hidden="true" viewBox="0 0 16 16" width="12" height="12">
                            <path
                                d="M8 1.5v13M4.5 5 8 1.5 11.5 5M4.5 11 8 14.5 11.5 11"
                                stroke="currentColor"
                                strokeWidth="1.4"
                                fill="none"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            />
                        </svg>
                        {t(reducedMotion ? 'landing.cloudHintStatic' : 'landing.cloudHint')}
                    </p>
                </div>
            </div>

            <CloudPreviewDialog card={active} onClose={close} onTry={tryIt} />
        </section>
    );
}
