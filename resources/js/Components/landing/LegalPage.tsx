import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import GuestLayout from '@/Layouts/GuestLayout';
import type { SharedPropsData } from '@/types/generated';

/** Frame of the legal pages (AC-006-10): readable column + "provisional text" notice until Q-006-2. */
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
    const { appName } = usePage<SharedPropsData>().props;

    return (
        <GuestLayout>
            <Head title={`${title} — ${appName}`} />
            <article className="mx-auto flex max-w-3xl flex-col gap-4 text-sm leading-relaxed text-neutral-300 [&_h2]:mt-4 [&_h2]:text-lg [&_h2]:font-semibold [&_h2]:text-neutral-100 [&_li]:ml-5 [&_li]:list-disc">
                <h1 className="text-3xl font-bold tracking-tight text-neutral-100">{title}</h1>
                <p className="text-xs text-neutral-400">{t('legalPage.updated', { date: updated })}</p>
                <p className="rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs text-amber-200">
                    {t('legalPage.draft')}
                </p>
                {children}
            </article>
        </GuestLayout>
    );
}
