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
export default function Shell({ nav, children }: { nav?: ReactNode; children: ReactNode }) {
    const t = useT();
    const { appName, auth, flash, stubs } = usePage<SharedPropsData>().props;
    const brandHref = (auth.user ? routeIf('dashboard') : null) ?? routeIf('home') ?? '/';

    return (
        <div className="flex min-h-screen flex-col bg-neutral-950 text-neutral-100">
            {stubs && (
                <p className="bg-amber-400 px-4 py-1 text-center text-xs font-semibold text-amber-950">
                    {t('app.stubsBanner')}
                </p>
            )}

            <header className="border-b border-neutral-800 px-6 py-3">
                <div className="mx-auto flex max-w-5xl items-center gap-6">
                    <Link href={brandHref} className="text-lg font-bold tracking-tight text-amber-400">
                        {appName}
                    </Link>
                    {nav}
                    <div className="ml-auto">{auth.user ? <UserMenu user={auth.user} /> : <GoogleSignInButton />}</div>
                </div>
            </header>

            <FlashToaster flash={flash} />

            <main className="flex-1 px-6 py-8">
                <div className="mx-auto max-w-5xl">{children}</div>
            </main>

            <SiteFooter appName={appName} />
        </div>
    );
}
