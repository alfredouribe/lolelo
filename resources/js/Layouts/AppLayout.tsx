import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import { routeIf } from '@/lib/routes';

import Shell from './Shell';

/** Layout for authenticated pages (dashboard, widgets, Riot accounts, profile). */
export default function AppLayout({ children }: { children: ReactNode }) {
    const t = useT();
    const { url } = usePage();

    const links = [
        { name: 'dashboard', label: t('nav.dashboard'), href: routeIf('dashboard') },
        { name: 'riot-accounts.index', label: t('nav.riotAccounts'), href: routeIf('riot-accounts.index') },
    ].filter((link): link is { name: string; label: string; href: string } => link.href !== null);

    const nav = (
        <nav className="flex gap-4 text-sm">
            {links.map((link) => {
                const active = url.startsWith(new URL(link.href, window.location.origin).pathname);

                return (
                    <Link
                        key={link.name}
                        href={link.href}
                        aria-current={active ? 'page' : undefined}
                        className={active ? 'text-white' : 'text-neutral-400 hover:text-white'}
                    >
                        {link.label}
                    </Link>
                );
            })}
        </nav>
    );

    return <Shell nav={nav}>{children}</Shell>;
}
