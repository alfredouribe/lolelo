import { Head, Link, usePage } from '@inertiajs/react';
import { useId } from 'react';

import DraftBanner from '@/Components/landing/DraftBanner';
import WidgetCard from '@/Components/widgets/WidgetCard';
import { useT } from '@/i18n';
import AppLayout from '@/Layouts/AppLayout';
import type { DashboardPageData, SharedPropsData } from '@/types/generated';

/** Page `Dashboard/Index` (AC-004-01..03). */
export default function Index({ widgets, limits }: DashboardPageData) {
    const t = useT();
    const { locale } = usePage<SharedPropsData>().props;
    const limitId = useId();
    const full = limits.widgetsCount >= limits.maxWidgets;

    const newButton = full ? (
        <button
            type="button"
            disabled
            aria-describedby={limitId}
            className="bg-brand-500 text-ink-950 cursor-not-allowed rounded-lg px-4 py-2 text-sm font-semibold opacity-50"
        >
            {t('dashboard.new')}
        </button>
    ) : (
        <Link
            href={route('widgets.create')}
            className="bg-brand-500 text-ink-950 hover:bg-brand-400 rounded-lg px-4 py-2 text-sm font-semibold"
        >
            {t('dashboard.new')}
        </Link>
    );

    return (
        <AppLayout>
            <Head title={t('dashboard.title')} />
            <DraftBanner canCreate={!full} />

            {widgets.length === 0 ? (
                <section className="mx-auto flex max-w-md flex-col items-center gap-4 py-16 text-center">
                    <h1 className="text-2xl font-bold">{t('dashboard.emptyTitle')}</h1>
                    <p className="text-ink-400">{t('dashboard.emptyText')}</p>
                    <Link
                        href={route('widgets.create')}
                        className="bg-brand-500 text-ink-950 hover:bg-brand-400 rounded-lg px-5 py-2.5 font-semibold"
                    >
                        {t('dashboard.emptyCta')}
                    </Link>
                </section>
            ) : (
                <section className="flex flex-col gap-6">
                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h1 className="text-2xl font-bold">{t('dashboard.title')}</h1>
                            <p className="text-ink-400 text-sm">
                                {t('dashboard.subtitle', { count: limits.widgetsCount, max: limits.maxWidgets })}
                            </p>
                        </div>
                        <div className="flex flex-col items-end gap-1">
                            {newButton}
                            {full && (
                                <p id={limitId} className="text-ink-400 text-xs">
                                    {t('dashboard.limitReached', { max: limits.maxWidgets })}
                                </p>
                            )}
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {widgets.map((widget) => (
                            <WidgetCard key={widget.id} widget={widget} locale={locale} />
                        ))}
                    </div>
                </section>
            )}
        </AppLayout>
    );
}
