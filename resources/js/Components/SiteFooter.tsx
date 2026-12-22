import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import { LOGO } from '@/lib/brand';
import { routeIf } from '@/lib/routes';

/** Riot non-affiliation notice on every page of the main domain (C-SEC-9) + legal links; `extra` = the landing language selector (CR-007). */
export default function SiteFooter({ appName, extra }: { appName: string; extra?: ReactNode }) {
    const t = useT();
    const terms = routeIf('legal.terms');
    const privacy = routeIf('legal.privacy');

    return (
        <footer className="border-ink-800 text-ink-400 border-t px-6 py-6 text-xs">
            <div className="mx-auto flex max-w-5xl flex-col gap-3">
                <p className="text-ink-200 flex items-center gap-2 text-sm font-semibold">
                    <img src={LOGO.symbol} alt="" width={20} height={18} />
                    {appName}
                    <span className="text-ink-400 text-xs font-normal tracking-[0.2em] uppercase">
                        {t('brand.slogan')}
                    </span>
                </p>
                {extra}
                {(terms || privacy) && (
                    <nav className="flex gap-4">
                        {terms && (
                            <Link href={terms} className="hover:text-ink-200">
                                {t('legal.terms')}
                            </Link>
                        )}
                        {privacy && (
                            <Link href={privacy} className="hover:text-ink-200">
                                {t('legal.privacy')}
                            </Link>
                        )}
                    </nav>
                )}
                <p>{t('legal.riotNotice', { app: appName })}</p>
            </div>
        </footer>
    );
}
