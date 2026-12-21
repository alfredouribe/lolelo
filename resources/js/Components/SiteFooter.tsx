import { Link } from '@inertiajs/react';

import { useT } from '@/i18n';
import { routeIf } from '@/lib/routes';

/** Riot non-affiliation notice on every page of the main domain (C-SEC-9) + legal links. */
export default function SiteFooter({ appName }: { appName: string }) {
    const t = useT();
    const terms = routeIf('legal.terms');
    const privacy = routeIf('legal.privacy');

    return (
        <footer className="border-t border-neutral-800 px-6 py-6 text-xs text-neutral-500">
            <div className="mx-auto flex max-w-5xl flex-col gap-3">
                {(terms || privacy) && (
                    <nav className="flex gap-4">
                        {terms && (
                            <Link href={terms} className="hover:text-neutral-300">
                                {t('legal.terms')}
                            </Link>
                        )}
                        {privacy && (
                            <Link href={privacy} className="hover:text-neutral-300">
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
