import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import GuestLayout from '@/Layouts/GuestLayout';

/** Contact address shown in the legal pages (CR-011). */
export const CONTACT_EMAIL = 'zombiekaninchen@gmail.com';

/** Frame of the legal pages (AC-006-10): readable column with the last update date. */
export default function LegalPage({
    title,
    updated,
    children,
}: {
    title: string;
    updated: string;
    children: ReactNode;
}) {
    const t = useT();

    return (
        <GuestLayout>
            <Head title={title} />
            <article className="text-ink-300 [&_h2]:text-ink-100 [&_a]:text-brand-300 [&_a:hover]:text-brand-200 mx-auto flex max-w-3xl flex-col gap-4 text-sm leading-relaxed [&_a]:underline [&_a]:underline-offset-2 [&_h2]:mt-4 [&_h2]:text-lg [&_h2]:font-semibold [&_li]:ml-5 [&_li]:list-disc">
                <h1 className="text-ink-100 text-3xl font-bold tracking-tight">{title}</h1>
                <p className="text-ink-400 text-xs">{t('legalPage.updated', { date: updated })}</p>
                {children}
            </article>
        </GuestLayout>
    );
}
