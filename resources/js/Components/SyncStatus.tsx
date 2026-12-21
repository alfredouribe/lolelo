import { useEffect, useState } from 'react';

import { type TFunction, useT } from '@/i18n';
import type { ErrorCode, Locale, PlayerData } from '@/types/generated';

const UNITS: [Intl.RelativeTimeFormatUnit, number][] = [
    ['day', 86_400],
    ['hour', 3_600],
    ['minute', 60],
];

/** "hace 2 min" / "2 min ago" (seconds under a minute read as "ahora"). */
export function relativeTime(iso: string, locale: Locale, now: number = Date.now()): string {
    const seconds = Math.round((new Date(iso).getTime() - now) / 1000);
    const rtf = new Intl.RelativeTimeFormat(locale, { numeric: 'auto', style: 'short' });

    for (const [unit, size] of UNITS) {
        if (Math.abs(seconds) >= size) {
            return rtf.format(Math.round(seconds / size), unit);
        }
    }

    return rtf.format(0, 'second');
}

export function syncErrorMessage(code: ErrorCode, t: TFunction, riotId: string): string {
    return code === 'RIOT_ACCOUNT_NOT_FOUND' ? t('sync.errorNotFound', { riotId }) : t('sync.errorUnavailable');
}

/** Last sync of a player: relative time, or the translated sync error (AC-003-08). */
export default function SyncStatus({ player, locale }: { player: PlayerData; locale: Locale }) {
    const t = useT();
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        const timer = window.setInterval(() => setNow(Date.now()), 30_000);
        return () => window.clearInterval(timer);
    }, []);

    if (player.lastSyncError) {
        return (
            <p role="alert" className="text-xs text-red-400">
                {syncErrorMessage(player.lastSyncError, t, player.riotId)}
            </p>
        );
    }

    return (
        <p className="text-xs text-neutral-500">
            {player.lastSyncedAt
                ? t('sync.updated', { when: relativeTime(player.lastSyncedAt, locale, now) })
                : t('sync.never')}
        </p>
    );
}
