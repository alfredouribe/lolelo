import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import { routeIf } from '@/lib/routes';

/** Riot non-affiliation notice on every page of the main domain (C-SEC-9) + legal links; `extra` = the landing language selector (CR-007). */
export default function SiteFooter({ appName, extra }: { appName: string; extra?: ReactNode }) {
    const t = useT();
    const terms = routeIf('legal.terms');
    const privacy = routeIf('legal.privacy');

    return (
        <footer className="border-t border-neutral-800 px-6 py-6 text-xs text-neutral-400">
            <div className="mx-auto flex max-w-5xl flex-col gap-3">
                {extra}
                {(terms || privacy) && (
                    <nav className="flex gap-4">
                        {terms && (
                            <Link href={terms} className="hover:text-neutral-200">
                                {t('legal.terms')}
                            </Link>
                        )}
                        {privacy && (
                            <Link href={privacy} className="hover:text-neutral-200">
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
