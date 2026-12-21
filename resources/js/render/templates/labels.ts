import type { Locale, StreakType } from '@/types/generated';

/**
 * The few words templates print themselves (D-13). Rank and queue labels arrive already translated
 * in WidgetVariablesData (rank_label, queue_label) using config.locale.
 */
const LABELS = {
    es: {
        win: 'V',
        loss: 'D',
        lp: 'LP',
        level: 'Nv.',
        winrate: 'WR',
        wins: 'victorias',
        losses: 'derrotas',
        inARow: 'seguidas',
    },
    en: {
        win: 'W',
        loss: 'L',
        lp: 'LP',
        level: 'Lv.',
        winrate: 'WR',
        wins: 'wins',
        losses: 'losses',
        inARow: 'in a row',
    },
} as const satisfies Record<Locale, Record<string, string>>;

export type WidgetLabels = (typeof LABELS)[Locale];

export function labels(locale: Locale): WidgetLabels {
    return LABELS[locale] ?? LABELS.es;
}

/** "3V" / "3W". */
export function streakShort(count: number, type: StreakType, locale: Locale): string {
    const l = labels(locale);
    return `${Math.abs(count)}${type === 'win' ? l.win : l.loss}`;
}

/** "3 victorias seguidas" / "3 wins in a row". */
export function streakLong(count: number, type: StreakType, locale: Locale): string {
    const l = labels(locale);
    return `${Math.abs(count)} ${type === 'win' ? l.wins : l.losses} ${l.inARow}`;
}

export function formatWinrate(winrate: number): string {
    return `${Math.round(winrate)}%`;
}
