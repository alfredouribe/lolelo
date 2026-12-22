import { Link } from '@inertiajs/react';

import RefreshButton from '@/Components/RefreshButton';
import SyncStatus, { relativeTime } from '@/Components/SyncStatus';
import { useT } from '@/i18n';
import type { Locale, WidgetSummaryData } from '@/types/generated';

import CopyButton from './CopyButton';

/** Dashboard card (AC-004-01). */
export default function WidgetCard({ widget, locale }: { widget: WidgetSummaryData; locale: Locale }) {
    const t = useT();
    const { player } = widget;

    return (
        <article className="border-ink-800 bg-ink-900/60 flex flex-col gap-4 rounded-xl border p-5">
            <header className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <h2 className="truncate font-semibold">{widget.name}</h2>
                    <p className="text-ink-500 text-xs">
                        {widget.mode === 'custom' ? t('widget.code') : widget.templateName} ·{' '}
                        {t(`widget.queue.${widget.queue}`)}
                    </p>
                </div>
                <span
                    className={`shrink-0 rounded-full px-2 py-0.5 text-xs font-medium ${
                        widget.isActive ? 'bg-emerald-500/15 text-emerald-300' : 'bg-ink-700/60 text-ink-300'
                    }`}
                >
                    {widget.isActive ? t('widget.active') : t('widget.paused')}
                </span>
            </header>

            <div className="flex items-center gap-3">
                {player.iconUrl ? (
                    <img src={player.iconUrl} alt="" className="border-brand-500/40 h-10 w-10 rounded-full border" />
                ) : (
                    <span className="bg-ink-800 h-10 w-10 rounded-full" aria-hidden="true" />
                )}
                <div className="min-w-0">
                    <p className="truncate text-sm font-medium">
                        {player.gameName}
                        <span className="text-ink-500">#{player.tagLine}</span>
                        <span className="bg-ink-800 text-ink-400 ml-2 rounded px-1.5 py-0.5 text-[10px]">
                            {player.platform}
                        </span>
                    </p>
                    <SyncStatus player={player} locale={locale} />
                </div>
            </div>

            <p className="text-ink-500 text-xs">
                {widget.lastViewedAt
                    ? t('widget.lastViewed', { when: relativeTime(widget.lastViewedAt, locale) })
                    : t('widget.neverViewed')}
            </p>

            <footer className="flex flex-wrap items-center gap-2">
                <CopyButton text={widget.publicUrl} />
                <Link
                    href={route('widgets.edit', widget.id)}
                    className="border-ink-700 hover:bg-ink-800 rounded-lg border px-3 py-1.5 text-sm"
                >
                    {t('widget.edit')}
                </Link>
                <span className="ml-auto">
                    <RefreshButton href={route('widgets.sync', widget.id)} />
                </span>
            </footer>
        </article>
    );
}
