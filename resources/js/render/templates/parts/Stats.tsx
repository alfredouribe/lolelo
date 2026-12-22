import { type CSSProperties, useLayoutEffect, useRef } from 'react';

import type { Locale, WidgetVariablesData } from '@/types/generated';

import { formatWinrate, labels, streakLong, streakShort } from '../labels';
import { ellipsis, NAME_FONT, scheduleFit } from '../styles';

type V = { v: WidgetVariablesData; style?: CSSProperties };
type VL = V & { locale: Locale };

/**
 * The box keeps the template's width; only the inner text scales: by the widget's nameScale
 * (--w-name-scale) and, when it still does not fit, down to NAME_MIN_FIT before the ellipsis
 * (AC-004-18, CR-009). Styles go through CSSOM: the render CSP has no unsafe-inline.
 */
export function RiotId({ v, style }: V) {
    const box = useRef<HTMLSpanElement>(null);
    const text = useRef<HTMLSpanElement>(null);

    // Every render: name, font, size or scale may have changed. No state, so no render loop. The fit
    // itself runs before the next paint, batched with the other names on the page (CR-011).
    useLayoutEffect(() => {
        if (box.current && text.current) scheduleFit(box.current, text.current);
    });

    useLayoutEffect(() => {
        const outer = box.current;
        const inner = text.current;
        if (!outer || !inner) return;
        const refit = () => scheduleFit(outer, inner);
        // Web fonts change the width after the first paint; hidden boxes (landing deck) fit on show.
        document.fonts?.addEventListener('loadingdone', refit);
        const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(refit);
        observer?.observe(outer);
        return () => {
            document.fonts?.removeEventListener('loadingdone', refit);
            observer?.disconnect();
        };
    }, []);

    return (
        <span ref={box} data-part="riot_id" style={{ ...ellipsis, fontWeight: 700, ...style }} title={v.riot_id}>
            <span ref={text} data-name-text="" style={{ fontSize: NAME_FONT }}>
                {v.summoner_name}
                <span style={{ opacity: 0.6, fontWeight: 400 }}>#{v.tag_line}</span>
            </span>
        </span>
    );
}

export function Level({ v, locale, style }: VL) {
    if (v.level === null) return null;
    return (
        <span data-part="level" style={{ opacity: 0.75, ...style }}>
            {labels(locale).level} {v.level}
        </span>
    );
}

export function RankLabel({ v, style }: V) {
    return (
        <span data-part="rank" style={{ ...ellipsis, color: 'var(--w-accent)', fontWeight: 700, ...style }}>
            {v.rank_label}
        </span>
    );
}

/** Hidden while unranked (AC-004-18). */
export function Lp({ v, style }: V) {
    if (v.tier === null || v.lp === null) return null;
    return (
        <span data-part="lp" style={{ fontWeight: 700, whiteSpace: 'nowrap', ...style }}>
            {v.lp} LP
        </span>
    );
}

export function WinLoss({ v, locale, style }: VL) {
    const l = labels(locale);
    return (
        <span data-part="wins_losses" style={{ whiteSpace: 'nowrap', ...style }}>
            <span style={{ color: 'var(--w-win)' }}>
                {v.wins}
                {l.win}
            </span>{' '}
            <span style={{ color: 'var(--w-loss)' }}>
                {v.losses}
                {l.loss}
            </span>
        </span>
    );
}

export function Winrate({ v, locale, style }: VL) {
    if (v.winrate === null) return null;
    return (
        <span data-part="winrate" style={{ whiteSpace: 'nowrap', ...style }}>
            {formatWinrate(v.winrate)} <span style={{ opacity: 0.6, fontSize: '0.8em' }}>{labels(locale).winrate}</span>
        </span>
    );
}

export function QueueLabel({ v, style }: V) {
    return (
        <span
            data-part="queue_label"
            style={{ textTransform: 'uppercase', letterSpacing: '0.08em', fontSize: '0.7em', opacity: 0.8, ...style }}
        >
            {v.queue_label}
        </span>
    );
}

/** Own SVG icons, not emoji, so OBS renders them the same everywhere (AC-004-19). */
function StreakIcon({ win }: { win: boolean }) {
    return (
        <svg viewBox="0 0 16 16" aria-hidden="true" style={{ width: '0.95em', height: '0.95em', flex: 'none' }}>
            {win ? (
                <path
                    fill="currentColor"
                    d="M8.6 1c.3 2.3 3.9 4.2 3.9 8.1A4.5 4.5 0 0 1 8 13.6a4.5 4.5 0 0 1-4.5-4.5c0-1.9.9-3.1 1.9-3.9-.1 1.2.4 2.3 1.4 2.7C6.5 5.3 7.4 2.6 8.6 1Z"
                />
            ) : (
                <path fill="currentColor" d="M7 2h2v8.2l2.8-2.8 1.4 1.4L8 14 2.8 8.8l1.4-1.4L7 10.2z" />
            )}
        </svg>
    );
}

/** Streak 0 → nothing (AC-004-18). `long` prints "3 victorias seguidas". */
export function Streak({ v, locale, long = false, style }: VL & { long?: boolean }) {
    if (v.streak === 0 || v.streak_type === null) return null;
    const win = v.streak_type === 'win';
    const text = long ? streakLong(v.streak, v.streak_type, locale) : streakShort(v.streak, v.streak_type, locale);

    return (
        <span
            data-part="streak"
            style={{
                display: 'inline-flex',
                alignItems: 'center',
                gap: '0.25em',
                whiteSpace: 'nowrap',
                fontWeight: 700,
                color: win ? 'var(--w-win)' : 'var(--w-loss)',
                ...style,
            }}
        >
            <StreakIcon win={win} />
            {text}
        </span>
    );
}
