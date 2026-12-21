import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import FlashToaster from '@/Components/FlashToaster';
import GoogleSignInButton from '@/Components/GoogleSignInButton';
import SiteFooter from '@/Components/SiteFooter';
import UserMenu from '@/Components/UserMenu';
import { useT } from '@/i18n';
import { routeIf } from '@/lib/routes';
import type { SharedPropsData } from '@/types/generated';

/** Common frame for AppLayout and GuestLayout: stub banner, header, flash toasts, footer. */
type Props = {
    nav?: ReactNode;
    /**
     * Full-bleed hero above <main> (landing, CR-003). Receives the header so it can draw it transparent
     * over its scene; with a hero the header is 4rem tall and has no border.
     */
    hero?: (header: ReactNode) => ReactNode;
    /** Extra footer content (the landing language selector, CR-007). */
    footer?: ReactNode;
    children: ReactNode;
};

export default function Shell({ nav, hero, footer, children }: Props) {
    const t = useT();
    const { appName, auth, flash, stubs } = usePage<SharedPropsData>().props;
    const brandHref = (auth.user ? routeIf('dashboard') : null) ?? routeIf('home') ?? '/';

    const header = (
        <header className={hero ? 'flex h-16 items-center px-6' : 'border-b border-neutral-800 px-6 py-3'}>
            <div className={`mx-auto flex w-full items-center gap-6 ${hero ? 'max-w-[1280px]' : 'max-w-5xl'}`}>
                <Link href={brandHref} className="min-w-0 truncate text-lg font-bold tracking-tight text-amber-400">
                    {appName}
                </Link>
                {nav}
                <div className="ml-auto shrink-0">
                    {auth.user ? <UserMenu user={auth.user} /> : <GoogleSignInButton />}
                </div>
            </div>
        </header>
    );

    return (
        <div className="flex min-h-screen flex-col bg-neutral-950 text-neutral-100">
            {stubs && (
                <p className="bg-amber-400 px-4 py-1 text-center text-xs font-semibold text-amber-950">
                    {t('app.stubsBanner')}
                </p>
            )}

            {hero ? hero(header) : header}

            <FlashToaster flash={flash} />

            <main className="flex-1 px-6 py-8">
                <div className="mx-auto max-w-5xl">{children}</div>
            </main>

            <SiteFooter appName={appName} extra={footer} />
        </div>
    );
}
