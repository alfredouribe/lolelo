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
        <article className="flex flex-col gap-4 rounded-xl border border-neutral-800 bg-neutral-900/60 p-5">
            <header className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <h2 className="truncate font-semibold">{widget.name}</h2>
                    <p className="text-xs text-neutral-500">
                        {widget.mode === 'custom' ? t('widget.code') : widget.templateName} ·{' '}
                        {t(`widget.queue.${widget.queue}`)}
                    </p>
                </div>
                <span
                    className={`shrink-0 rounded-full px-2 py-0.5 text-xs font-medium ${
                        widget.isActive ? 'bg-emerald-500/15 text-emerald-300' : 'bg-neutral-700/60 text-neutral-300'
                    }`}
                >
                    {widget.isActive ? t('widget.active') : t('widget.paused')}
                </span>
            </header>

            <div className="flex items-center gap-3">
                {player.iconUrl ? (
                    <img src={player.iconUrl} alt="" className="h-10 w-10 rounded-full border border-amber-500/40" />
                ) : (
                    <span className="h-10 w-10 rounded-full bg-neutral-800" aria-hidden="true" />
                )}
                <div className="min-w-0">
                    <p className="truncate text-sm font-medium">
                        {player.gameName}
                        <span className="text-neutral-500">#{player.tagLine}</span>
                        <span className="ml-2 rounded bg-neutral-800 px-1.5 py-0.5 text-[10px] text-neutral-400">
                            {player.platform}
                        </span>
                    </p>
                    <SyncStatus player={player} locale={locale} />
                </div>
            </div>

            <p className="text-xs text-neutral-500">
                {widget.lastViewedAt
                    ? t('widget.lastViewed', { when: relativeTime(widget.lastViewedAt, locale) })
                    : t('widget.neverViewed')}
            </p>

            <footer className="flex flex-wrap items-center gap-2">
                <CopyButton text={widget.publicUrl} />
                <Link
                    href={route('widgets.edit', widget.id)}
                    className="rounded-lg border border-neutral-700 px-3 py-1.5 text-sm hover:bg-neutral-800"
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
